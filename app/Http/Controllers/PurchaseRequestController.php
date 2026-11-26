<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\PurchaseRequestItemAllocation;
use App\Models\PurchaseRequestStatusHistory;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProjectUnit;
use App\Models\WarehouseProductStock;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Helpers\DecimalHelper;
use Carbon\Carbon;

class PurchaseRequestController extends Controller
{
    private function generateRequestNumber()
    {
        $year = date('y');
        $month = date('m');
        $prefix = "PREQ-{$year}-{$month}-";
        $lastRequest = PurchaseRequest::where('request_number', 'like', "{$prefix}%")
            ->orderBy('request_number', 'desc')
            ->first();

        $lastSequentialNumber = $lastRequest
            ? (int) explode('-', $lastRequest->request_number)[3]
            : 0;

        $newSequentialNumber = $lastSequentialNumber + 1;
        return $prefix . str_pad($newSequentialNumber, 4, '0', STR_PAD_LEFT);
    }

   public function index(Request $request)
{
    $userWarehouses = auth()->user()->warehouses;
    $warehouseIds = $userWarehouses->pluck('id');

    $statusFilter = $request->get('status', 'pending');
    $dateFrom = $request->get('date_from', Carbon::now()->startOfYear()->format('Y-m-d'));
    $dateTo = $request->get('date_to', Carbon::now()->format('Y-m-d'));
    $warehouseFilter = $request->get('warehouse_id');
    $search = $request->get('search');

    $baseQuery = PurchaseRequest::whereIn('warehouse_id', $warehouseIds)
        ->dateRange($dateFrom, $dateTo);

    if ($warehouseFilter) {
        $baseQuery->where('warehouse_id', $warehouseFilter);
    }

    if ($search) {
        $baseQuery->where(function($q) use ($search) {
            $q->where('request_number', 'like', "%{$search}%")
              ->orWhere('reference_number', 'like', "%{$search}%")
              ->orWhere('purchasing_officer', 'like', "%{$search}%")
              ->orWhereHas('items.product', function($pq) use ($search) {
                  $pq->where('name', 'like', "%{$search}%")
                     ->orWhere('barcodes', 'like', "%{$search}%")
                     ->orWhere('description', 'like', "%{$search}%");
              });
        });
    }

    $query = (clone $baseQuery)->with(['warehouse', 'createdBy', 'items.product']);

    // تصفية الحالات للقائمة فقط (الإحصائيات تبقى حسب باقي الفلاتر)
    if ($statusFilter !== 'all') {
        switch ($statusFilter) {
            case 'pending':
                $query->where('status', 'pending');
                break;
            case 'executing':
                $query->whereIn('status', ['approved', 'executing']);
                break;
            case 'receiving':
                $query->whereIn('status', ['receiving', 'partially_received']);
                break;
            case 'completed':
                $query->where('status', 'fully_received');
                break;
            default:
                $query->where('status', $statusFilter);
        }
    }

    $requests = $query->latest()->get();

    $stats = [
        'pending_count'   => (clone $baseQuery)->where('status', 'pending')->count(),
        'executing_count' => (clone $baseQuery)->whereIn('status', ['approved', 'executing'])->count(),
        'receiving_count' => (clone $baseQuery)->whereIn('status', ['receiving', 'partially_received'])->count(),
        'completed_count' => (clone $baseQuery)->where('status', 'fully_received')->count(),
        'total_count'     => (clone $baseQuery)->count(),
    ];

    return view('purchase_requests.index', compact(
        'requests', 'statusFilter', 'dateFrom', 'dateTo', 'warehouseFilter', 'search', 'stats', 'userWarehouses'
    ));
}

    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;
        if ($userWarehouses->isEmpty()) {
            return redirect()->route('purchase_requests.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $categories = Category::all();
        $products = Product::with('category')
            ->where('status', 1)
            ->where('type', 'is_normal')
            ->get();

        $allProducts = $products->map(function ($product) {
            $barcodes = $product->barcodes;
            if (!is_array($barcodes)) {
                if (is_string($barcodes) && $barcodes !== '') {
                    $decoded = json_decode($barcodes, true);
                    $barcodes = is_array($decoded) ? $decoded : (trim($barcodes) ? [$barcodes] : []);
                } else {
                    $barcodes = [];
                }
            }
            return [
                'id' => $product->id,
                'name' => $product->name,
                'barcodes' => $barcodes,
                'unit' => $product->unit ?: 'غير محدد',
                'category_id' => $product->category_id,
            ];
        })->values();

        return view('purchase_requests.create', [
            'warehouses' => $userWarehouses,
            'categories' => $categories,
            'products' => $products,
            'allProducts' => $allProducts,
        ]);
    }

    public function getProductStock(Request $request)
    {
        $productId = $request->get('product_id');
        $warehouseId = $request->get('warehouse_id');
        $stock = WarehouseProductStock::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->value('stock');

        return response()->json([
            'success' => true,
            'stock' => $stock ? floatval($stock) : 0
        ]);
    }

public function store(Request $request)
{
    try {
        \Log::info('=== STORE REQUEST START ===');
        \Log::info('All form data:', $request->all());
        
        // تحقق من وجود request_date
        if (!$request->has('request_date')) {
            \Log::warning('request_date is missing, using current date');
            $request->merge(['request_date' => now()->format('Y-m-d')]);
        }
        
        // التحقق الأساسي
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'request_date' => 'required|date',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'quantities' => 'required|array',
            'quantities.*' => 'numeric|min:0.001',
        ]);
        
        \Log::info('Validation passed');
        
        // ============ التحقق من وجود التوزيعات ============
        if (!$request->has('allocations')) {
            throw new \Exception('يجب توزيع جميع الأصناف على وحدات المشروع');
        }
        
        $allocationsData = $request->input('allocations', []);
        \Log::info('All allocations data:', ['allocations' => $allocationsData]);
        
        DB::beginTransaction();
        
        try {
            $requestNumber = $this->generateRequestNumber();
            
            \Log::info('Creating purchase request with number: ' . $requestNumber);
            
            // 1. إنشاء طلب الشراء
            $purchaseRequest = PurchaseRequest::create([
                'request_number' => $requestNumber,
                'reference_number' => $request->reference_number,
                'request_date' => $request->request_date,
                'warehouse_id' => $request->warehouse_id,
                'purchasing_officer' => $request->purchasing_officer,
                'created_by' => auth()->id(),
                'status' => 'pending',
                'notes' => $request->notes,
            ]);
            
            \Log::info('Purchase Request Created ID: ' . $purchaseRequest->id);
            
            // 2. إضافة المنتجات والتوزيعات
            foreach ($request->product_ids as $index => $productId) {
                $quantity = DecimalHelper::toFloat($request->quantities[$index]);
                $product = Product::find($productId);
                
                \Log::info("Creating item {$index}: Product ID {$productId}, Quantity {$quantity}");
                
                $item = PurchaseRequestItem::create([
                    'purchase_request_id' => $purchaseRequest->id,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'notes' => $request->item_notes[$index] ?? null,
                ]);
                
                \Log::info("Created PurchaseRequestItem ID: " . $item->id);
                
                // ============ التحقق الإجباري للتوزيع ============
                if (!isset($allocationsData[$index]) || !is_array($allocationsData[$index])) {
                    throw new \Exception("يجب توزيع الصنف '{$product->name}' على وحدات المشروع");
                }
                
                $itemAllocations = $allocationsData[$index];
                
                if (empty($itemAllocations)) {
                    throw new \Exception("يجب توزيع الصنف '{$product->name}' على وحدات المشروع");
                }
                
                // معالجة التوزيع
                $totalAllocated = 0;
                $hasValidAllocation = false;
                
                foreach ($itemAllocations as $allocation) {
                    $allocQty = DecimalHelper::toFloat($allocation['quantity']);
                    if ($allocQty <= 0) continue;
                    
                    // التحقق من وجود project_unit_id
                    if (empty($allocation['project_unit_id'])) {
                        throw new \Exception("يرجى اختيار وحدة مشروع للصنف '{$product->name}'");
                    }
                    
                    $hasValidAllocation = true;
                    $totalAllocated += $allocQty;
                    
                    PurchaseRequestItemAllocation::create([
                        'purchase_request_item_id' => $item->id,
                        'project_unit_id' => $allocation['project_unit_id'],
                        'quantity' => $allocQty,
                        'notes' => $allocation['notes'] ?? null,
                    ]);
                }
                
                // ============ التحقق النهائي ============
                if (!$hasValidAllocation) {
                    throw new \Exception("يجب توزيع الصنف '{$product->name}' على وحدات المشروع");
                }
                
                if (abs($totalAllocated - $quantity) > 0.001) {
                    throw new \Exception("يجب توزيع كامل الكمية ({$quantity}) للصنف '{$product->name}'، الموزع: {$totalAllocated}");
                }
            }
            
            // 3. سجل التاريخ
            PurchaseRequestStatusHistory::create([
                'purchase_request_id' => $purchaseRequest->id,
                'old_status' => null,
                'new_status' => 'pending',
                'changed_by' => auth()->id(),
                'notes' => 'إنشاء طلب شراء جديد',
            ]);
            
            DB::commit();
            
            \Log::info('=== PURCHASE REQUEST CREATED SUCCESSFULLY ===');
            
            return redirect()->route('purchase_requests.index')
                ->with('success', 'تم إنشاء طلب الشراء بنجاح!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
        
    } catch (\Exception $e) {
        \Log::error('STORE ERROR: ' . $e->getMessage());
        \Log::error('STACK TRACE: ' . $e->getTraceAsString());
        
        return redirect()->back()
            ->with('error', 'خطأ: ' . $e->getMessage())
            ->withInput();
    }
}

  public function show($id)
{
    // استخدم العلاقات الصحيحة
    $request = PurchaseRequest::with([
        'warehouse',
        'items' => function($query) {
            $query->with([
                'product.category',
                'allocations' => function($q) {
                    // العلاقة اسمها item() وليست purchaseRequestItem()
                    $q->with('projectUnit')->orderBy('id', 'asc');
                }
            ]);
        },
        'createdBy',
        'approvedBy',
        'statusHistories.changedBy'
    ])->findOrFail($id);

    if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
        return redirect()->route('purchase_requests.index')
            ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
    }

    // === DEBUGGING ===
    \Log::debug('====== DEBUG PURCHASE REQUEST ======');
    \Log::debug('Request ID: ' . $request->id);
    \Log::debug('Total Items: ' . $request->items->count());

    $allocationStats = [
        'total_items' => 0,
        'allocated_items' => 0,
        'fully_allocated_items' => 0,
        'total_quantity' => 0,
        'total_allocated' => 0,
        'total_remaining' => 0,
        'has_allocations' => false
    ];

    foreach ($request->items as $index => $item) {
        \Log::debug('--- Item #' . ($index + 1) . ' ---');
        \Log::debug('Item ID: ' . $item->id);
        \Log::debug('Product: ' . $item->product->name);
        \Log::debug('Quantity: ' . $item->quantity);
        \Log::debug('Eloquent Allocations Count: ' . $item->allocations->count());

        // حساب الرصيد الحالي
        $stock = WarehouseProductStock::where('product_id', $item->product_id)
            ->where('warehouse_id', $request->warehouse_id)
            ->first();
        $item->product->current_stock = $stock ? $stock->stock : 0;
        
        // حساب التوزيعات
        $item->total_allocated = $item->allocations->sum('quantity');
        $item->is_allocated = $item->total_allocated > 0;
        $item->remaining_unallocated = $item->quantity - $item->total_allocated;
        $item->is_fully_allocated = round(abs($item->quantity - $item->total_allocated), 3) <= 0.001;
        
        \Log::debug('Total Allocated: ' . $item->total_allocated);
        \Log::debug('Is Allocated: ' . ($item->is_allocated ? 'YES' : 'NO'));
        \Log::debug('Is Fully Allocated: ' . ($item->is_fully_allocated ? 'YES' : 'NO'));
        
        // إذا كانت هناك توزيعات، اطبع تفاصيلها
        if ($item->allocations->count() > 0) {
            foreach ($item->allocations as $i => $alloc) {
                \Log::debug('  Allocation #' . ($i + 1) . ':');
                \Log::debug('    ID: ' . $alloc->id);
                \Log::debug('    Quantity: ' . $alloc->quantity);
                \Log::debug('    Project Unit ID: ' . $alloc->project_unit_id);
                if ($alloc->projectUnit) {
                    \Log::debug('    Project Unit: ' . $alloc->projectUnit->unit_name);
                }
                \Log::debug('    Notes: ' . $alloc->notes);
            }
        }
        
        // تحديث الإحصائيات
        $allocationStats['total_items']++;
        $allocationStats['total_quantity'] += $item->quantity;
        $allocationStats['total_allocated'] += $item->total_allocated;
        
        if ($item->is_allocated) {
            $allocationStats['allocated_items']++;
            $allocationStats['has_allocations'] = true;
        }
        
        if ($item->is_fully_allocated) {
            $allocationStats['fully_allocated_items']++;
        }
    }
    
    $allocationStats['total_remaining'] = $allocationStats['total_quantity'] - $allocationStats['total_allocated'];
    
    \Log::debug('Allocation Stats: ', $allocationStats);
    \Log::debug('====== END DEBUG ======');

    return view('purchase_requests.show', compact('request', 'allocationStats'));
}
public function edit($id)
{
    $request = PurchaseRequest::with([
        'items' => function($query) {
            $query->with([
                'product' => function($q) {
                    $q->select('id', 'name', 'barcodes', 'unit', 'category_id');
                },
                'allocations.projectUnit'
            ]);
        },
        'warehouse',
        'createdBy'
    ])->findOrFail($id);

    // التحقق من صلاحية المستخدم للمخزن
    if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية الوصول لهذا الطلب.');
    }

