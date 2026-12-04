<?php

namespace App\Http\Controllers;

use App\Models\ProjectMultiDispatch;
use App\Models\ProjectMultiDispatchItem;
use App\Models\ProjectMultiDispatchDistribution;
use App\Models\ProjectDispatchReturnItem;
use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\WarehouseProductStock;
use App\Models\StockMovement;
use App\Helpers\DecimalHelper;
use App\Services\StockCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ProjectMultiDispatchController extends Controller
{
    // ============================================
    // ثوابت للتحكم في أقفال التطبيق
    // ============================================
    const LOCK_TIMEOUT_SECONDS = 120; // أطول لأن العملية معقدة
    const CACHE_LOCK_PREFIX = 'multi_dispatch_lock_';
    
    protected $stockService;
    
    public function __construct(StockCalculationService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    /**
     * عرض قائمة الإذونات المجمعة
     */
    public function index()
    {
        $user = auth()->user();
        $dispatches = ProjectMultiDispatch::with(['warehouse', 'creator'])
            ->whereIn('warehouse_id', $user->warehouses->pluck('id'))
            ->orderBy('created_at', 'desc')
            ->paginate(20);
            
        return view('project_dispatches.multi.index', compact('dispatches'));
    }

    /**
     * عرض صفحة إنشاء إذن صرف مجمع جديد
     */
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('project-dispatches.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $products = Product::select('id', 'name', 'unit', 'purchase_price', 'barcodes')->active()->get();

        return view('project_dispatches.multi.create', compact('userWarehouses', 'products'));
    }

    /**
     * حفظ إذن الصرف المجمع الجديد - مع دعم القفل
     */
    public function store(Request $request)
    {
        // ============================================
        // قفل على مستوى التطبيق لمنع التنفيذ المتزامن لنفس المخزن
        // ============================================
        $lockKey = self::CACHE_LOCK_PREFIX . $request->warehouse_id;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            Log::warning('Concurrent multi dispatch attempt detected', [
                'warehouse_id' => $request->warehouse_id,
                'user_id' => auth()->id()
            ]);
            return back()->with('error', 'يتم معالجة صرف مجمع لهذا المخزن حالياً، حاول مرة أخرى بعد لحظات.');
        }

        try {
            $request->validate([
                'warehouse_id' => 'required|exists:warehouses,id',
                'dispatch_date' => 'required|date',
                'contractor_name' => 'nullable|string|max:500',
                'notes' => 'nullable|string|max:2000',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.notes' => 'nullable|string|max:500',
                'items.*.distributions' => 'required|array|min:1',
                'items.*.distributions.*.project_unit_id' => 'required|exists:project_units,id',
                'items.*.distributions.*.quantity' => 'required|numeric|min:0.001',
                'items.*.distributions.*.notes' => 'nullable|string|max:500',
            ]);

            // التحقق من صلاحية المخزن
            if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
                $lock->release();
                return back()->with('error', 'ليس لديك صلاحية في هذا المخزن.');
            }

            DB::beginTransaction();

            // قفل المخزن لمنع التعديل المتزامن
            $lockedWarehouse = \App\Models\Warehouse::where('id', $request->warehouse_id)
                ->lockForUpdate()
                ->first();

            // توليد رقم الإذن بشكل آمن
            $dispatchNumber = $this->generateDispatchNumber($request->warehouse_id);

            // إنشاء إذن الصرف المجمع
            $dispatch = ProjectMultiDispatch::create([
                'dispatch_number' => $dispatchNumber,
                'warehouse_id' => $request->warehouse_id,
                'dispatch_date' => $request->dispatch_date,
                'contractor_name' => $request->contractor_name,
                'created_by' => auth()->id(),
                'notes' => $request->notes ?? null,
                'status' => 'completed',
            ]);

            $totalItems = 0;
            $totalCost = 0;
            $totalQuantityAll = 0;

            // تجميع جميع المنتجات للتحقق من الرصيد أولاً
            $productsToCheck = [];
            foreach ($request->items as $itemData) {
                $productId = $itemData['product_id'];
                $totalQuantity = 0;
                foreach ($itemData['distributions'] as $distribution) {
                    $totalQuantity += DecimalHelper::toFloat($distribution['quantity']);
                }
                $productsToCheck[$productId] = $totalQuantity;
            }

            // التحقق من جميع المنتجات دفعة واحدة باستخدام السيرفيس
            $this->checkAllProductsAvailability($productsToCheck, $request->warehouse_id, $request->items);

            // الآن نبدأ في المعالجة الفعلية
            foreach ($request->items as $itemIndex => $itemData) {
                $productId = $itemData['product_id'];
                $product = Product::findOrFail($productId);
                
                $distributions = $itemData['distributions'];
                $totalQuantity = 0;
                
                foreach ($distributions as $distribution) {
                    $totalQuantity += DecimalHelper::toFloat($distribution['quantity']);
                }
                
                $totalQuantityAll += $totalQuantity;
                
                if ($totalQuantity <= 0) {
                    throw new \Exception("الكمية الإجمالية للصنف '{$product->name}' يجب أن تكون أكبر من صفر.");
                }

                // حساب التكلفة
                $unitCost = $product->purchase_price ?? 0;
                $itemCost = DecimalHelper::calculateTotal($totalQuantity, $unitCost);
                $totalCost += $itemCost;

                // إنشاء عنصر الإذن
                $dispatchItem = ProjectMultiDispatchItem::create([
                    'project_multi_dispatch_id' => $dispatch->id,
                    'product_id' => $productId,
                    'quantity_total' => $totalQuantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $itemCost,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // معالجة كل توزيع
                foreach ($distributions as $distribution) {
                    $unitId = $distribution['project_unit_id'];
                    $quantity = DecimalHelper::toFloat($distribution['quantity']);
                    $notes = $distribution['notes'] ?? null;
                    
                    // التحقق من صحة الوحدة
                    $projectUnit = ProjectUnit::where('id', $unitId)
                        ->where('warehouse_id', $request->warehouse_id)
                        ->lockForUpdate()
                        ->first();
                    
                    if (!$projectUnit) {
                        throw new \Exception("وحدة المشروع غير موجودة أو غير تابعة للمخزن.");
                    }
                    
                    // إنشاء توزيع منفصل
                    ProjectMultiDispatchDistribution::create([
                        'project_multi_dispatch_item_id' => $dispatchItem->id,
                        'product_id' => $productId,
                        'project_unit_id' => $unitId,
                        'quantity' => $quantity,
                        'notes' => $notes,
                    ]);
                    
                    // تسجيل حركة المخزون
                    StockMovement::create([
                        'product_id' => $productId,
                        'quantity' => -$quantity,
                        'movement_type' => 'Project Multi Dispatch',
                        'movement_date' => $request->dispatch_date,
                        'warehouse_id' => $request->warehouse_id,
                        'project_multi_dispatch_id' => $dispatch->id,
                        'project_unit_id' => $unitId,
                        'created_by' => auth()->id(),
                    ]);
                }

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

                $stock->stock = DecimalHelper::subtract($stock->stock, $totalQuantity);
                $stock->last_outgoing_stock = $totalQuantity;
                $stock->last_stock_update = now();
                $stock->save();

                $totalItems++;
            }

            DB::commit();

            // تحرير القفل
            $lock->release();

            Log::info('Project Multi Dispatch Created Successfully', [
                'dispatch_id' => $dispatch->id,
                'dispatch_number' => $dispatchNumber,
                'warehouse_id' => $request->warehouse_id,
                'total_items' => $totalItems,
                'total_cost' => $totalCost,
                'total_quantity' => $totalQuantityAll,
                'created_by' => auth()->id(),
            ]);

            return redirect()->route('project-multi-dispatches.show', $dispatch->id)
                ->with('success', 'تم إنشاء إذن الصرف المجمع بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('Error creating project multi dispatch', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'warehouse_id' => $request->warehouse_id,
            ]);
            
            return back()
                ->with('error', 'حدث خطأ أثناء حفظ إذن الصرف: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * التحقق من جميع المنتجات دفعة واحدة باستخدام السيرفيس
     */
    private function checkAllProductsAvailability($productsToCheck, $warehouseId, $items)
    {
        DB::transaction(function () use ($productsToCheck, $warehouseId, $items) {
            
            // ✅ تجميع الكميات لكل (منتج + وحدة)
            $groupedQuantities = [];
            
            foreach ($items as $itemData) {
                $productId = $itemData['product_id'];
                
                foreach ($itemData['distributions'] as $distribution) {
                    $unitId = $distribution['project_unit_id'];
                    $quantity = DecimalHelper::toFloat($distribution['quantity']);
                    
                    $key = $productId . '|' . $unitId;
                    $groupedQuantities[$key] = ($groupedQuantities[$key] ?? 0) + $quantity;
                }
            }
            
            // ✅ التحقق من المجموع لكل (منتج + وحدة)
            foreach ($groupedQuantities as $key => $totalQuantity) {
                list($productId, $unitId) = explode('|', $key);
                
                // التحقق من المخزون العام
                $stock = WarehouseProductStock::where('product_id', $productId)
                    ->where('warehouse_id', $warehouseId)
                    ->lockForUpdate()
                    ->first();
                
                if (!$stock) {
                    throw new \Exception("المنتج غير موجود في المخزن.");
                }
                
                // التحقق من الرصيد في الوحدة (بالمجموع الكلي)
                $available = $this->stockService->calculateAvailableForUnit($productId, $unitId, true);
                
                if ($totalQuantity > $available + 0.001) {
                    $product = Product::find($productId);
                    $unit = ProjectUnit::find($unitId);
                    throw new \Exception(
                        "إجمالي الكمية المطلوبة ({$totalQuantity}) للصنف '{$product->name}' " .
                        "في الوحدة '{$unit->unit_name}' تتجاوز الرصيد المتاح ({$available})."
                    );
                }
            }
        });
    }

    /**
     * توليد رقم إذن الصرف بشكل آمن ضد التزامن
     */
    private function generateDispatchNumber($warehouseId)
    {
        return DB::transaction(function () use ($warehouseId) {
            $yearMonth = now()->format('ym');
            $prefix = "PD-W{$warehouseId}-{$yearMonth}-";

            // قفل كلا الجدولين
            $lastRegular = \App\Models\ProjectDispatch::where('dispatch_number', 'like', $prefix . '%')
                ->orderByDesc('dispatch_number')
                ->lockForUpdate()
                ->first(['dispatch_number']);
            
            $lastMulti = ProjectMultiDispatch::where('dispatch_number', 'like', $prefix . '%')
                ->orderByDesc('dispatch_number')
                ->lockForUpdate()
                ->first(['dispatch_number']);

            $lastNumbers = [];
            if ($lastRegular) $lastNumbers[] = (int) substr($lastRegular->dispatch_number, -4);
            if ($lastMulti) $lastNumbers[] = (int) substr($lastMulti->dispatch_number, -4);
            
            $number = !empty($lastNumbers) ? max($lastNumbers) + 1 : 1;
            
            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * عرض إذن الصرف المجمع
     */
    public function show($id)
    {
        $dispatch = ProjectMultiDispatch::with([
            'warehouse',
            'creator',
            'items.product',
            'items.distributions.projectUnit'
        ])->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($dispatch->warehouse_id)) {
            abort(403);
        }

        $canDelete = auth()->user()->can('project_dispatches.update') && !$this->hasRelatedReturns($dispatch);

        return view('project_dispatches.multi.show', compact('dispatch', 'canDelete'));
    }

    /**
     * طباعة إذن الصرف المجمع
     */
    public function print($id)
    {
        $dispatch = ProjectMultiDispatch::with([
            'warehouse',
            'creator',
            'items.product',
            'items.distributions.projectUnit'
        ])->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($dispatch->warehouse_id)) {
            abort(403);
        }

        return view('project_dispatches.multi.print', compact('dispatch'));
    }

    /**
     * حذف إذن الصرف المجمع - مع دعم آمن
     */
    public function destroy($id)
    {
        if (!auth()->user()->can('project_dispatches.update')) {
            abort(403, 'غير مصرح لك بحذف إذن الصرف.');
        }

        $lockKey = self::CACHE_LOCK_PREFIX . 'delete_' . $id;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            return back()->with('error', 'يتم معالجة هذا الإذن حالياً، حاول مرة أخرى بعد لحظات.');
        }

        $dispatch = ProjectMultiDispatch::with('items.distributions')->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($dispatch->warehouse_id)) {
            $lock->release();
            abort(403);
        }

        if ($this->hasRelatedReturns($dispatch)) {
            $lock->release();
            return back()->with('error', 'لا يمكن حذف إذن الصرف لوجود مرتجع على أصنافه في نفس الوحدات.');
        }

        DB::beginTransaction();
        try {
            // إرجاع الكميات إلى المخزون العام مع قفل
            foreach ($dispatch->items as $item) {
                $stock = WarehouseProductStock::where('warehouse_id', $dispatch->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->stock = DecimalHelper::add($stock->stock, $item->quantity_total);
                    $stock->last_stock_update = now();
                    $stock->save();
                }
                
                // حذف حركات المخزون المرتبطة
                StockMovement::where('project_multi_dispatch_id', $dispatch->id)
                    ->where('product_id', $item->product_id)
                    ->delete();
            }
            
            $dispatchNumber = $dispatch->dispatch_number;
            $dispatch->delete();
            
            DB::commit();
            $lock->release();
            
            Log::info('Project Multi Dispatch Deleted', [
                'dispatch_id' => $id,
                'dispatch_number' => $dispatchNumber,
                'deleted_by' => auth()->id(),
            ]);

            return redirect()->route('project-dispatches.index')
                ->with('success', 'تم حذف إذن الصرف المجمع بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('Error deleting project multi dispatch', [
                'message' => $e->getMessage(),
                'dispatch_id' => $id,
                'user_id' => auth()->id(),
            ]);
            
            return back()->with('error', 'حدث خطأ أثناء حذف إذن الصرف: ' . $e->getMessage());
        }
    }

    private function hasRelatedReturns(ProjectMultiDispatch $dispatch): bool
    {
        foreach ($dispatch->items as $item) {
            $unitIds = $item->distributions->pluck('project_unit_id')->filter();
            if ($unitIds->isEmpty()) {
                continue;
            }

            $exists = ProjectDispatchReturnItem::where('product_id', $item->product_id)
                ->whereIn('project_unit_id', $unitIds)
                ->exists();

            if ($exists) {
                return true;
            }
        }

        return false;
    }

    /**
     * جلب وحدات المشروع للمخزن المحدد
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
            Log::error('Error in getWarehouseUnits', [
                'error' => $e->getMessage(),
                'warehouse_id' => $warehouseId,
                'user_id' => auth()->id()
            ]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات'], 500);
        }
    }

    /**
     * جلب الكمية المتاحة لصنف في وحدة مشروع محددة
     */
    public function getProductAvailability($productId, $projectUnitId)
    {
        try {
            $product = Product::find($productId);
            if (!$product) {
                return response()->json(['error' => 'المنتج غير موجود'], 404);
            }

            if ($projectUnitId > 0) {
                $projectUnit = ProjectUnit::find($projectUnitId);
                if (!$projectUnit) {
                    return response()->json(['error' => 'وحدة المشروع غير موجودة'], 404);
                }

                $userWarehouses = auth()->user()->warehouses->pluck('id')->toArray();
                if (!in_array($projectUnit->warehouse_id, $userWarehouses)) {
                    return response()->json(['error' => 'غير مصرح'], 403);
                }

                // ✅ استخدام السيرفيس
                $available = $this->stockService->calculateAvailableForUnit($productId, $projectUnitId, true);

                return response()->json([
                    'available' => $available,
                    'product_name' => $product->name ?? '',
                    'product_unit' => $product->unit ?? 'وحدة',
                    'unit_name' => $projectUnit->unit_name ?? 'غير محدد',
                ]);
            }
            
            $distributions = $this->stockService->getProductDistributions($productId);
            
            $userWarehouses = auth()->user()->warehouses->pluck('id')->toArray();
            $filteredDistributions = collect($distributions)->filter(function($dist) use ($userWarehouses) {
                $unit = ProjectUnit::find($dist['unit_id']);
                return $unit && in_array($unit->warehouse_id, $userWarehouses);
            })->values()->toArray();

            return response()->json([
                'available' => 0,
                'product_name' => $product->name ?? '',
                'product_unit' => $product->unit ?? 'وحدة',
                'distributions' => $filteredDistributions
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in getProductAvailability', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات'], 500);
        }
    }

    /**
     * دالة النظام القديم (للتوافق)
     */
    public function getAvailableUnits($productId, $warehouseId)
    {
        return response()->json([]);
    }
}