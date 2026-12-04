<?php

namespace App\Http\Controllers;

use App\Models\WarehouseTransfer;
use App\Models\WarehouseTransferProduct;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\WarehouseProductStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\StockMovement;
use App\Models\ProjectUnitTransferItem;
use App\Models\ProjectUnitTransfer;
use App\Helpers\DecimalHelper;

class WarehouseTransferController extends Controller
{
public function index(Request $request)
{
    // جلب مخازن المستخدم
    $warehouses = auth()->user()->warehouses;
    $warehouseIds = $warehouses->pluck('id');

    // التواريخ الافتراضية (آخر شهرين)
    $defaultDateTo = now()->format('Y-m-d');
    $defaultDateFrom = now()->subMonths(2)->format('Y-m-d');

    // التواريخ من الفلتر
    $dateFrom = $request->get('date_from', $defaultDateFrom);
    $dateTo = $request->get('date_to', $defaultDateTo);
    $fromWarehouseId = $request->get('from_warehouse_id');
    $toWarehouseId = $request->get('to_warehouse_id');
    $status = $request->get('status', 'all');

    // بناء الاستعلام الأساسي (بدون فلتر الحالة)
    $baseQuery = WarehouseTransfer::where(function ($q) use ($warehouseIds) {
        $q->whereIn('from_warehouse_id', $warehouseIds)
          ->orWhereIn('to_warehouse_id', $warehouseIds);
    });

    // فلتر التاريخ
    if ($dateFrom) {
        $baseQuery->where('transfer_date', '>=', $dateFrom);
    }
    if ($dateTo) {
        $baseQuery->where('transfer_date', '<=', $dateTo);
    }

    // فلتر من مخزن
    if ($fromWarehouseId && in_array($fromWarehouseId, $warehouseIds->toArray())) {
        $baseQuery->where('from_warehouse_id', $fromWarehouseId);
    }

    // فلتر إلى مخزن
    if ($toWarehouseId && in_array($toWarehouseId, $warehouseIds->toArray())) {
        $baseQuery->where('to_warehouse_id', $toWarehouseId);
    }

    // ✅ حساب الإحصائيات من الاستعلام الأساسي (بدون فلتر الحالة)
    $statusCounts = (clone $baseQuery)
        ->selectRaw('status, COUNT(*) as cnt')
        ->groupBy('status')
        ->pluck('cnt', 'status');
    $stats = [
        'total' => (int) $statusCounts->sum(),
        'pending' => (int) ($statusCounts['pending'] ?? 0),
        'in_transit' => (int) ($statusCounts['in_transit'] ?? 0),
        'completed' => (int) ($statusCounts['completed'] ?? 0),
    ];

    // ✅ جلب البيانات مع فلتر الحالة
    $query = clone $baseQuery;
    if ($status !== 'all') {
        $query->where('status', $status);
    }

    $transfers = $query
        ->select([
            'id',
            'invoice_number',
            'transfer_date',
            'status',
            'from_warehouse_id',
            'to_warehouse_id',
            'from_project_unit_id',
            'to_project_unit_id',
            'created_by',
            'dispatched_at',
            'received_at',
            'created_at',
        ])
        ->with([
            'fromWarehouse:id,name',
            'toWarehouse:id,name',
            'fromProjectUnit:id,unit_name',
            'toProjectUnit:id,unit_name',
            'createdBy:id,name',
        ])
        ->latest()
        ->get();

    // ✅ حساب قيمة كل تحويل — نفس مصدر stock_movements_full دفعة واحدة
    $totalsByTransfer = $this->transferTotalsById($transfers->pluck('id')->all());
    foreach ($transfers as $transfer) {
        $transfer->total_value = (float) ($totalsByTransfer[$transfer->id] ?? 0);
    }

    $grandTotal = $transfers->sum('total_value');
    $canShowCost = auth()->user()->can('عرض التكلفة');
    $canEdit = auth()->user()->can('warehouse_transfers.update');
    $transferRows = [];
    foreach ($transfers as $index => $transfer) {
        $transferRows[] = $this->formatIndexRow($index + 1, $transfer, $canShowCost, $canEdit);
    }
    $transfersCount = $transfers->count();
    unset($transfers, $totalsByTransfer);

    // جلب جميع المنتجات لفلتر الصنف (التبويب الثاني)
    $allProducts = Product::where('status', 1)
        ->orderBy('name')
        ->get(['id', 'name', 'barcodes']);

    // ✅ جلب جميع الفئات لفلتر الفئة (التبويب الثالث) - بدون شرط status
    $categories = \App\Models\Category::orderBy('name')
        ->get(['id', 'name']);

    return view('warehouse_transfers.index', compact(
        'transferRows',
        'transfersCount',
        'warehouses',
        'allProducts',
        'defaultDateFrom',
        'defaultDateTo',
        'dateFrom',
        'dateTo',
        'fromWarehouseId',
        'toWarehouseId',
        'status',
        'stats',
        'grandTotal',
        'categories'
    ));
}
    /**
     * عرض صفحة إنشاء تحويل جديد
     */
    public function create()
    {
        $warehouses = auth()->user()->warehouses;
        
        if ($warehouses->isEmpty()) {
            return redirect()->route('dashboard')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        // جلب جميع المخازن (للقائمة الهدف)
        $allWarehouses = Warehouse::get();

        return view('warehouse_transfers.create', compact('warehouses', 'allWarehouses'));
    }

    /**
     * حفظ التحويل الجديد
     */
    public function store(Request $request)
    {
        // التحقق من البيانات الأساسية
        $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'from_project_unit_id' => 'required|exists:project_units,id',
            'to_warehouse_id' => 'required|exists:warehouses,id',
            'to_project_unit_id' => 'required|exists:project_units,id',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:0.001',
            'driver_name' => 'nullable|string|max:100',
            'driver_id' => 'nullable|string|max:50',
            'driver_num' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        // التحقق من عدم تكرار نفس المصدر والهدف
        if ($request->from_warehouse_id == $request->to_warehouse_id && 
            $request->from_project_unit_id == $request->to_project_unit_id) {
            return back()->with('error', 'لا يمكن التحويل من وإلى نفس المصدر والهدف.')
                        ->withInput();
        }

        DB::beginTransaction();

        try {
            // التحقق من الرصيد الحقيقي قبل الحفظ
            foreach ($request->products as $productData) {
                $stock = WarehouseProductStock::where('warehouse_id', $request->from_warehouse_id)
                    ->where('product_id', $productData['product_id'])
                    ->first();
                
                if (!$stock || DecimalHelper::toFloat($stock->stock) < DecimalHelper::toFloat($productData['quantity'])) {
                    $product = Product::find($productData['product_id']);
                    $productName = $product ? $product->name : 'الصنف #' . $productData['product_id'];
                    $availableStock = $stock ? $stock->stock : 0;
                    
                    throw new \Exception(
                        "الكمية المطلوبة للصنف '{$productName}' ({$productData['quantity']}) " .
                        "تتجاوز الرصيد الحقيقي ({$availableStock})"
                    );
                }
            }

            // إنشاء سجل التحويل
            $transfer = WarehouseTransfer::create([
                'from_warehouse_id' => $request->from_warehouse_id,
                'from_project_unit_id' => $request->from_project_unit_id,
                'to_warehouse_id' => $request->to_warehouse_id,
                'to_project_unit_id' => $request->to_project_unit_id,
                'transfer_date' => now()->format('Y-m-d'),
                'created_by' => Auth::id(),
                'status' => 'pending',
                'driver_name' => $request->driver_name,
                'driver_id' => $request->driver_id,
                'driver_num' => $request->driver_num,
                'notes' => $request->notes,
            ]);

            // إضافة المنتجات
            foreach ($request->products as $productData) {
                WarehouseTransferProduct::create([
                    'transfer_id' => $transfer->id,
                    'product_id' => $productData['product_id'],
                    'quantity' => $productData['quantity'],
                    'batch_number' => $productData['batch_number'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('warehouse_transfers.index')
                ->with('success', 'تم إنشاء طلب التحويل بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            
            return back()->with('error', 'حدث خطأ: ' . $e->getMessage())
                        ->withInput();
        }
    }

    /**
     * عرض تفاصيل التحويل
     */
    public function show($id)
    {
        $transfer = WarehouseTransfer::with([
            'fromWarehouse',
            'toWarehouse',
            'fromProjectUnit',
            'toProjectUnit',
            'createdBy',
            'transferProducts.product'
        ])->findOrFail($id);

        // التحقق من الصلاحية
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        if (!in_array($transfer->from_warehouse_id, $userWarehouseIds) && 
            !in_array($transfer->to_warehouse_id, $userWarehouseIds)) {
            abort(403, 'ليس لديك صلاحية لعرض هذا التحويل.');
        }

        // تعريف الإجراءات المسموح بها حسب الحالة
        $allowedActions = [];
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        
        switch ($transfer->status) {
            case 'pending':
                $allowedActions = ['edit', 'delete', 'dispatch', 'reject'];
                break;
            case 'in_transit':
                // يمكن للمخزن الهدف تسجيل الاستلام
                if (in_array($transfer->to_warehouse_id, $userWarehouseIds)) {
                    $allowedActions[] = 'receive';
                }
                break;
            case 'completed':
                $allowedActions = ['print'];
                break;
        }

        return view('warehouse_transfers.show', compact('transfer', 'allowedActions'));
    }

    /**
     * عرض الحركات المعلقة وفي الطريق الخاصة بالمخازن المعينة للمستخدم
     */
    public function Transfers()
    {
        $user = auth()->user();
        $userWarehouseIds = $user->warehouses->pluck('id')->toArray();

        $transfers = WarehouseTransfer::with(['fromWarehouse', 'toWarehouse', 'createdBy'])
            ->where(function ($query) use ($userWarehouseIds) {
                $query->whereIn('from_warehouse_id', $userWarehouseIds)
                    ->where('status', 'pending'); // فقط pending
            })
            ->orWhere(function ($query) use ($userWarehouseIds) {
                $query->whereIn('to_warehouse_id', $userWarehouseIds)
                    ->where('status', 'in_transit'); // فقط in_transit
            })
            ->orderBy('created_at', 'desc')
            ->get();

        Log::info('User Warehouses: ', $userWarehouseIds);
        Log::info('Transfers Count: ', [$transfers->count()]);
        Log::info('Transfer IDs shown: ', $transfers->pluck('id')->toArray());
        
        return view('warehouse_transfers.pending_transfer', compact('transfers'));
    }

    /**
     * تسجيل خروج البضاعة
     */
    public function dispatch(Request $request, $transferId)
{
    DB::beginTransaction();

    try {
        $transfer = WarehouseTransfer::with('transferProducts.product')->findOrFail($transferId);
        
        if ($transfer->status !== 'pending') {
            throw new \Exception('لا يمكن تسجيل الخروج.');
        }

        // التحقق من أن المستخدم لديه صلاحية على المخزن المصدر
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        if (!in_array($transfer->from_warehouse_id, $userWarehouseIds)) {
            throw new \Exception('ليس لديك إذن لتسجيل خروج البضاعة من هذا المخزن.');
        }

        // 1️⃣ خصم من المخزن المصدر مع قفل الصف وإعادة الفحص
        foreach ($transfer->transferProducts->sortBy('product_id') as $product) {
            $this->updateSourceStock(
                $transfer->from_warehouse_id,
                $product->product_id,
                $product->quantity,
                $transfer->id
            );
        }

        // ⭐⭐ 2️⃣ لا ننشئ تحويل وحدات هنا! فقط تحديث الحالة
        $transfer->update([
            'status' => 'in_transit',
            'dispatched_at' => now(),
        ]);

        DB::commit();
        return redirect()->route('warehouse_transfers.Transfers')
            ->with('success', 'تم تسجيل خروج البضاعة بنجاح! البضاعة الآن في الطريق.');
                
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'حدث خطأ: ' . $e->getMessage());
    }
}
    /**
     * تسجيل استلام البضاعة
     */
   public function receive(Request $request, $transferId)
{
    $transfer = WarehouseTransfer::with('transferProducts.product')->findOrFail($transferId);

    // التحقق من أن المخزن الهدف معين للمستخدم
    if (!auth()->user()->warehouses->pluck('id')->contains($transfer->to_warehouse_id)) {
        return back()->with('error', 'ليس لديك إذن للوصول إلى المخزن الهدف.');
    }

    if ($transfer->status !== 'in_transit') {
        return back()->with('error', 'لا يمكن تسجيل الاستلام، الفاتورة ليست في حالة في الطريق.');
    }

    DB::beginTransaction();

    try {
        // 1️⃣ أولاً: إنشاء تحويل الوحدات عند الاستلام فقط
        foreach ($transfer->transferProducts as $product) {
            $projectTransfer = ProjectUnitTransfer::create([
                'product_id' => $product->product_id,
                'from_project_unit_id' => $transfer->from_project_unit_id, // ⭐ من الوحدة الأولى
                'quantity' => DecimalHelper::toFloat($product->quantity),
                'notes' => 'تحويل مع استلام بضاعة من المخزن رقم: ' . $transfer->id,
                'created_by' => auth()->id(),
            ]);

            // ⭐⭐ هنا فقط ننشئ العنصر للوحدة الهدف
            ProjectUnitTransferItem::create([
                'transfer_id' => $projectTransfer->id,
                'to_project_unit_id' => $transfer->to_project_unit_id, // ⭐ إلى الوحدة الثانية
                'quantity' => DecimalHelper::toFloat($product->quantity),
                'notes' => 'وصول بضاعة إلى الوحدة. تحويل المخزن رقم: ' . $transfer->id,
                'status' => 'completed',
                'received_at' => now(),
            ]);
        }

        // 2️⃣ ثانياً: إضافة للمخزن الهدف مع قفل الصف
        foreach ($transfer->transferProducts->sortBy('product_id') as $product) {
            $this->updateTargetStock(
                $transfer->to_warehouse_id,
                $product->product_id,
                $product->quantity,
                $product->batch_number ?? null,
                $transfer->id
            );
        }

        // 3. تحديث الحالة
        $transfer->update([
            'status' => 'completed',
            'received_at' => now(),
        ]);

        DB::commit();
        return redirect()->route('warehouse_transfers.Transfers')
            ->with('success', 'تم استلام البضاعة والتحويل بين الوحدات بنجاح!');
            
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'حدث خطأ أثناء تسجيل الاستلام: ' . $e->getMessage());
    }
}

    /**
     * تحديث المخزون في المخزن المصدر
     */
    private function updateSourceStock($fromWarehouse, $productId, $quantity, $transferId)
    {
        $quantity = DecimalHelper::toFloat($quantity);
        $fromStock = WarehouseProductStock::where('warehouse_id', $fromWarehouse)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();
            
        if (!$fromStock) {
            throw new \Exception("المنتج غير موجود في المخزن المصدر.");
        }
        
        if ($fromStock->stock < $quantity - 0.0001) {
            throw new \Exception(
                "الكمية المطلوبة غير متوفرة في المخزن المصدر. المطلوب: {$quantity}, المتاح: {$fromStock->stock}"
            );
        }

        $fromStock->stock = $fromStock->stock - $quantity;
        $fromStock->last_outgoing_stock = $quantity;
        $fromStock->last_stock_update = now();
        $fromStock->save();

        StockMovement::create([
            'product_id' => $productId,
            'warehouse_id' => $fromWarehouse,
            'quantity' => -DecimalHelper::toFloat($quantity),
            'movement_type' => 'warehouse_transfer_out',
            'transfer_id' => $transferId,
            'movement_date' => now(),
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * تحديث المخزون في المخزن الهدف
     */
    private function updateTargetStock($toWarehouse, $productId, $quantity, $batchNumber, $transferId)
    {
        $quantity = DecimalHelper::toFloat($quantity);
        $toStock = WarehouseProductStock::where('warehouse_id', $toWarehouse)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($toStock) {
            $toStock->stock = $toStock->stock + $quantity;
            $toStock->last_incoming_stock = $quantity;
            $toStock->last_stock_update = now();
            $toStock->save();
        } else {
            $toStock = WarehouseProductStock::create([
                'warehouse_id' => $toWarehouse,
                'product_id' => $productId,
                'stock' => $quantity,
                'batch_number' => $batchNumber,
                'last_incoming_stock' => $quantity,
                'last_stock_update' => now(),
                'created_by' => auth()->id(),
            ]);
        }

        StockMovement::create([
            'product_id' => $productId,
            'warehouse_id' => $toWarehouse,
            'quantity' => DecimalHelper::toFloat($quantity),
            'movement_type' => 'warehouse_transfer_in',
            'transfer_id' => $transferId,
            'movement_date' => now(),
            'created_by' => auth()->id(),
        ]);

        return $toStock;
    }

    /**
     * صفحة تعديل التحويل (فقط إذا كان pending)
     */
    public function edit($id)
    {
        $transfer = WarehouseTransfer::with([
            'transferProducts.product',
            'fromWarehouse',
            'toWarehouse',
            'fromProjectUnit',
            'toProjectUnit'
        ])->findOrFail($id);

        if ($transfer->status !== 'pending') {
            return redirect()->route('warehouse_transfers.show', $id)
                ->with('error', 'لا يمكن تعديل تحويل تم معالجته.');
        }

        $warehouses = auth()->user()->warehouses;
        $allWarehouses = Warehouse::get();

        return view('warehouse_transfers.edit', compact('transfer', 'warehouses', 'allWarehouses'));
    }

    /**
     * تحديث التحويل
     */
    public function update(Request $request, $id)
    {
        $transfer = WarehouseTransfer::with('transferProducts')->findOrFail($id);

        if ($transfer->status !== 'pending') {
            return redirect()->route('warehouse_transfers.show', $id)
                ->with('error', 'لا يمكن تعديل تحويل تم معالجته.');
        }

        $request->validate([
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:0.001',
            'driver_name' => 'nullable|string|max:100',
            'driver_id' => 'nullable|string|max:50',
            'driver_num' => 'nullable|string|max:50',
        ]);

        DB::beginTransaction();

        try {
            // التحقق من الرصيد الحقيقي
            foreach ($request->products as $productData) {
                $stock = WarehouseProductStock::where('warehouse_id', $transfer->from_warehouse_id)
                    ->where('product_id', $productData['product_id'])
                    ->first();
                
                if (!$stock || DecimalHelper::toFloat($stock->stock) < DecimalHelper::toFloat($productData['quantity'])) {
                    $product = Product::find($productData['product_id']);
                    $productName = $product ? $product->name : 'الصنف #' . $productData['product_id'];
                    $availableStock = $stock ? $stock->stock : 0;
                    
                    throw new \Exception(
                        "الكمية المطلوبة للصنف '{$productName}' ({$productData['quantity']}) " .
                        "تتجاوز الرصيد الحقيقي ({$availableStock})"
                    );
                }
            }

            // تحديث بيانات التحويل
            $transfer->update([
                'driver_name' => $request->driver_name,
                'driver_id' => $request->driver_id,
                'driver_num' => $request->driver_num,
            ]);

            // حذف المنتجات القديمة وإضافة الجديدة
            $transfer->transferProducts()->delete();
            
            foreach ($request->products as $productData) {
                WarehouseTransferProduct::create([
                    'transfer_id' => $transfer->id,
                    'product_id' => $productData['product_id'],
                    'quantity' => $productData['quantity'],
                    'batch_number' => $productData['batch_number'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('warehouse_transfers.show', $id)
                ->with('success', 'تم تحديث التحويل بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            
            return back()->with('error', 'حدث خطأ: ' . $e->getMessage())
                        ->withInput();
        }
    }

    /**
     * حذف التحويل (فقط إذا كان pending)
     */
    public function destroy($id)
    {
        $transfer = WarehouseTransfer::findOrFail($id);

        if ($transfer->status !== 'pending') {
            return redirect()->route('warehouse_transfers.show', $id)
                ->with('error', 'لا يمكن حذف تحويل تم معالجته.');
        }

        $transfer->delete();

        return redirect()->route('warehouse_transfers.index')
            ->with('success', 'تم حذف التحويل بنجاح!');
    }

    /**
     * رفض طلب التحويل
     */
    public function reject($id, Request $request)
    {
        $request->validate([
            'rejection_reason' => 'required|string|min:5',
        ]);
        
        $transfer = WarehouseTransfer::findOrFail($id);
        
        if ($transfer->status !== 'pending') {
            return back()->with('error', 'لا يمكن رفض هذا الطلب.');
        }
        
        $transfer->update([
            'status' => 'rejected',
            'notes' => ($transfer->notes ? $transfer->notes . "\n" : '') .
                      "سبب الرفض: " . $request->rejection_reason,
        ]);
        
        return redirect()->route('warehouse_transfers.index')
            ->with('success', 'تم رفض طلب التحويل.');
    }

    /**
     * تحديث حالة التحويل (للمسؤولين)
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,in_transit,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $transfer = WarehouseTransfer::findOrFail($id);
        $oldStatus = $transfer->status;

        // التدفق الجديد (ثلاث حالات رئيسية)
        $allowedTransitions = [
            'pending' => ['in_transit', 'cancelled'],
            'in_transit' => ['completed', 'cancelled'],
        ];

        if (!isset($allowedTransitions[$oldStatus]) || 
            !in_array($request->status, $allowedTransitions[$oldStatus])) {
            return back()->with('error', 'تغيير الحالة غير مسموح به.');
        }

        $updateData = [
            'status' => $request->status,
            'notes' => ($transfer->notes ? $transfer->notes . "\n" : '') .
                      "تغيير الحالة من {$oldStatus} إلى {$request->status}: " . 
                      ($request->notes ?: ''),
        ];

        // تسجيل التواريخ المناسبة
        if ($request->status === 'in_transit') {
            $updateData['dispatched_at'] = now();
        } elseif ($request->status === 'completed') {
            $updateData['received_at'] = now();
        }

        $transfer->update($updateData);

        return redirect()->route('warehouse_transfers.show', $id)
            ->with('success', 'تم تحديث حالة التحويل بنجاح!');
    }

    /**
     * طباعة إذن النقل
     */
    public function print($id)
    {
        $transfer = WarehouseTransfer::with([
            'fromWarehouse',
            'toWarehouse',
            'fromProjectUnit',
            'toProjectUnit',
            'transferProducts.product',
            'createdBy'
        ])->findOrFail($id);

        // التحقق من الصلاحية
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        if (!in_array($transfer->from_warehouse_id, $userWarehouseIds) && 
            !in_array($transfer->to_warehouse_id, $userWarehouseIds)) {
            abort(403, 'ليس لديك صلاحية لطباعة هذا التحويل.');
        }

        return view('warehouse_transfers.print', compact('transfer'));
    }

    /**
     * تقرير التحويلات
     */
    public function report(Request $request)
    {
        $warehouses = auth()->user()->warehouses;
        $warehouseIds = $warehouses->pluck('id');

        $dateFrom = $request->get('date_from', now()->subMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $warehouseFilter = $request->get('warehouse_id');
        $statusFilter = $request->get('status', 'all');

        $query = WarehouseTransfer::with([
            'fromWarehouse',
            'toWarehouse',
            'transferProducts.product'
        ])->whereBetween('transfer_date', [$dateFrom, $dateTo]);

        if ($warehouseFilter && in_array($warehouseFilter, $warehouseIds->toArray())) {
            $query->where(function($q) use ($warehouseFilter) {
                $q->where('from_warehouse_id', $warehouseFilter)
                  ->orWhere('to_warehouse_id', $warehouseFilter);
            });
        } else {
            $query->whereIn('from_warehouse_id', $warehouseIds);
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $transfers = $query->latest()->get();

        // إحصائيات التقرير محدثة
        $reportStats = [
            'total_transfers' => $transfers->count(),
            'total_quantity' => $transfers->sum(function($transfer) {
                return $transfer->transferProducts->sum('quantity');
            }),
            'total_products' => $transfers->flatMap->transferProducts->unique('product_id')->count(),
            'pending_transfers' => $transfers->where('status', 'pending')->count(),
            'in_transit_transfers' => $transfers->where('status', 'in_transit')->count(),
            'completed_transfers' => $transfers->where('status', 'completed')->count(),
        ];

        return view('warehouse_transfers.report', compact(
            'transfers', 
            'warehouses', 
            'dateFrom', 
            'dateTo', 
            'warehouseFilter', 
            'statusFilter',
            'reportStats'
        ));
    }

    /**
     * تتبع حركة البضاعة في التحويل
     */
    public function trackTransfer($id)
    {
        $transfer = WarehouseTransfer::with([
            'transferProducts.product',
            'fromWarehouse',
            'toWarehouse',
            'stockMovements'
        ])->findOrFail($id);

        // التحقق من الصلاحية
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        if (!in_array($transfer->from_warehouse_id, $userWarehouseIds) && 
            !in_array($transfer->to_warehouse_id, $userWarehouseIds)) {
            abort(403, 'ليس لديك صلاحية لعرض تتبع هذا التحويل.');
        }

        // جلب حركات المخزون المرتبطة بهذا التحويل
        $movements = StockMovement::where('transfer_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        // جلب تحويلات الوحدات المرتبطة
        $unitTransfers = ProjectUnitTransfer::where('notes', 'like', '%خروج بضاعة للتحويل بين المخازن رقم: ' . $id . '%')
            ->with('items.toProjectUnit')
            ->get();

        return view('warehouse_transfers.track', compact('transfer', 'movements', 'unitTransfers'));
    }

    // ============ دوال AJAX ============

    /**
     * جلب الوحدات التابعة لمخزن معين
     */
    public function getUnitsByWarehouse(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);
        
        $units = ProjectUnit::where('warehouse_id', $request->warehouse_id)
            ->orWhereNull('warehouse_id') // الوحدات العامة
            ->orderBy('unit_name')
            ->get(['id', 'unit_name']);
            
        return response()->json($units);
    }

    /**
     * جلب المنتجات المتاحة في المخزن والوحدة
     */
    public function getAvailableProducts(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'project_unit_id' => 'nullable|exists:project_units,id',
        ]);
        
        // جلب المنتجات التي لها رصيد في المخزن
        $products = Product::whereHas('warehouseStocks', function($query) use ($request) {
                $query->where('warehouse_id', $request->warehouse_id)
                      ->where('stock', '>', 0);
            })
            ->with(['warehouseStocks' => function($query) use ($request) {
                $query->where('warehouse_id', $request->warehouse_id);
            }])
            ->where('status', 1)
            ->orderBy('name')
            ->get()
            ->map(function($product) use ($request) {
                // حساب الرصيد المتاح
                $available = WarehouseTransfer::checkAvailableStock(
                    $product->id,
                    $request->warehouse_id,
                    $request->project_unit_id
                );
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'barcodes' => $product->barcodes,
                    'available' => $available,
                    'formatted_available' => number_format($available, 3),
                ];
            })
            ->filter(function($product) {
                return $product['available'] > 0;
            })
            ->values();
            
        return response()->json($products);
    }

    /**
     * جلب الرصيد الدقيق لمنتج في مخزن ووحدة معينة
     */
    public function getProductStock(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'project_unit_id' => 'nullable|exists:project_units,id',
        ]);
        
        $available = WarehouseTransfer::checkAvailableStock(
            $request->product_id,
            $request->warehouse_id,
            $request->project_unit_id
        );
        
        return response()->json([
            'success' => true,
            'available' => $available,
            'formatted' => number_format($available, 3),
        ]);
    }

    /**
     * جلب التحويلات لإحصائيات Dashboard
     */
    public function getDashboardStats()
    {
        $userWarehouseIds = auth()->user()->warehouses->pluck('id');
        
        $stats = [
            'pending_transfers' => WarehouseTransfer::whereIn('from_warehouse_id', $userWarehouseIds)
                ->where('status', 'pending')->count(),
            'in_transit_transfers' => WarehouseTransfer::whereIn('from_warehouse_id', $userWarehouseIds)
                ->where('status', 'in_transit')->count(),
            'today_transfers' => WarehouseTransfer::whereIn('from_warehouse_id', $userWarehouseIds)
                ->whereDate('created_at', today())->count(),
            'total_value' => DB::table('warehouse_transfer_products as wtp')
                ->join('products as p', 'wtp.product_id', '=', 'p.id')
                ->join('warehouse_transfers as wt', 'wtp.transfer_id', '=', 'wt.id')
                ->whereIn('wt.from_warehouse_id', $userWarehouseIds)
                ->where('wt.status', 'completed')
                ->sum(DB::raw('wtp.quantity * COALESCE(p.price, 0)')),
        ];
        
        return response()->json($stats);
    }

    /**
     * استعادة تحويل محذوف (Soft Delete)
     */
    public function restore($id)
    {
        $transfer = WarehouseTransfer::withTrashed()->findOrFail($id);
        
        if ($transfer->trashed()) {
            $transfer->restore();
            
            return redirect()->route('warehouse_transfers.show', $id)
                ->with('success', 'تم استعادة التحويل بنجاح!');
        }
        
        return back()->with('error', 'التحويل غير محذوف.');
    }

    /**
     * حذف نهائي لتحويل
     */
    public function forceDelete($id)
    {
        $transfer = WarehouseTransfer::withTrashed()->findOrFail($id);
        
        if ($transfer->trashed()) {
            // يجب أن يكون التحويل pending ومحذوف soft
            if ($transfer->status === 'pending') {
                $transfer->forceDelete();
                
                return redirect()->route('warehouse_transfers.index')
                    ->with('success', 'تم الحذف النهائي للتحويل!');
            }
            
            return back()->with('error', 'لا يمكن حذف تحويل تم معالجته.');
        }
        
        return back()->with('error', 'يجب حذف التحويل أولاً.');
    }

    /**
     * جلب رصيد المنتج في المخزن
     */
    public function getStock(Request $request)
    {
        Log::info('تم استدعاء getStock', $request->all());

        $productId = $request->input('product_id');
        $warehouseId = $request->input('warehouse_id');

        $stockRecord = WarehouseProductStock::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        $balance = $stockRecord ? $stockRecord->stock : 0;

        Log::info('الرصيد:', ['balance' => $balance]);

        return response()->json(['balance' => $balance]);
    }

    /**
     * جلب المنتجات المتاحة في المخزن
     */
    public function getProductsByWarehouse(Request $request)
    {
        $warehouseId = $request->input('warehouse_id');

        $stocks = WarehouseProductStock::with('product')
            ->where('warehouse_id', $warehouseId)
            ->where('stock', '>', 0.000)
            ->get();

        $products = $stocks->map(function ($stock) {
            return [
                'id' => $stock->product->id,
                'name' => $stock->product->name,
                'stock' => $stock->stock,
            ];
        });

        return response()->json($products);
    }
    
public function getDetailsData(Request $request)
{
    try {
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        
        if (empty($userWarehouseIds)) {
            return response()->json([]);
        }

        // التواريخ الافتراضية
        $defaultDateTo = now()->format('Y-m-d');
        $defaultDateFrom = now()->subMonths(2)->format('Y-m-d');
        
        $dateFrom = $request->get('date_from', $defaultDateFrom);
        $dateTo = $request->get('date_to', $defaultDateTo);

        $query = WarehouseTransfer::with([
            'fromWarehouse',
            'toWarehouse',
            'fromProjectUnit',
            'toProjectUnit',
            'transferProducts.product',
            'createdBy'
        ])->where(function($q) use ($userWarehouseIds) {
            $q->whereIn('from_warehouse_id', $userWarehouseIds)
              ->orWhereIn('to_warehouse_id', $userWarehouseIds);
        });

        // فلتر التاريخ
        if ($dateFrom) {
            $query->whereDate('transfer_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('transfer_date', '<=', $dateTo);
        }

        // فلتر من مخزن
        if ($request->filled('from_warehouse_id')) {
            $fromId = $request->from_warehouse_id;
            if (in_array($fromId, $userWarehouseIds)) {
                $query->where('from_warehouse_id', $fromId);
            }
        }

        // فلتر إلى مخزن
        if ($request->filled('to_warehouse_id')) {
            $toId = $request->to_warehouse_id;
            if (in_array($toId, $userWarehouseIds)) {
                $query->where('to_warehouse_id', $toId);
            }
        }

        // فلتر الحالة
        if ($request->filled('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        // فلتر الصنف
        if ($request->filled('product_id')) {
            $query->whereHas('transferProducts', function($q) use ($request) {
                $q->where('product_id', $request->product_id);
            });
        }

        $transfers = $query->latest()->get();
        $unitPrices = $this->transferUnitPrices($transfers->pluck('id')->all());
        
        $details = [];
        
        foreach ($transfers as $transfer) {
            if ($transfer->transferProducts->isEmpty()) {
                continue;
            }
            
            foreach ($transfer->transferProducts as $product) {
                $priceKey = $transfer->id . ':' . $product->product_id;
                $unitPrice = $unitPrices[$priceKey] ?? $product->product->price ?? 0;
                $quantity = (float) $product->quantity;
                $totalPrice = $unitPrice * $quantity;
                
                $details[] = [
                    'product_id' => $product->product_id,
                    'product_name' => $product->product->name ?? 'غير محدد',
                    'product_barcode' => $product->product->barcodes ?? '',
                    'invoice_number' => $transfer->invoice_number ?? 'غير متوفر',
                    'transfer_date' => $transfer->transfer_date ?? '',
                    'transfer_id' => $transfer->id,
                    'from_warehouse' => $transfer->fromWarehouse->name ?? 'غير محدد',
                    'from_unit' => $transfer->fromProjectUnit->unit_name ?? 'غير محدد',
                    'to_warehouse' => $transfer->toWarehouse->name ?? 'غير محدد',
                    'to_unit' => $transfer->toProjectUnit->unit_name ?? 'غير محدد',
                    'quantity' => number_format($quantity, 2, '.', ''),
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'total_price' => number_format($totalPrice, 2, '.', ''),
                    'batch_number' => $product->batch_number ?? '',
                    'status' => $transfer->status,
                    'created_by' => $transfer->createdBy->name ?? 'غير محدد',
                ];
            }
        }
        
        return response()->json($details);
        
    } catch (\Exception $e) {
        \Log::error('Error in getDetailsData: ' . $e->getMessage());
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function getCategoriesData(Request $request)
{
    try {
        $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
        
        if (empty($userWarehouseIds)) {
            return response()->json([]);
        }

        // التواريخ الافتراضية
        $defaultDateTo = now()->format('Y-m-d');
        $defaultDateFrom = now()->subMonths(2)->format('Y-m-d');
        
        $dateFrom = $request->get('date_from', $defaultDateFrom);
        $dateTo = $request->get('date_to', $defaultDateTo);

        // بناء الاستعلام الأساسي للتحويلات
        $query = WarehouseTransfer::where(function($q) use ($userWarehouseIds) {
            $q->whereIn('from_warehouse_id', $userWarehouseIds)
              ->orWhereIn('to_warehouse_id', $userWarehouseIds);
        });

        // فلتر التاريخ
        if ($dateFrom) {
            $query->whereDate('transfer_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('transfer_date', '<=', $dateTo);
        }

        // فلتر من مخزن
        if ($request->filled('from_warehouse_id')) {
            $fromId = $request->from_warehouse_id;
            if (in_array($fromId, $userWarehouseIds)) {
                $query->where('from_warehouse_id', $fromId);
            }
        }

        // فلتر إلى مخزن
        if ($request->filled('to_warehouse_id')) {
            $toId = $request->to_warehouse_id;
            if (in_array($toId, $userWarehouseIds)) {
                $query->where('to_warehouse_id', $toId);
            }
        }

        // فلتر الحالة
        if ($request->filled('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        // جلب التحويلات مع منتجاتها
        $transfers = $query->with(['transferProducts.product.category'])->get();
        $unitPrices = $this->transferUnitPrices($transfers->pluck('id')->all());

        // تجميع البيانات حسب الفئة
        $categoriesData = [];

        foreach ($transfers as $transfer) {
            foreach ($transfer->transferProducts as $product) {
                $category = $product->product->category ?? null;
                if (!$category) {
                    continue;
                }

                $categoryId = $category->id;
                $categoryName = $category->name;

                if (!isset($categoriesData[$categoryId])) {
                    $categoriesData[$categoryId] = [
                        'category_id' => $categoryId,
                        'category_name' => $categoryName,
                        'total_quantity' => 0,
                        'total_value' => 0,
                        'product_count' => 0,
                        'transfer_count' => 0,
                        'products' => []
                    ];
                }

                $priceKey = $transfer->id . ':' . $product->product_id;
                $unitPrice = $unitPrices[$priceKey] ?? $product->product->price ?? 0;
                $quantity = (float) $product->quantity;
                $totalPrice = $unitPrice * $quantity;

                // تحديث بيانات الفئة
                $categoriesData[$categoryId]['total_quantity'] += $quantity;
                $categoriesData[$categoryId]['total_value'] += $totalPrice;
                
                // إضافة المنتج إلى قائمة المنتجات في الفئة (لتجنب تكرار حساب عدد الأصناف)
                if (!in_array($product->product_id, $categoriesData[$categoryId]['products'])) {
                    $categoriesData[$categoryId]['products'][] = $product->product_id;
                    $categoriesData[$categoryId]['product_count']++;
                }
                
                $categoriesData[$categoryId]['transfer_count']++;
            }
        }

        // فلتر الفئة
        if ($request->filled('category_id')) {
            $categoriesData = array_filter($categoriesData, function($item) use ($request) {
                return $item['category_id'] == $request->category_id;
            });
        }

        // تحويل إلى array وترتيب حسب الاسم
        $categoriesData = array_values($categoriesData);
        usort($categoriesData, function($a, $b) {
            return strcmp($a['category_name'], $b['category_name']);
        });

        // إضافة رقم تسلسلي
        $result = [];
        foreach ($categoriesData as $index => $item) {
            $result[] = [
                'index' => $index + 1,
                'category_id' => $item['category_id'],
                'category_name' => $item['category_name'],
                'product_count' => $item['product_count'],
                'total_quantity' => number_format($item['total_quantity'], 2, '.', ''),
                'total_value' => number_format($item['total_value'], 2, '.', ''),
                'transfer_count' => $item['transfer_count'],
            ];
        }

        return response()->json($result);
        
    } catch (\Exception $e) {
        \Log::error('Error in getCategoriesData: ' . $e->getMessage());
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

/**
 * طباعة تقرير الفئات
 */
public function printCategoriesReport(Request $request)
{
    $userWarehouseIds = auth()->user()->warehouses->pluck('id')->toArray();
    
    if (empty($userWarehouseIds)) {
        return back()->with('error', 'لا توجد مخازن مرتبطة بحسابك.');
    }

    // التواريخ
    $dateFrom = $request->get('date_from', now()->subMonths(2)->format('Y-m-d'));
    $dateTo = $request->get('date_to', now()->format('Y-m-d'));

    // بناء الاستعلام
    $query = WarehouseTransfer::where(function($q) use ($userWarehouseIds) {
        $q->whereIn('from_warehouse_id', $userWarehouseIds)
          ->orWhereIn('to_warehouse_id', $userWarehouseIds);
    });

    // فلتر التاريخ
    if ($dateFrom) {
        $query->whereDate('transfer_date', '>=', $dateFrom);
    }
    if ($dateTo) {
        $query->whereDate('transfer_date', '<=', $dateTo);
    }

    // فلتر من مخزن
    if ($request->filled('from_warehouse_id')) {
        $fromId = $request->from_warehouse_id;
        if (in_array($fromId, $userWarehouseIds)) {
            $query->where('from_warehouse_id', $fromId);
        }
    }

    // فلتر إلى مخزن
    if ($request->filled('to_warehouse_id')) {
        $toId = $request->to_warehouse_id;
        if (in_array($toId, $userWarehouseIds)) {
            $query->where('to_warehouse_id', $toId);
        }
    }

    // فلتر الحالة
    if ($request->filled('status') && $request->status != 'all') {
        $query->where('status', $request->status);
    }

    // جلب التحويلات
    $transfers = $query->with(['transferProducts.product.category', 'fromWarehouse', 'toWarehouse'])->get();
    $unitPrices = $this->transferUnitPrices($transfers->pluck('id')->all());

    // ===== حساب الإحصائيات =====
    $totalItems = 0;
    $totalQuantity = 0;
    $totalTransfers = $transfers->count();
    $totalCost = 0;
    $warehousesFrom = [];
    $warehousesTo = [];

    // تجميع البيانات حسب الفئة
    $categoriesData = [];

    foreach ($transfers as $transfer) {
        if ($transfer->fromWarehouse) {
            $warehousesFrom[$transfer->fromWarehouse->id] = $transfer->fromWarehouse->name;
        }
        if ($transfer->toWarehouse) {
            $warehousesTo[$transfer->toWarehouse->id] = $transfer->toWarehouse->name;
        }

        foreach ($transfer->transferProducts as $product) {
            $category = $product->product->category ?? null;
            $categoryId = $category ? $category->id : 'uncategorized';
            $categoryName = $category ? $category->name : 'بدون فئة';

            $priceKey = $transfer->id . ':' . $product->product_id;
            $unitPrice = $unitPrices[$priceKey] ?? $product->product->price ?? 0;
            $quantity = (float) $product->quantity;
            $totalPrice = $unitPrice * $quantity;

            $totalItems++;
            $totalQuantity += $quantity;
            $totalCost += $totalPrice;

            if (!isset($categoriesData[$categoryId])) {
                $categoriesData[$categoryId] = [
                    'category_id' => $categoryId,
                    'category_name' => $categoryName,
                    'total_quantity' => 0,
                    'total_value' => 0,
                    'product_count' => 0,
                    'transfer_count' => 0,
                    'products' => []
                ];
            }

            $categoriesData[$categoryId]['total_quantity'] += $quantity;
            $categoriesData[$categoryId]['total_value'] += $totalPrice;
            
            if (!in_array($product->product_id, $categoriesData[$categoryId]['products'])) {
                $categoriesData[$categoryId]['products'][] = $product->product_id;
                $categoriesData[$categoryId]['product_count']++;
            }
            
            $categoriesData[$categoryId]['transfer_count']++;
        }
    }

    // تحويل إلى array وترتيب حسب الاسم
    $categoriesData = array_values($categoriesData);
    usort($categoriesData, function($a, $b) {
        return strcmp($a['category_name'], $b['category_name']);
    });

    // إضافة رقم تسلسلي
    $result = [];
    foreach ($categoriesData as $index => $item) {
        $result[] = [
            'index' => $index + 1,
            'category_id' => $item['category_id'],
            'category_name' => $item['category_name'],
            'product_count' => $item['product_count'],
            'total_quantity' => number_format($item['total_quantity'], 2, '.', ','),
            'total_value' => number_format($item['total_value'], 2, '.', ','),
            'transfer_count' => $item['transfer_count'],
        ];
    }

    $statistics = [
        'total_items' => $totalItems,
        'total_quantity' => number_format($totalQuantity, 2, '.', ','),
        'total_transfers' => $totalTransfers,
        'total_cost' => number_format($totalCost, 2, '.', ','),
        'warehouses_from_count' => count($warehousesFrom),
        'warehouses_to_count' => count($warehousesTo),
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ];

    return view('warehouse_transfers.print_categories', compact('result', 'statistics'));
}

    /**
     * إجمالي قيمة كل تحويل من نفس مصدر الشاشة السابق، دفعة واحدة.
     */
    private function transferTotalsById(array $transferIds): array
    {
        $totals = [];
        if (empty($transferIds)) {
            return $totals;
        }

        foreach (array_chunk($transferIds, 1000) as $chunk) {
            $rows = DB::table('stock_movements_full')
                ->select('transfer_id', DB::raw('SUM(total_amount) as total_amount'))
                ->whereIn('transfer_id', $chunk)
                ->whereIn('movement_type', ['incoming', 'warehouse_transfer_in'])
                ->groupBy('transfer_id')
                ->get();

            foreach ($rows as $row) {
                $totals[(int) $row->transfer_id] = (float) $row->total_amount;
            }
        }

        return $totals;
    }

    /**
     * سعر الوحدة لكل صنف داخل التحويل من نفس مصدر الشاشة السابق، دفعة واحدة.
     */
    private function transferUnitPrices(array $transferIds): array
    {
        $prices = [];
        if (empty($transferIds)) {
            return $prices;
        }

        foreach (array_chunk($transferIds, 1000) as $chunk) {
            $rows = DB::table('stock_movements_full')
                ->select('transfer_id', 'product_id', 'unit_price')
                ->whereIn('transfer_id', $chunk)
                ->whereIn('movement_type', ['incoming', 'warehouse_transfer_in'])
                ->get();

            foreach ($rows as $row) {
                $key = $row->transfer_id . ':' . $row->product_id;
                if (!isset($prices[$key])) {
                    $prices[$key] = (float) $row->unit_price;
                }
            }
        }

        return $prices;
    }

    private function formatIndexRow(int $rowNumber, WarehouseTransfer $transfer, bool $canShowCost, bool $canEdit): array
    {
        $statusColors = [
            'pending' => 'warning',
            'in_transit' => 'info',
            'completed' => 'success',
            'cancelled' => 'danger',
        ];
        $statusTexts = [
            'pending' => '⏳ قيد الانتظار',
            'in_transit' => '🚚 في الطريق',
            'completed' => '✅ مكتمل',
            'cancelled' => '❌ ملغي',
        ];
        $color = $statusColors[$transfer->status] ?? 'secondary';
        $statusText = $statusTexts[$transfer->status] ?? $transfer->status;

        $fromHtml = '<div class="d-flex flex-column"><span class="fw-bold">'
            . e($transfer->fromWarehouse->name ?? 'غير متوفر') . '</span>';
        if ($transfer->fromProjectUnit) {
            $fromHtml .= '<small class="text-muted"><i class="fas fa-cube text-info me-1"></i>'
                . e($transfer->fromProjectUnit->unit_name ?? '') . '</small>';
        }
        if ($transfer->dispatched_at) {
            $fromHtml .= '<small class="text-muted"><i class="fas fa-clock me-1"></i>'
                . e(\Carbon\Carbon::parse($transfer->dispatched_at)->format('d/m/Y H:i')) . '</small>';
        }
        $fromHtml .= '</div>';

        $toHtml = '<div class="d-flex flex-column"><span class="fw-bold">'
            . e($transfer->toWarehouse->name ?? 'غير متوفر') . '</span>';
        if ($transfer->toProjectUnit) {
            $toHtml .= '<small class="text-muted"><i class="fas fa-cube text-info me-1"></i>'
                . e($transfer->toProjectUnit->unit_name ?? '') . '</small>';
        }
        if ($transfer->received_at) {
            $toHtml .= '<small class="text-muted"><i class="fas fa-clock me-1"></i>'
                . e(\Carbon\Carbon::parse($transfer->received_at)->format('d/m/Y H:i')) . '</small>';
        }
        $toHtml .= '</div>';

        $actions = '<div class="btn-group btn-group-sm" role="group">'
            . '<a href="' . e(route('warehouse_transfers.show', $transfer->id)) . '" class="btn btn-outline-info" title="عرض">'
            . '<i class="fas fa-eye"></i></a>';
        if ($transfer->status == 'pending' && $canEdit) {
            $actions .= '<a href="' . e(route('warehouse_transfers.edit', $transfer->id)) . '" class="btn btn-outline-warning" title="تعديل">'
                . '<i class="fas fa-edit"></i></a>';
        }
        if ($transfer->status == 'pending') {
            $actions .= '<button type="button" class="btn btn-outline-danger" onclick="deleteTransfer(' . (int) $transfer->id . ')" title="حذف">'
                . '<i class="fas fa-trash"></i></button>';
        }
        $actions .= '</div>';

        $row = [
            '<span class="fw-bold">' . $rowNumber . '</span>',
            '<span class="fw-bold text-primary">' . e($transfer->invoice_number ?? 'غير متوفر') . '</span>',
            e($transfer->transfer_date ?? 'غير متوفر'),
            $fromHtml,
            $toHtml,
        ];

        if ($canShowCost) {
            $row[] = '<span class="fw-bold text-success">' . number_format($transfer->total_value ?? 0, 2)
                . '</span><br><small class="text-muted">د.ل</small>';
        }

        $row[] = '<span class="badge bg-' . $color . '-subtle text-' . $color . ' p-2 px-3 rounded-pill">'
            . e($statusText) . '</span>';
        $row[] = '<small>' . e($transfer->createdBy->name ?? 'غير متوفر') . '</small>';
        $row[] = $actions;

        return $row;
    }
}