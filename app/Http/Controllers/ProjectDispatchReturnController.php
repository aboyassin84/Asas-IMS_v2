<?php

namespace App\Http\Controllers;

use App\Models\ProjectDispatchReturn;
use App\Models\ProjectDispatchReturnItem;
use App\Models\WarehouseProductStock;
use App\Models\StockMovement;
use App\Models\Product;
use App\Models\ProjectUnit;
use App\Helpers\DecimalHelper;
use App\Services\StockCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ProjectDispatchReturnController extends Controller
{
    // ============================================
    // ثوابت للتحكم في أقفال التطبيق
    // ============================================
    const LOCK_TIMEOUT_SECONDS = 60;
    const CACHE_LOCK_PREFIX = 'return_lock_';
    
    protected $stockService;
    
    public function __construct(StockCalculationService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    /**
     * عرض قائمة المرتجعات
     */
    public function index()
    {
        $userWarehouses = auth()->user()->warehouses->pluck('id');
        
        $products = Product::select('id', 'name', 'unit', 'barcodes')
            ->get()
            ->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code ?? '',
                    'unit' => $product->unit ?? 'وحدة',
                    'barcodes' => $product->barcodes
                ];
            });

        $returns = ProjectDispatchReturn::with(['warehouse', 'creator', 'projectUnit'])
            ->whereIn('warehouse_id', $userWarehouses)
            ->latest()
            ->paginate(20);

        return view('project_dispatch_returns.index', compact('returns','products'));
    }

    /**
     * عرض صفحة إنشاء مرتجع
     */
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('project-dispatch-returns.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $products = Product::select('id', 'name', 'unit', 'barcodes')
            ->get()
            ->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code ?? '',
                    'unit' => $product->unit ?? 'وحدة',
                    'barcodes' => $product->barcodes
                ];
            });

        return view('project_dispatch_returns.create', compact('userWarehouses', 'products'));
    }

    /**
     * جلب وحدات المشروع للمخزن
     */
    public function getWarehouseUnits($warehouseId)
    {
        if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
            return response()->json(['error' => 'غير مصرح'], 403);
        }

        try {
            $units = ProjectUnit::where('warehouse_id', $warehouseId)
                ->with('warehouse')
                ->get()
                ->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'unit_name' => $unit->unit_name,
                        'project_name' => $unit->warehouse->name ?? 'غير محدد',
                        'full_name' => $unit->unit_name
                    ];
                });

            return response()->json($units);

        } catch (\Exception $e) {
            Log::error('Error in getWarehouseUnits', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات'], 500);
        }
    }

    /**
     * جلب الأصناف القابلة للإرجاع باستخدام السيرفيس
     */
    public function getReturnableProducts($projectUnitId)
    {
        try {
            $projectUnit = ProjectUnit::find($projectUnitId);
            
            if (!$projectUnit) {
                return response()->json(['error' => 'وحدة المشروع غير موجودة'], 404);
            }

            if (!auth()->user()->warehouses->pluck('id')->contains($projectUnit->warehouse_id)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            $unitProducts = $this->stockService->getUnitProducts($projectUnitId);
            
            $products = collect($unitProducts)->map(function($product) use ($projectUnitId) {
                $totalReturned = ProjectDispatchReturnItem::whereHas('return', function($query) use ($projectUnitId) {
                    $query->where('project_unit_id', $projectUnitId);
                })
                ->where('product_id', $product['product_id'])
                ->sum('quantity_returned');
                
                $returned = DecimalHelper::toFloat($totalReturned);
                $dispatched = $product['dispatched'] ?? 0;
                $returnable = max(0, $dispatched - $returned);
                
                return [
                    'id' => $product['product_id'],
                    'name' => $product['product_name'],
                    'unit' => $product['product_unit'] ?? 'وحدة',
                    'barcode' => $product['barcode'] ?? null,
                    'dispatched' => $dispatched,
                    'returned' => $returned,
                    'returnable' => $returnable,
                    'can_return' => $returnable > 0
                ];
            })
            ->filter(fn($product) => $product['can_return'])
            ->values();

            return response()->json($products);

        } catch (\Exception $e) {
            Log::error('Error in getReturnableProducts', [
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات: ' . $e->getMessage()], 500);
        }
    }

    /**
     * جلب معلومات صنف محدد باستخدام السيرفيس
     */
    public function getProductInfo($productId, $projectUnitId)
    {
        try {
            $projectUnit = ProjectUnit::find($projectUnitId);
            
            if (!$projectUnit || !auth()->user()->warehouses->pluck('id')->contains($projectUnit->warehouse_id)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            $product = Product::find($productId);
            if (!$product) {
                return response()->json(['error' => 'المنتج غير موجود'], 404);
            }

            $unitProducts = $this->stockService->getUnitProducts($projectUnitId);
            
            $productData = null;
            foreach ($unitProducts as $prod) {
                if ($prod['product_id'] == $productId) {
                    $productData = $prod;
                    break;
                }
            }
            
            if (!$productData) {
                $totalDispatched = $this->stockService->getTotalDispatched($productId, $projectUnitId);
                
                if ($totalDispatched <= 0) {
                    return response()->json([
                        'success' => true,
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'code' => $product->code ?? '',
                            'unit' => $product->unit ?? 'وحدة',
                            'barcode' => $this->getFirstBarcodeStatic($product),
                            'purchase_price' => $product->purchase_price ?? 0,
                            'dispatched' => 0,
                            'returned' => 0,
                            'returnable' => 0,
                            'available_in_unit' => 0
                        ]
                    ]);
                }
                
                $productData = [
                    'dispatched' => $totalDispatched,
                    'available' => 0
                ];
            }

            $totalReturned = ProjectDispatchReturnItem::whereHas('return', function($query) use ($projectUnitId) {
                $query->where('project_unit_id', $projectUnitId);
            })
            ->where('product_id', $productId)
            ->sum('quantity_returned');
            
            $returned = DecimalHelper::toFloat($totalReturned);
            $dispatched = $productData['dispatched'] ?? 0;
            $returnable = max(0, $dispatched - $returned);
            
            $barcode = $this->getFirstBarcodeStatic($product);

            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code ?? '',
                    'unit' => $product->unit ?? 'وحدة',
                    'barcode' => $barcode,
                    'purchase_price' => $product->purchase_price ?? 0,
                    'dispatched' => $dispatched,
                    'returned' => $returned,
                    'returnable' => $returnable,
                    'available_in_unit' => $productData['available'] ?? 0
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getProductInfo', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات: ' . $e->getMessage()], 500);
        }
    }

    /**
     * دالة مساعدة: جلب أول باركود
     */
    private function getFirstBarcodeStatic($product)
    {
        if (!$product || !$product->barcodes) {
            return null;
        }
        
        $barcodes = $product->barcodes;
        
        if (is_string($barcodes)) {
            try {
                $decoded = json_decode($barcodes, true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded[0];
                } else {
                    return $barcodes;
                }
            } catch (\Exception $e) {
                return $barcodes;
            }
        } elseif (is_array($barcodes) && !empty($barcodes)) {
            return $barcodes[0];
        }
        
        return null;
    }

    /**
     * حفظ المرتجع - مع دعم القفل
     */
    public function store(Request $request)
    {
        // ============================================
        // قفل على مستوى التطبيق لمنع التنفيذ المتزامن لنفس الوحدة
        // ============================================
        $lockKey = self::CACHE_LOCK_PREFIX . $request->warehouse_id . '_' . $request->project_unit_id;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            Log::warning('Concurrent return attempt detected', [
                'warehouse_id' => $request->warehouse_id,
                'project_unit_id' => $request->project_unit_id,
                'user_id' => auth()->id()
            ]);
            return back()->with('error', 'يتم معالجة مرتجع لهذه الوحدة حالياً، حاول مرة أخرى بعد لحظات.');
        }

        try {
            $request->validate([
                'warehouse_id' => 'required|exists:warehouses,id',
                'project_unit_id' => 'required|exists:project_units,id',
                'return_date' => 'required|date',
                'return_reason' => 'required|string|max:500',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity_returned' => 'required|numeric|min:0.001',
                'items.*.notes' => 'nullable|string|max:500',
            ]);

            if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
                $lock->release();
                return back()->with('error', 'ليس لديك صلاحية في هذا المخزن.');
            }

            $projectUnit = ProjectUnit::find($request->project_unit_id);
            if (!$projectUnit || $projectUnit->warehouse_id != $request->warehouse_id) {
                $lock->release();
                return back()->with('error', 'وحدة المشروع غير تابعة للمخزن المحدد.');
            }

            DB::beginTransaction();

            // قفل وحدة المشروع
            $lockedUnit = ProjectUnit::where('id', $request->project_unit_id)
                ->lockForUpdate()
                ->first();

            // قفل المخزن
            $lockedWarehouse = \App\Models\Warehouse::where('id', $request->warehouse_id)
                ->lockForUpdate()
                ->first();

            // توليد رقم المرتجع بشكل آمن
            $returnNumber = $this->generateReturnNumber($request->warehouse_id);

            // إنشاء المرتجع
            $return = ProjectDispatchReturn::create([
                'return_number' => $returnNumber,
                'warehouse_id' => $request->warehouse_id,
                'project_unit_id' => $request->project_unit_id,
                'return_date' => $request->return_date,
                'return_reason' => $request->return_reason,
                'created_by' => auth()->id(),
                'notes' => $request->notes ?? null,
            ]);

            $totalItems = 0;
            $totalQuantity = 0;
            $totalCost = 0;

            // التحقق من جميع المنتجات دفعة واحدة باستخدام السيرفيس
            $productsToCheck = [];
            foreach ($request->items as $itemData) {
                $productId = $itemData['product_id'];
                $quantityReturned = DecimalHelper::toFloat($itemData['quantity_returned']);
                $productsToCheck[$productId] = $quantityReturned;
            }

            $this->checkAllProductsReturnable($productsToCheck, $request->project_unit_id);

            // معالجة المنتجات
            foreach ($request->items as $itemData) {
                $productId = $itemData['product_id'];
                $quantityReturned = DecimalHelper::toFloat($itemData['quantity_returned']);
                
                if ($quantityReturned <= 0) continue;

                $product = Product::findOrFail($productId);

                // حساب متوسط سعر الصرف
                $unitCost = $this->calculateAveragePrice($productId, $request->project_unit_id);
                
                if ($unitCost <= 0) {
                    $unitCost = $product->purchase_price ?? 0;
                }
                
                $itemCost = DecimalHelper::calculateTotal($quantityReturned, $unitCost);
                $totalCost += $itemCost;

                // إنشاء عنصر المرتجع
                ProjectDispatchReturnItem::create([
                    'project_dispatch_return_id' => $return->id,
                    'product_id' => $productId,
                    'project_unit_id' => $request->project_unit_id,
                    'quantity_returned' => $quantityReturned,
                    'unit_cost' => $unitCost,
                    'total_cost' => $itemCost,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // تحديث المخزون العام في المخزن
                $stock = WarehouseProductStock::where('warehouse_id', $request->warehouse_id)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = WarehouseProductStock::create([
                        'warehouse_id' => $request->warehouse_id,
                        'product_id' => $productId,
                        'stock' => 0
                    ]);
                }

                $stock->stock = DecimalHelper::add($stock->stock, $quantityReturned);
                $stock->last_incoming_stock = $quantityReturned;
                $stock->last_stock_update = now();
                $stock->save();

                // تسجيل حركة المخزون
                StockMovement::create([
                    'product_id' => $productId,
                    'quantity' => $quantityReturned,
                    'movement_type' => 'Project Dispatch Return',
                    'movement_date' => $request->return_date,
                    'warehouse_id' => $request->warehouse_id,
                    'project_dispatch_return_id' => $return->id,
                    'project_unit_id' => $request->project_unit_id,
                    'created_by' => auth()->id(),
                ]);

                $totalItems++;
                $totalQuantity += $quantityReturned;
            }

            // تحديث إجماليات المرتجع
            $return->update([
                'total_items' => $totalItems,
                'total_quantity' => $totalQuantity,
                'total_cost' => $totalCost,
            ]);

            DB::commit();

            // تحرير القفل
            $lock->release();

            Log::info('Project Dispatch Return Created Successfully', [
                'return_id' => $return->id,
                'return_number' => $returnNumber,
                'warehouse_id' => $request->warehouse_id,
                'project_unit_id' => $request->project_unit_id,
                'total_items' => $totalItems,
                'total_quantity' => $totalQuantity,
                'total_cost' => $totalCost
            ]);

            return redirect()->route('project-dispatch-returns.show', $return->id)
                ->with('success', 'تم إنشاء مرتجع إذن الصرف بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('Error creating project dispatch return', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'warehouse_id' => $request->warehouse_id
            ]);
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * التحقق من جميع المنتجات دفعة واحدة باستخدام السيرفيس
     */
    private function checkAllProductsReturnable($productsToCheck, $projectUnitId)
    {
        DB::transaction(function () use ($productsToCheck, $projectUnitId) {
            foreach ($productsToCheck as $productId => $quantityToReturn) {
                // ✅ استخدام السيرفيس لحساب الكمية المصروفة
                $totalDispatched = $this->stockService->getTotalDispatched($productId, $projectUnitId);
                
                // جلب الكمية المرتجعة سابقاً
                $totalReturned = ProjectDispatchReturnItem::whereHas('return', function($query) use ($projectUnitId) {
                    $query->where('project_unit_id', $projectUnitId);
                })
                ->where('product_id', $productId)
                ->sum('quantity_returned');
                
                $returned = DecimalHelper::toFloat($totalReturned);
                $returnable = max(0, $totalDispatched - $returned);
                
                if ($quantityToReturn > $returnable + 0.001) {
                    $product = Product::find($productId);
                    throw new \Exception(
                        "الكمية المرجعة ({$quantityToReturn}) تتجاوز الكمية القابلة للإرجاع ({$returnable}) للصنف '{$product->name}'"
                    );
                }
            }
        });
    }

    /**
     * توليد رقم المرتجع بشكل آمن ضد التزامن
     */
    private function generateReturnNumber($warehouseId)
    {
        return DB::transaction(function () use ($warehouseId) {
            $yearMonth = now()->format('ym');
            $prefix = "RET-W{$warehouseId}-{$yearMonth}-";
            
            $last = ProjectDispatchReturn::where('return_number', 'like', $prefix . '%')
                ->where('warehouse_id', $warehouseId)
                ->orderByDesc('return_number')
                ->lockForUpdate()
                ->first(['return_number']);
                
            $number = $last ? ((int) substr($last->return_number, -4)) + 1 : 1;
            
            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * حساب متوسط سعر الصرف
     */
    private function calculateAveragePrice($productId, $projectUnitId)
    {
        // قفل الصفوف أثناء القراءة
        $regularData = DB::table('project_dispatch_items as pdi')
            ->join('project_dispatches as pd', 'pdi.project_dispatch_id', '=', 'pd.id')
            ->where('pd.project_unit_id', $projectUnitId)
            ->where('pdi.product_id', $productId)
            ->select(
                DB::raw('SUM(pdi.quantity_dispatched) as total_qty'),
                DB::raw('SUM(pdi.total_cost) as total_cost')
            )
            ->lockForUpdate()
            ->first();
        
        $multiData = DB::table('project_multi_dispatch_distributions as pmdd')
            ->join('project_multi_dispatch_items as pmdi', 'pmdd.project_multi_dispatch_item_id', '=', 'pmdi.id')
            ->join('project_multi_dispatches as pmd', 'pmdi.project_multi_dispatch_id', '=', 'pmd.id')
            ->where('pmdd.project_unit_id', $projectUnitId)
            ->where('pmdd.product_id', $productId)
            ->select(
                DB::raw('SUM(pmdd.quantity) as total_qty'),
                DB::raw('SUM(pmdd.quantity * pmdi.unit_cost) as total_cost')
            )
            ->lockForUpdate()
            ->first();
        
        $totalQty = ($regularData->total_qty ?? 0) + ($multiData->total_qty ?? 0);
        $totalCost = ($regularData->total_cost ?? 0) + ($multiData->total_cost ?? 0);
        
        if ($totalQty > 0) {
            return DecimalHelper::toFloat($totalCost / $totalQty);
        }
        
        return 0;
    }

    /**
     * عرض تفاصيل المرتجع
     */
    public function show($id)
    {
        $return = ProjectDispatchReturn::with([
            'warehouse',
            'creator',
            'projectUnit',
            'items.product'
        ])->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($return->warehouse_id)) {
            abort(403);
        }

        return view('project_dispatch_returns.show', compact('return'));
    }

    /**
     * طباعة المرتجع
     */
    public function print($id)
    {
        $return = ProjectDispatchReturn::with([
            'warehouse',
            'projectUnit',
            'items.product'
        ])->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($return->warehouse_id)) {
            abort(403);
        }

        return view('project_dispatch_returns.print', compact('return'));
    }
    
    /**
     * حذف المرتجع - مع دعم آمن
     */
    public function destroy($id)
    {
        $lockKey = self::CACHE_LOCK_PREFIX . 'delete_' . $id;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            return back()->with('error', 'يتم معالجة هذا المرتجع حالياً، حاول مرة أخرى بعد لحظات.');
        }

        $return = ProjectDispatchReturn::with('items')->findOrFail($id);
        
        if (!auth()->user()->warehouses->pluck('id')->contains($return->warehouse_id)) {
            $lock->release();
            abort(403);
        }
        
        DB::beginTransaction();
        try {
            // إرجاع المخزون مع قفل
            foreach ($return->items as $item) {
                $stock = WarehouseProductStock::where('warehouse_id', $return->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->stock = DecimalHelper::subtract($stock->stock, $item->quantity_returned);
                    $stock->last_stock_update = now();
                    $stock->save();
                }
                
                // حذف حركات المخزون
                StockMovement::where('project_dispatch_return_id', $return->id)
                    ->where('product_id', $item->product_id)
                    ->delete();
            }
            
            $returnNumber = $return->return_number;
            $return->delete();
            
            DB::commit();
            $lock->release();
            
            Log::info('Return deleted successfully', [
                'return_id' => $id,
                'return_number' => $returnNumber,
                'deleted_by' => auth()->id()
            ]);
            
            return redirect()->route('project-dispatch-returns.index')
                ->with('success', 'تم حذف المرتجع بنجاح!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('Error deleting return', [
                'return_id' => $id,
                'error' => $e->getMessage()
            ]);
            return back()->with('error', 'حدث خطأ أثناء حذف المرتجع: ' . $e->getMessage());
        }
    }
    /**
 * عرض صفحة المرتجع المباشر (نسخة بسيطة)
 */