    // التأكد من أن الطلب لا يزال قيد المراجعة
    if ($request->status !== 'pending') {
        return redirect()->route('purchase_requests.show', $id)
            ->with('error', 'لا يمكن تعديل طلب تم معالجته مسبقًا.');
    }

    // جلب المخازن المسموح بها للمستخدم
    $userWarehouses = auth()->user()->warehouses;
    
    // جلب التصنيفات
    $categories = Category::all();
    
    // 🔴 المهم: لا نقوم بتحميل كل المنتجات هنا (لأنها ستتسبب في مشكلة الذاكرة)
    // بدلاً من ذلك، نستخدم AJAX لتحميل المنتجات عند البحث
    $products = collect(); // مصفوفة فارغة
    $allProducts = collect(); // مصفوفة فارغة

    return view('purchase_requests.edit', [
        'request' => $request,
        'warehouses' => $userWarehouses,
        'categories' => $categories,
        'products' => $products,
        'allProducts' => $allProducts,
    ]);
}

public function update(Request $request, $id)
{
    try {
        \Log::info('=== UPDATE REQUEST START ===');
        \Log::info('Request ID: ' . $id);
        
        // التحقق الأساسي
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'request_date' => 'required|date',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'quantities' => 'required|array',
            'quantities.*' => 'numeric|min:0.001',
            'notes' => 'nullable|string',
            'item_notes' => 'nullable|array',
            'item_notes.*' => 'nullable|string',
        ]);
        
        \Log::info('Validation passed');
        
        // ============ التحقق من وجود التوزيعات ============
        if (!$request->has('allocations')) {
            throw new \Exception('يجب توزيع جميع الأصناف على وحدات المشروع');
        }
        
        $allocationsData = $request->input('allocations', []);
        \Log::info('All allocations data:', ['allocations' => $allocationsData]);
        
        DB::beginTransaction();
        
        try {
            $purchaseRequest = PurchaseRequest::findOrFail($id);
            
            if ($purchaseRequest->status !== 'pending') {
                throw new \Exception('لا يمكن تعديل طلب تم معالجته مسبقًا.');
            }
            
            \Log::info('Updating purchase request: ' . $purchaseRequest->request_number);
            
            // 1. تحديث بيانات الطلب الأساسية
            $purchaseRequest->update([
                'reference_number' => $request->reference_number,
                'request_date' => $request->request_date,
                'warehouse_id' => $request->warehouse_id,
                'purchasing_officer' => $request->purchasing_officer,
                'notes' => $request->notes,
            ]);
            
            \Log::info('Purchase request updated');
            
            // 2. حذف العناصر والتوزيعات القديمة
            foreach ($purchaseRequest->items as $item) {
                \Log::info('Deleting old item ID: ' . $item->id);
                $item->allocations()->delete();
                $item->delete();
            }
            
            // 3. إضافة العناصر الجديدة مع توزيعاتها
            foreach ($request->product_ids as $index => $productId) {
                $quantity = DecimalHelper::toFloat($request->quantities[$index]);
                $product = Product::find($productId);
                
                if (!$product) {
                    throw new \Exception("المنتج غير موجود: {$productId}");
                }
                
                \Log::info("Creating new item {$index}: Product {$product->name}, Quantity {$quantity}");
                
                $item = PurchaseRequestItem::create([
                    'purchase_request_id' => $purchaseRequest->id,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'notes' => $request->item_notes[$index] ?? null,
                ]);
                
                \Log::info("Created PurchaseRequestItem ID: " . $item->id);
                
                // ============ التحقق الإجباري للتوزيع ============
                // التحقق من وجود توزيع لهذا العنصر
                if (!isset($allocationsData[$index]) || !is_array($allocationsData[$index])) {
                    throw new \Exception("يجب توزيع الصنف '{$product->name}' على وحدات المشروع");
                }
                
                $itemAllocations = $allocationsData[$index];
                \Log::info("Allocations for item {$index}:", $itemAllocations);
                
                if (empty($itemAllocations)) {
                    throw new \Exception("يجب توزيع الصنف '{$product->name}' على وحدات المشروع");
                }
                
                // معالجة التوزيعات
                $totalAllocated = 0;
                $hasValidAllocation = false;
                
                foreach ($itemAllocations as $allocation) {
                    // تجاهل التوزيعات غير المكتملة
                    if (!isset($allocation['project_unit_id']) || !isset($allocation['quantity'])) {
                        continue;
                    }
                    
                    $allocQty = DecimalHelper::toFloat($allocation['quantity']);
                    $projectUnitId = $allocation['project_unit_id'];
                    
                    // تجاهل الصفوف الفارغة
                    if (empty($projectUnitId) || $allocQty <= 0) {
                        continue;
                    }
                    
                    $hasValidAllocation = true;
                    $totalAllocated += $allocQty;
                    
                    // التحقق من عدم تجاوز الكمية
                    if ($totalAllocated > $quantity + 0.0009) {
                        throw new \Exception("الكمية الموزعة للصنف '{$product->name}' تجاوزت الكمية المطلوبة!");
                    }
                    
                    \Log::info("Creating allocation: Unit ID {$projectUnitId}, Qty {$allocQty}");
                    
                    PurchaseRequestItemAllocation::create([
                        'purchase_request_item_id' => $item->id,
                        'project_unit_id' => $projectUnitId,
                        'quantity' => $allocQty,
                        'notes' => $allocation['notes'] ?? null,
                    ]);
                }
                
                // ============ التحقق النهائي ============
                if (!$hasValidAllocation) {
                    throw new \Exception("يجب توزيع الصنف '{$product->name}' على وحدات المشروع");
                }
                
                if (abs($totalAllocated - $quantity) > 0.0009) {
                    throw new \Exception("يجب توزيع كامل الكمية ({$quantity}) للصنف '{$product->name}'، الموزع: {$totalAllocated}");
                }
                
                \Log::info("Total allocated for item {$index}: {$totalAllocated}");
            }
            
            DB::commit();
            
            \Log::info('=== PURCHASE REQUEST UPDATED SUCCESSFULLY ===');
            
            return redirect()->route('purchase_requests.show', $id)
                ->with('success', 'تم تعديل طلب الشراء بنجاح!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
        
    } catch (ValidationException $e) {
        \Log::error('Validation error: ', $e->errors());
        return redirect()->back()->withErrors($e->errors())->withInput();
    } catch (\Exception $e) {
        \Log::error('UPDATE ERROR: ' . $e->getMessage());
        \Log::error('STACK TRACE: ' . $e->getTraceAsString());
        
        return redirect()->back()
            ->with('error', 'خطأ: ' . $e->getMessage())
            ->withInput();
    }
}

 

    private function isValidStatusTransition($oldStatus, $newStatus)
    {
        $allowed = [
            'pending' => ['approved', 'cancelled'],
            'approved' => ['executing', 'cancelled'],
            'executing' => ['partially_received', 'fully_received', 'cancelled'],
            'partially_received' => ['fully_received', 'cancelled'],
            'fully_received' => [],
            'cancelled' => [],
        ];
        return in_array($newStatus, $allowed[$oldStatus] ?? []);
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:approved,executing,partially_received,fully_received,cancelled',
                'comment' => 'nullable|string',
            ]);

            DB::transaction(function () use ($request, $id) {
                $purchaseRequest = PurchaseRequest::findOrFail($id);
                $oldStatus = $purchaseRequest->status;
                $newStatus = $request->status;

                // التحقق من التدفق المسموح
                if (!$this->isValidStatusTransition($oldStatus, $newStatus)) {
                    throw new \Exception('هذا التغيير في الحالة غير مسموح به.');
                }

                $purchaseRequest->update([
                    'status' => $newStatus,
                    'approved_by' => in_array($newStatus, ['approved', 'executing']) ? auth()->id() : $purchaseRequest->approved_by,
                    'approval_date' => in_array($newStatus, ['approved', 'executing']) ? now() : $purchaseRequest->approval_date,
                ]);

                // تسجيل تغيير الحالة
                PurchaseRequestStatusHistory::create([
                    'purchase_request_id' => $purchaseRequest->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'changed_by' => auth()->id(),
                    'notes' => $request->comment ?? 'تغيير حالة الطلب',
                ]);
            });

            return redirect()->route('purchase_requests.show', $id)
                ->with('success', 'تم تحديث حالة الطلب بنجاح!');
        } catch (ValidationException $e) {
            Log::error('خطأ في التحقق أثناء تحديث حالة الطلب: ', $e->errors());
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('خطأ أثناء تحديث حالة الطلب: ', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

public function destroy($id)
{
    try {
        DB::transaction(function () use ($id) {
            $purchaseRequest = PurchaseRequest::findOrFail($id);

            // 1. التحقق من صلاحية المستخدم
            $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
            
            if (!in_array($purchaseRequest->warehouse_id, $userWarehouseIds)) {
                throw new \Exception('ليس لديك صلاحية لحذف هذا الطلب.');
            }

            // 2. التحقق من حالة الطلب
            if ($purchaseRequest->status !== 'pending') {
                throw new \Exception('لا يمكن حذف طلب تم معالجته مسبقًا.');
            }

            // 3. التحقق من وجود عروض أسعار مرتبطة
            if ($purchaseRequest->quotations()->exists()) {
                throw new \Exception('لا يمكن حذف الطلب لأنه مرتبط بعروض أسعار.');
            }

            // 4. التحقق من وجود أوامر توريد مرتبطة (النظام القديم)
            if ($purchaseRequest->purchaseOrders()->exists()) {
                throw new \Exception('لا يمكن حذف الطلب لأنه مرتبط بأوامر توريد.');
            }

            // 5. التحقق من وجود أوامر توريد متعددة (النظام الجديد)
            if (method_exists($purchaseRequest, 'purchaseOrdersMulti') && $purchaseRequest->purchaseOrdersMulti()->exists()) {
                throw new \Exception('لا يمكن حذف الطلب لأنه مرتبط بأوامر توريد متعددة.');
            }

            // حذف البيانات
            PurchaseRequestStatusHistory::where('purchase_request_id', $id)->delete();
            
            foreach ($purchaseRequest->items as $item) {
                $item->allocations()->delete();
            }
            $purchaseRequest->items()->delete();
            
            $purchaseRequest->delete();
        });

        return redirect()->route('purchase_requests.index')
            ->with('success', 'تم حذف طلب الشراء بنجاح!');
            
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        Log::error('طلب الشراء غير موجود: ' . $id);
        return redirect()->back()->with('error', 'طلب الشراء غير موجود.');
        
    } catch (\Exception $e) {
        Log::error('خطأ أثناء حذف طلب شراء: ', [
            'message' => $e->getMessage(),
            'request_id' => $id,
            'user_id' => auth()->id()
        ]);
        
        return redirect()->back()->with('error', $e->getMessage());
    }
}

// إضافة هذه الطريقة في PurchaseRequestController
public function getMultiReceipts($id)
{
    $request = PurchaseRequest::findOrFail($id);
    
    if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية الوصول لهذا الطلب.');
    }
    
    // 🔴 جلب الاستلامات من أوامر التوريد المتعددة
    $receipts = DB::table('goods_receipts as gr')
        ->join('purchase_orders as po', 'gr.purchase_order_id', '=', 'po.id')
        ->join('purchase_order_purchase_request as popr', 'po.id', '=', 'popr.purchase_order_id')
        ->where('popr.purchase_request_id', $id)
        ->select('gr.*', 'po.order_number')
        ->orderBy('gr.receipt_date', 'desc')
        ->get();
        
    // 🔴 جلب الاستلامات من الأوامر المباشرة (للتوافق)
    $directReceipts = DB::table('goods_receipts as gr')
        ->join('purchase_orders as po', 'gr.purchase_order_id', '=', 'po.id')
        ->where('po.purchase_request_id', $id)
        ->select('gr.*', 'po.order_number')
        ->orderBy('gr.receipt_date', 'desc')
        ->get();
        
    $allReceipts = $receipts->merge($directReceipts)->unique('id');
    
    return response()->json([
        'success' => true,
        'receipts' => $allReceipts,
        'total_receipts' => $allReceipts->count(),
        'total_received_value' => $allReceipts->sum('total_amount_lyd')
    ]);
}

  public function getProjectUnits(Request $request)
{
    $warehouseId = $request->warehouse_id;

    $units = \App\Models\ProjectUnit::where(function($q) use ($warehouseId) {
        $q->where('warehouse_id', $warehouseId)
          ->orWhereNull('warehouse_id');
    })
    ->orderBy('unit_name')
    ->get(['id', 'unit_name', 'warehouse_id']);

    return response()->json($units);
}  

    public function getStatusHistory($id)
    {
        $request = PurchaseRequest::findOrFail($id);
        
        if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
            abort(403, 'ليس لديك صلاحية للوصول لهذا الطلب.');
        }

        $history = $request->statusHistories()->with('changedBy')->latest()->get();

        return response()->json($history);
    }
    
    // Add this method to PurchaseRequestController
