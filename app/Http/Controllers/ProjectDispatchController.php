<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProjectDispatch;
use App\Models\ProjectDispatchItem;
use App\Models\ProjectDispatchReturnItem;
use App\Models\ProjectUnit;
use App\Models\WarehouseProductStock;
use App\Models\StockMovement;
use App\Models\ProjectDispatchDistribution;
use App\Helpers\DecimalHelper;
use App\Services\StockCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ProjectDispatchController extends Controller
{
    // ============================================
    // ثوابت للتحكم في أقفال التطبيق
    // ============================================
    const LOCK_TIMEOUT_SECONDS = 60;
    const CACHE_LOCK_PREFIX = 'dispatch_lock_';
    
    protected $stockService;
    
    public function __construct(StockCalculationService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    public function index(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses->pluck('id');
        
        // القيم الافتراضية للتواريخ
        $fromDate = $request->get('from_date', date('Y-m-01'));
        $toDate = $request->get('to_date', date('Y-m-d'));

        $regularDispatches = collect();
        $multiDispatches = collect();

        // تحديد أي الأنواع نجلب
        $getRegular = in_array($request->dispatch_type, [null, 'regular']);
        $getMulti = in_array($request->dispatch_type, [null, 'multi']);

        // جلب الإذونات العادية إذا مطلوب
        if ($getRegular) {
            $regularQuery = ProjectDispatch::with(['warehouse', 'creator', 'items'])
                ->whereIn('warehouse_id', $userWarehouses)
                ->whereBetween('dispatch_date', [$fromDate, $toDate]);

            if ($request->warehouse_id) {
                $regularQuery->where('warehouse_id', $request->warehouse_id);
            }

            $regularDispatches = $regularQuery->get()
                ->each(function($dispatch) {
                    $dispatch->dispatch_type = 'regular';
                });
        }

        // جلب الإذونات المجمعة إذا مطلوب
        if ($getMulti) {
            $multiQuery = \App\Models\ProjectMultiDispatch::with(['warehouse', 'creator', 'items'])
                ->whereIn('warehouse_id', $userWarehouses)
                ->whereBetween('dispatch_date', [$fromDate, $toDate]);

            if ($request->warehouse_id) {
                $multiQuery->where('warehouse_id', $request->warehouse_id);
            }

            $multiDispatches = $multiQuery->get()
                ->each(function($dispatch) {
                    $dispatch->dispatch_type = 'multi';
                });
        }

        // دمج وترتيب
        $dispatches = $regularDispatches->merge($multiDispatches)
            ->sortByDesc('dispatch_date')
            ->values();

        return view('project_dispatches.index', compact('dispatches'));
    }

    /**
     * عرض صفحة إنشاء إذن صرف جديد
     */
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('project-dispatches.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        // جلب جميع المنتجات مع البيانات المطلوبة
        $products = Product::select('id', 'name', 'unit', 'purchase_price', 'barcodes')
        ->active()
            ->get()
            ->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code,
                    'unit' => $product->unit,
                    'purchase_price' => $product->purchase_price,
                    'barcodes' => $product->barcodes
                ];
            });

        return view('project_dispatches.create', compact('userWarehouses', 'products'));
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
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات: ' . $e->getMessage()], 500);
        }
    }

    /**
     * جلب الكمية المتاحة لصنف في وحدة مشروع محددة (مع التحويلات)
     */
    public function getProductAvailability($productId, $projectUnitId)
    {
        try {
            // التحقق من صلاحية المستخدم
            $projectUnit = ProjectUnit::find($projectUnitId);
            if (!$projectUnit) {
                return response()->json(['error' => 'وحدة المشروع غير موجودة'], 404);
            }

            $warehouseId = $projectUnit->warehouse_id;
            if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            // استخدام السيرفيس كما كان في الكود القديم
            $available = $this->stockService->calculateAvailableForUnit($productId, $projectUnitId, true);
            
            // جلب بيانات المنتج
            $product = Product::find($productId);
            $firstBarcode = $this->getFirstBarcode($product);
            
            // جلب التوزيعات
            $distributions = $this->stockService->getProductDistributions($productId);

            return response()->json([
                'available'      => $available,
                'product_name'   => $product->name ?? '',
                'product_code'   => $product->code ?? '',
                'barcode'        => $firstBarcode,
                'unit_name'      => $product->unit ?? 'وحدة',
                'distributions'  => $distributions
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getProductAvailability', [
                'product_id'      => $productId,
                'project_unit_id' => $projectUnitId,
                'error'           => $e->getMessage(),
                'trace'           => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'حدث خطأ في جلب البيانات'], 500);
        }
    }

    /**
     * جلب أول باركود للمنتج
     */
    private function getFirstBarcode($product)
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
     * حفظ إذن الصرف الجديد - مع دعم القفل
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
            Log::warning('Concurrent dispatch attempt detected', [
                'warehouse_id' => $request->warehouse_id,
                'project_unit_id' => $request->project_unit_id
            ]);
            return back()->with('error', 'يتم معالجة صرف لهذه الوحدة حالياً، حاول مرة أخرى بعد لحظات.');
        }

        try {
            $request->validate([
                'warehouse_id' => 'required|exists:warehouses,id',
                'project_unit_id' => 'required|exists:project_units,id',
                'dispatch_date' => 'required|date',
                'contractor_name' => 'nullable|string|max:500',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|numeric|min:0.001',
                'items.*.notes' => 'nullable|string|max:500',
            ]);

            // التحقق من صلاحية المخزن
            if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
                $lock->release();
                return back()->with('error', 'ليس لديك صلاحية في هذا المخزن.');
            }

            // التحقق من أن وحدة المشروع تابعة للمخزن
            $projectUnit = ProjectUnit::find($request->project_unit_id);
            if (!$projectUnit || $projectUnit->warehouse_id != $request->warehouse_id) {
                $lock->release();
                return back()->with('error', 'وحدة المشروع غير تابعة للمخزن المحدد.');
            }

            DB::beginTransaction();

            // قفل وحدة المشروع لمنع التعديل المتزامن
            $lockedUnit = ProjectUnit::where('id', $request->project_unit_id)
                ->lockForUpdate()
                ->first();

            // إنشاء إذن الصرف
            $dispatch = ProjectDispatch::create([
                'dispatch_number' => $this->generateDispatchNumber($request->warehouse_id),
                'warehouse_id' => $request->warehouse_id,
                'project_unit_id' => $request->project_unit_id,
                'dispatch_date' => $request->dispatch_date,
                'contractor_name' => $request->contractor_name,
                'created_by' => auth()->id(),
                'notes' => $request->notes ?? null,
                'status' => 'completed',
            ]);

            foreach ($request->items as $itemData) {
                $productId = $itemData['product_id'];
                $quantity = DecimalHelper::toFloat($itemData['quantity']);
                $product = Product::findOrFail($productId);

                // استخدام السيرفيس للتحقق كما في الكود القديم
                $available = $this->stockService->calculateAvailableForUnit($productId, $request->project_unit_id, true);
                
                if ($quantity > $available + 0.001) {
                    throw new \Exception(
                        "الكمية المطلوبة ({$quantity}) تتجاوز الرصيد المتاح ({$available}) للصنف '{$product->name}' في الوحدة '{$projectUnit->unit_name}'."
                    );
                }

                // حساب التكلفة
                $unitCost = $product->purchase_price ?? 0;
                $itemCost = DecimalHelper::calculateTotal($quantity, $unitCost);

                // إنشاء عنصر الإذن
                $dispatchItem = ProjectDispatchItem::create([
                    'project_dispatch_id' => $dispatch->id,
                    'product_id' => $productId,
                    'quantity_dispatched' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $itemCost,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // إنشاء توزيع للوحدة المحددة
                ProjectDispatchDistribution::create([
                    'project_dispatch_item_id' => $dispatchItem->id,
                    'product_id' => $productId,
                    'project_unit_id' => $request->project_unit_id,
                    'quantity' => $quantity,
                    'movement_type' => 'out',
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // تحديث المخزون العام في المخزن
                // قفل صف المخزون للتحديث الآمن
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

                $stock->stock = DecimalHelper::subtract($stock->stock, $quantity);
                $stock->last_outgoing_stock = $quantity;
                $stock->last_stock_update = now();
                $stock->save();

                // تسجيل حركة المخزون
                StockMovement::create([
                    'product_id' => $productId,
                    'quantity' => -$quantity,
                    'movement_type' => 'Project Dispatch',
                    'movement_date' => $request->dispatch_date,
                    'warehouse_id' => $request->warehouse_id,
                    'project_dispatch_id' => $dispatch->id,
                    'project_unit_id' => $request->project_unit_id,
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            $this->stockService->refreshUnitBalances(collect($request->items)->map(
                fn ($item) => [(int) $item['product_id'], (int) $request->project_unit_id]
            )->all());

            // تحرير القفل
            $lock->release();

            return redirect()->route('project-dispatches.show', $dispatch->id)
                ->with('success', 'تم إنشاء إذن الصرف بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('Error creating project dispatch', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * توليد رقم إذن الصرف
     */
    private function generateDispatchNumber($warehouseId)
    {
        return DB::transaction(function () use ($warehouseId) {
            $yearMonth = now()->format('ym');
            $prefix = "PD-W{$warehouseId}-{$yearMonth}-";

            // البحث في كلا الجدولين
            $lastRegular = ProjectDispatch::where('dispatch_number', 'like', $prefix . '%')
                ->orderByDesc('dispatch_number')
                ->lockForUpdate()
                ->first(['dispatch_number']);
            
            $lastMulti = \App\Models\ProjectMultiDispatch::where('dispatch_number', 'like', $prefix . '%')
                ->orderByDesc('dispatch_number')
                ->lockForUpdate()
                ->first(['dispatch_number']);

            // أخذ الرقم الأعلى
            $lastNumbers = [];
            if ($lastRegular) $lastNumbers[] = $lastRegular->dispatch_number;
            if ($lastMulti) $lastNumbers[] = $lastMulti->dispatch_number;
            
            $last = !empty($lastNumbers) ? max($lastNumbers) : null;
            
            $number = $last ? ((int) substr($last, -4)) + 1 : 1;
            
            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }

    public function show($id)
    {
        $dispatch = ProjectDispatch::with([
            'warehouse',
            'creator',
            'items.product',
            'items.distributions.projectUnit'
        ])->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($dispatch->warehouse_id)) {
            abort(403);
        }

        $canDelete = auth()->user()->can('project_dispatches.update') && !$this->hasRelatedReturns($dispatch);

        return view('project_dispatches.show', compact('dispatch', 'canDelete'));
    }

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

        $dispatch = ProjectDispatch::with('items')->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($dispatch->warehouse_id)) {
            $lock->release();
            abort(403);
        }

        if ($this->hasRelatedReturns($dispatch)) {
            $lock->release();
            return back()->with('error', 'لا يمكن حذف إذن الصرف لوجود مرتجع على أصنافه في نفس الوحدة.');
        }

        DB::beginTransaction();
        try {
            foreach ($dispatch->items as $item) {
                $stock = WarehouseProductStock::where('warehouse_id', $dispatch->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $stock->stock = DecimalHelper::add($stock->stock, $item->quantity_dispatched);
                    $stock->last_stock_update = now();
                    $stock->save();
                }
            }

            StockMovement::where('project_dispatch_id', $dispatch->id)->delete();

            $dispatchNumber = $dispatch->dispatch_number;
            $dispatch->delete();

            DB::commit();
            $lock->release();

            Log::info('Project Dispatch Deleted', [
                'dispatch_id' => $id,
                'dispatch_number' => $dispatchNumber,
                'deleted_by' => auth()->id(),
            ]);

            return redirect()->route('project-dispatches.index')
                ->with('success', 'تم حذف إذن الصرف بنجاح.');
        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();

            Log::error('Error deleting project dispatch', [
                'dispatch_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'حدث خطأ أثناء حذف إذن الصرف: ' . $e->getMessage());
        }
    }

    private function hasRelatedReturns(ProjectDispatch $dispatch): bool
    {
        $productIds = $dispatch->items->pluck('product_id');
        if ($productIds->isEmpty() || !$dispatch->project_unit_id) {
            return false;
        }

        return ProjectDispatchReturnItem::where('project_unit_id', $dispatch->project_unit_id)
            ->whereIn('product_id', $productIds)
            ->exists();
    }
    
    /**
     * دالة النظام القديم (حتى لا تحصل على خطأ)
     */
    public function getAvailableUnits($productId, $warehouseId)
    {
        return response()->json([]);
    }
}