public function createDirectSimple()
{
    $userWarehouses = auth()->user()->warehouses;
    $products = Product::orderBy('name')->get();
    $allUnits = ProjectUnit::select('id', 'unit_name', 'warehouse_id')
        ->with('warehouse:id,name')
        ->whereIn('warehouse_id', $userWarehouses->pluck('id'))
        ->orderBy('unit_name')
        ->get();

    return view('project_dispatch_returns.create_direct_simple', compact('userWarehouses', 'products', 'allUnits'));
}

/**
 * حفظ المرتجع المباشر (نسخة بسيطة - تدعم أصناف متعددة)
 */
public function storeDirectSimple(Request $request)
{
    try {
        // ✅ التغيير الوحيد في الـ validation: items بدلاً من product_id و quantity
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'project_unit_id' => 'required|exists:project_units,id',
            'return_date' => 'required|date',
            'return_reason' => 'required|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        // التأكد من أن المستخدم له صلاحية على المخزن
        if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
            return back()->with('error', 'ليس لديك صلاحية في هذا المخزن.');
        }

        $unitBelongsToWarehouse = ProjectUnit::where('id', $request->project_unit_id)
            ->where('warehouse_id', $request->warehouse_id)
            ->exists();
        if (!$unitBelongsToWarehouse) {
            return back()->withInput()->with('error', 'وحدة المشروع لا تتبع المخزن المختار.');
        }

        DB::beginTransaction();

        // 1️⃣ توليد رقم مرتجع
        $returnNumber = 'RET-DIRECT-' . now()->format('YmdHis');

        // 2️⃣ إنشاء المرتجع
        $return = ProjectDispatchReturn::create([
            'return_number' => $returnNumber,
            'warehouse_id' => $request->warehouse_id,
            'project_unit_id' => $request->project_unit_id,
            'return_date' => $request->return_date,
            'return_reason' => $request->return_reason . ' (مرتجع مباشر)',
            'created_by' => auth()->id(),
            'notes' => $request->notes,
            'is_direct_return' => true,
        ]);

        $totalItems = 0;
        $totalQuantity = 0;
        $totalCost = 0;

        // 3️⃣ ✅ التغيير الكبير: التكرار على الأصناف
        foreach ($request->items as $itemData) {
            $product = Product::find($itemData['product_id']);
            $quantity = DecimalHelper::toFloat($itemData['quantity']);
            $unitCost = $itemData['unit_cost'] ?? $product->purchase_price ?? 0;
            $itemTotalCost = $quantity * $unitCost;

            // 4️⃣ إضافة عنصر المرتجع
            ProjectDispatchReturnItem::create([
                'project_dispatch_return_id' => $return->id,
                'product_id' => $itemData['product_id'],
                'project_unit_id' => $request->project_unit_id,
                'quantity_returned' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $itemTotalCost,
                'notes' => $itemData['notes'] ?? null,
            ]);

            // 5️⃣ تحديث رصيد المخزن (زيادة)
            $stock = WarehouseProductStock::where('warehouse_id', $request->warehouse_id)
                ->where('product_id', $itemData['product_id'])
                ->lockForUpdate()
                ->first();

            if ($stock) {
                $stock->stock = DecimalHelper::add($stock->stock, $quantity);
                $stock->last_incoming_stock = $quantity;
                $stock->last_stock_update = now();
                $stock->save();
            } else {
                WarehouseProductStock::create([
                    'warehouse_id' => $request->warehouse_id,
                    'product_id' => $itemData['product_id'],
                    'stock' => $quantity,
                    'last_incoming_stock' => $quantity,
                    'last_stock_update' => now(),
                ]);
            }

            // 6️⃣ تسجيل حركة مخزنية
            StockMovement::create([
                'product_id' => $itemData['product_id'],
                'quantity' => $quantity,
                'movement_type' => 'Direct Return With Unit',
                'movement_date' => $request->return_date,
                'warehouse_id' => $request->warehouse_id,
                'project_dispatch_return_id' => $return->id,
                'project_unit_id' => $request->project_unit_id,
                'created_by' => auth()->id(),
                'notes' => 'مرتجع مباشر - ' . ($itemData['notes'] ?? ''),
            ]);

            $totalItems++;
            $totalQuantity += $quantity;
            $totalCost += $itemTotalCost;
        }

        // 7️⃣ تحديث إجماليات المرتجع
        $return->update([
            'total_items' => $totalItems,
            'total_quantity' => $totalQuantity,
            'total_cost' => $totalCost,
        ]);

        DB::commit();

        return redirect()->route('project-dispatch-returns.show', $return->id)
            ->with('success', "✅ تم إرجاع {$totalItems} صنف بنجاح!");

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'حدث خطأ: ' . $e->getMessage())->withInput();
    }
}
}