public function showProcurement($id)
{
    $request = PurchaseRequest::with(['items.product', 'warehouse'])->findOrFail($id);
    
    if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية الوصول لهذا الطلب.');
    }

    // 🔴 التعديل: حساب البنود المعلقة بشكل مختلف للنظام الجديد
    $pendingItems = $request->items->filter(function($item) {
        // النظام الجديد: الصنف قد يكون في عرض سعر متعدد
        
        // 🔴 الاستعلام المعدل: حساب الكمية المحجوزة في عروض الأسعار المتعددة
        $quotedQuantity = DB::table('quotation_items as qi')
            ->join('quotations as q', 'qi.quotation_id', '=', 'q.id')
            ->join('quotation_purchase_request as qpr', 'q.id', '=', 'qpr.quotation_id')
            ->where('qi.purchase_request_item_id', $item->id)
            ->where('qpr.purchase_request_id', $item->purchase_request_id)
            ->sum('qi.quantity');
            
        // 🔴 النظام القديم: أيضًا تحقق من بنود أمر التوريد المرتبطة مباشرة
        $orderedQuantity = $item->purchaseOrderItems()->sum('ordered_quantity');
        
        $totalReserved = $quotedQuantity + $orderedQuantity;
        
        return ($item->quantity - $totalReserved) > 0.001;
    });

    $suppliers = Supplier::where('status', true)->get();

    // 🔴 إضافة إحصائيات للعرض المتعدد
    $procurementStats = [
        'total_items' => $request->items->count(),
        'pending_items' => $pendingItems->count(),
        'quoted_items' => $request->items->filter(function($item) {
            return $item->quotationItems()->exists();
        })->count(),
        'ordered_items' => $request->items->filter(function($item) {
            return $item->purchaseOrderItems()->exists();
        })->count(),
    ];

    return view('purchase_requests.procurement', compact(
        'request', 
        'pendingItems', 
        'suppliers',
        'procurementStats' // 🔴 إضافة الإحصائيات
    ));
}
/**
 * 🔴 تقرير متابعة الطلب مع النظام الجديد
 */
public function trackMultiProcurement($id)
{
    $request = PurchaseRequest::with([
        'items.product',
        'items.allocations.projectUnit',
        'quotations.items',
        'purchaseOrdersMulti.items',
        'purchaseOrders.items'
    ])->findOrFail($id);

    if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية الوصول لهذا الطلب.');
    }

    // 🔴 تحليل البيانات للنظام الجديد
    $trackingData = [];
    
    foreach ($request->items as $item) {
        $product = $item->product;
        
        // جمع العروض من النظام الجديد
        $multiQuotations = $request->quotations->filter(function($quote) use ($item) {
            return $quote->items->contains('purchase_request_item_id', $item->id);
        });
        
        // جمع الأوامر من النظام الجديد
        $multiOrders = $request->purchaseOrdersMulti->filter(function($order) use ($item) {
            return $order->items->contains('purchase_request_item_id', $item->id);
        });
        
        // جمع الأوامر القديمة
        $directOrders = $request->purchaseOrders->filter(function($order) use ($item) {
            return $order->items->contains('purchase_request_item_id', $item->id);
        });
        
        // جمع جميع الأوامر
        $allOrders = $multiOrders->merge($directOrders)->unique('id');
        
        $trackingData[] = [
            'item' => $item,
            'product' => $product,
            'requested_quantity' => $item->quantity,
            'allocations' => $item->allocations,
            'multi_quotations' => $multiQuotations,
            'multi_orders' => $multiOrders,
            'direct_orders' => $directOrders,
            'all_orders' => $allOrders,
            'is_multi_system' => $multiQuotations->isNotEmpty() || $multiOrders->isNotEmpty()
        ];
    }

    // 🔴 إحصائيات
    $stats = [
        'total_items' => $request->items->count(),
        'items_in_multi_quotations' => collect($trackingData)->filter(fn($t) => $t['multi_quotations']->isNotEmpty())->count(),
        'items_in_multi_orders' => collect($trackingData)->filter(fn($t) => $t['multi_orders']->isNotEmpty())->count(),
        'total_quotations' => $request->quotations->count(),
        'total_orders' => $request->purchaseOrdersMulti->count() + $request->purchaseOrders->count(),
    ];

    return view('purchase_requests.track_multi', compact(
        'request', 
        'trackingData', 
        'stats'
    ));
}

public function getProductsByCategory(Request $request)
{
    $query = Product::with('category')
        ->where('status', 1)
        ->where('type', 'is_normal');

    if ($request->filled('category_id')) {
        $query->where('category_id', $request->category_id);
    }

    if ($request->filled('q')) {
        $search = $request->q;
        $query->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('barcodes', 'LIKE', "%{$search}%")
              ->orWhere('description', 'LIKE', "%{$search}%");
        });
    }

    $products = $query->limit(50)->get(); // حد أقصى عشان الأداء

    return response()->json($products->map(function ($p) {
        $barcodes = $p->barcodes;
        if (is_string($barcodes)) {
            $barcodes = json_decode($barcodes, true) ?: [$barcodes];
        }
        $barcodes = is_array($barcodes) ? $barcodes : [];
        $barcodeStr = implode(' ', $barcodes);

        return [
            'id' => $p->id,
            'name' => $p->name,
            'barcodes' => $barcodeStr,
            'unit' => $p->unit ?? 'غير محدد',
            'category_id' => $p->category_id,
        ];
    }));
}




   /**
 * تصدير طلب الشراء إلى Excel
 */
public function exportExcel($id)
{
    $request = PurchaseRequest::with([
        'warehouse',
        'createdBy',
        'items.product.category',
        'items.allocations.projectUnit'
    ])->findOrFail($id);

    // التحقق من الصلاحية
    if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية الوصول لهذا الطلب.');
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // تعيين اتجاه الورقة من اليمين لليسار (للدعم الكامل للغة العربية)
    $sheet->setRightToLeft(true);

    // ===== الرأس =====
    $sheet->setCellValue('A1', 'طلب شراء');
    $sheet->mergeCells('A1:H1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A1')->getFont()->getColor()->setRGB('1a4971');

    // ===== معلومات الطلب =====
    $infoData = [
        ['رقم الطلب:', $request->request_number],
        ['التاريخ:', \Carbon\Carbon::parse($request->request_date ?: $request->created_at)->format('Y-m-d')],
        ['المخزن:', $request->warehouse->name ?? 'غير محدد'],
        ['مقدم الطلب:', $request->purchasing_officer ?? '—'],
        ['المنشئ:', $request->createdBy->name ?? '—'],
        ['الحالة:', $this->getStatusText($request->status)],
    ];

    $row = 2;
    foreach ($infoData as $info) {
        $sheet->setCellValue('A' . $row, $info[0]);
        $sheet->setCellValue('B' . $row, $info[1]);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
    }

    // ===== عناوين الجدول =====
    $row += 2; // سطرين فارغين
    $headers = ['#', 'اسم الصنف', 'التصنيف', 'الوحدة', 'الكمية المطلوبة', 'الرصيد الحالي', 'التوزيع على وحدات المشروع', 'ملاحظات'];

    $headerRow = $row;
    foreach ($headers as $key => $header) {
        $column = chr(65 + $key); // A, B, C, ...
        $sheet->setCellValue($column . $headerRow, $header);
    }

    // تنسيق رأس الجدول
    $headerStyle = $sheet->getStyle("A{$headerRow}:H{$headerRow}");
    $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $headerStyle->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setRGB('1a4971');
    $headerStyle->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    // ===== بيانات الجدول =====
    $row = $headerRow + 1;
    foreach ($request->items as $index => $item) {
        // بناء نص التوزيع
        $allocText = '';
        if ($item->allocations && $item->allocations->count() > 0) {
            $allocParts = [];
            foreach ($item->allocations as $alloc) {
                $unitName = $alloc->projectUnit->unit_name ?? '—';
                $allocParts[] = $unitName . ': ' . number_format($alloc->quantity, 3);
            }
            $allocText = implode("\n", $allocParts);
        } else {
            $allocText = 'كمية عامة';
        }

        $sheet->setCellValue('A' . $row, $index + 1);
        $sheet->setCellValue('B' . $row, $item->product->name);
        $sheet->setCellValue('C' . $row, $item->product->category->name ?? '—');
        $sheet->setCellValue('D' . $row, $item->product->unit ?? '—');
        $sheet->setCellValue('E' . $row, number_format($item->quantity, 3));
        $sheet->setCellValue('F' . $row, $item->product->current_stock ?? 0);
        $sheet->setCellValue('G' . $row, $allocText);
        $sheet->setCellValue('H' . $row, $item->notes ?? '—');

        // محاذاة النص
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        // تلوين الصفوف بالتناوب
        if ($row % 2 == 0) {
            $sheet->getStyle("A{$row}:H{$row}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('f8f9fa');
        }

        $row++;
    }

    // ===== إضافة الملاحظات العامة =====
    if ($request->notes) {
        $row += 2;
        $sheet->setCellValue('A' . $row, 'ملاحظات عامة:');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, $request->notes);
        $sheet->mergeCells('A' . $row . ':H' . $row);
    }

    // ===== إضافة التوقيعات =====
    $row += 3;
    $sheet->setCellValue('A' . $row, 'التوقيعات');
    $sheet->mergeCells('A' . $row . ':H' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $row += 2;
    $sheet->setCellValue('A' . $row, 'أمين المخزن');
    $sheet->setCellValue('E' . $row, 'مدير المشروع');

    $row += 2;
    $sheet->setCellValue('A' . $row, '________________');
    $sheet->setCellValue('E' . $row, '________________');

    $row++;
    $sheet->setCellValue('A' . $row, 'الاسم: ________________');
    $sheet->setCellValue('E' . $row, 'الاسم: ________________');

    $row++;
    $sheet->setCellValue('A' . $row, 'التاريخ: ________________');
    $sheet->setCellValue('E' . $row, 'التاريخ: ________________');

    // ===== تنسيق الأعمدة =====
    foreach (range('A', 'H') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // ===== إضافة حدود للجدول =====
    $lastRow = $row - 5; // نهاية الجدول
    $sheet->getStyle("A{$headerRow}:H{$lastRow}")
        ->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    // ===== إخراج الملف =====
    $filename = 'طلب_شراء_' . $request->request_number . '_' . date('Y-m-d') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
}

/**
 * الحصول على نص الحالة (دالة مساعدة)
 */
protected function getStatusText($status)
{
    $statuses = [
        'pending' => 'قيد المراجعة',
        'approved' => 'معتمد',
        'executing' => 'تحت التنفيذ',
        'receiving' => 'تحت الاستلام',
        'fully_received' => 'مستلم بالكامل',
        'cancelled' => 'ملغى',
    ];
    return $statuses[$status] ?? $status;
}
}