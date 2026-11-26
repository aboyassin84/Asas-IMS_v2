<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Models\Category;
use App\Models\Warehouse;
use App\Models\WarehouseProductStock;
use App\Models\ProjectUnit;
use App\Models\ProjectDispatchDistribution;
use App\Models\ProjectMultiDispatchDistribution;
use App\Models\ProjectDispatchReturnItem;
use App\Models\GoodsReceiptAllocation;
use App\Models\GoodsReceiptItem;
use App\Models\GoodsReceipt;
use App\Models\PurchaseRequestItemAllocation;
use App\Models\ProjectUnitTransfer;
use App\Models\ProjectUnitTransferItem;
use App\Helpers\DecimalHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class StockMovementController extends Controller
{
    /**
     * عرض الحركات المخزنية للمخازن المعينة للمستخدم
     */
    public function index(Request $request)
    {
        ini_set('memory_limit', '256M');
        $userWarehouses = auth()->user()->warehouses;
        $products = Product::all();

        $hasFilters = $request->filled('warehouse_id') ||
            $request->filled('product_id') ||
            $request->filled('from_date') ||
            $request->filled('to_date');

        $defaultFromDate = now()->subDays(30)->toDateString();
        $defaultToDate = now()->toDateString();

        if (!$hasFilters) {
            $request->merge([
                'from_date' => $defaultFromDate,
                'to_date' => $defaultToDate
            ]);
            session()->flash('info', 'تم عرض الحركات خلال آخر 30 يومًا. يمكنك توسيع النطاق باستخدام الفلاتر.');
        }

        if (!$request->filled('to_date')) {
            $request->merge(['to_date' => $defaultToDate]);
        }

        $fromDate = $request->from_date;
        $toDate = $request->to_date;

        if ($request->filled('warehouse_id')) {
            if (!$userWarehouses->pluck('id')->contains($request->warehouse_id)) {
                return redirect()->route('stock_movements.index')
                    ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
            }
        }

        $initialBalances = [];

        $initialQuery = StockMovement::whereNull('deleted_at')
            ->whereIn('warehouse_id', $userWarehouses->pluck('id'));

        if ($request->filled('warehouse_id')) {
            $initialQuery->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('product_id')) {
            $initialQuery->where('product_id', $request->product_id);
        }

        $initialData = $initialQuery
            ->whereDate('movement_date', '<', $fromDate)
            ->select('warehouse_id', 'product_id', DB::raw('SUM(quantity) as total'))
            ->groupBy('warehouse_id', 'product_id')
            ->get();

        foreach ($initialData as $row) {
            $initialBalances[$row->warehouse_id][$row->product_id] = $row->total;
        }

        $movementsQuery = StockMovement::with([
            'product',
            'warehouse',
            'user',
            'goodsReceipt.supplier',
            'purchaseOrder',
            'projectDispatch',
            'projectDispatchReturn',
            'projectUnit',
            'transfer',
            'custody',
        ])
            ->whereIn('warehouse_id', $userWarehouses->pluck('id'))
            ->withTrashed()
            ->whereDate('movement_date', '>=', $fromDate)
            ->whereDate('movement_date', '<=', $toDate);

        if ($request->filled('warehouse_id')) {
            $movementsQuery->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('product_id')) {
            $movementsQuery->where('product_id', $request->product_id);
        }

        $movementsForBalance = $movementsQuery
            ->orderBy('movement_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $balances = $initialBalances;

        foreach ($movementsForBalance as $movement) {
            $warehouseId = $movement->warehouse_id;
            $productId = $movement->product_id;

            if (!isset($balances[$warehouseId])) {
                $balances[$warehouseId] = [];
            }
            if (!isset($balances[$warehouseId][$productId])) {
                $balances[$warehouseId][$productId] = 0;
            }

            $movement->balance_before = $balances[$warehouseId][$productId];

            if (is_null($movement->deleted_at)) {
                $movement->balance_after = $balances[$warehouseId][$productId] + $movement->quantity;
                $balances[$warehouseId][$productId] = $movement->balance_after;
            } else {
                $movement->balance_after = $balances[$warehouseId][$productId];
            }
        }

        $movements = $movementsForBalance->sortByDesc(function ($movement) {
            return $movement->movement_date . ' ' . $movement->created_at . ' ' . $movement->id;
        })->values();

        return view('stock_movements.index', compact('movements', 'products', 'userWarehouses'));
    }

    /**
     * عرض صفحة إضافة حركة مخزنية (تصحيح جرد)
     */
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $products = Product::where('type', 'is_normal')->get();
        $availableUnits = collect();

        return view('stock_movements.create', [
            'products' => $products,
            'categories' => Category::all(),
            'userWarehouses' => $userWarehouses,
            'availableUnits' => $availableUnits,
        ]);
    }

    /**
     * عرض صفحة إضافة رصيد أول المدة
     */
    public function initialBalance(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $warehouseId = $request->warehouse_id;

        if ($warehouseId && !$userWarehouses->pluck('id')->contains($warehouseId)) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        $products = Product::where('type', 'is_normal')
            ->when($warehouseId, function ($query) use ($warehouseId) {
                $query->whereDoesntHave('warehouseStocks', function ($q) use ($warehouseId) {
                    $q->where('warehouse_id', $warehouseId)
                        ->where('stock', '>', 0);
                });
            })
            ->get();

        return view('stock_movements.initial_balance', [
            'products' => $products,
            'categories' => Category::all(),
            'userWarehouses' => $userWarehouses,
            'selectedWarehouse' => $warehouseId,
        ]);
    }

  /**
 * جلب المنتجات بناءً على المخزن والفئة - مع فلترة المنتجات الجديدة فقط
 */
/**
 * جلب المنتجات بناءً على المخزن والفئة - مع فلترة المنتجات الجديدة فقط
 */
/**
 * جلب المنتجات بناءً على المخزن والفئة - مع فلترة المنتجات الجديدة فقط
 */
public function getProducts($warehouseId, $categoryId = null)
{
    try {
        $userWarehouses = auth()->user()->warehouses;

        if (!$userWarehouses->pluck('id')->contains($warehouseId)) {
            return response()->json(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.'], 403);
        }

        $unitId = request('unit_id');
        $newOnly = request('new_only', false);

        $query = Product::where('type', 'is_normal')
            ->when($categoryId && $categoryId !== 'all', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            })
            ->when($warehouseId && $newOnly, function ($q) use ($warehouseId) {
                // ✅ المنتجات التي ليس لها أي حركة في هذا المخزن المحدد
                $productIdsWithMovementsInWarehouse = DB::table('stock_movements')
                    ->where('warehouse_id', $warehouseId)
                    ->whereNull('deleted_at')
                    ->distinct()
                    ->pluck('product_id')
                    ->toArray();

                if (!empty($productIdsWithMovementsInWarehouse)) {
                    $q->whereNotIn('id', $productIdsWithMovementsInWarehouse);
                }
            })
            ->orderBy('name');

        $products = $query->get();

        Log::info('تم جلب المنتجات الجديدة للمخزن', [
            'warehouse_id' => $warehouseId,
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'new_only' => $newOnly,
            'count' => $products->count()
        ]);

        return response()->json($products);

    } catch (\Exception $e) {
        Log::error('خطأ في getProducts', [
            'warehouse_id' => $warehouseId,
            'category_id' => $categoryId,
            'error' => $e->getMessage()
        ]);
        return response()->json(['error' => 'حدث خطأ في جلب المنتجات'], 500);
    }
}

    /**
     * جلب وحدات مخزن معين (لـ AJAX)
     */
    public function getWarehouseUnits($warehouseId)
    {
        try {
            if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            $units = ProjectUnit::where('warehouse_id', $warehouseId)
                ->select('id', 'unit_name')
                ->orderBy('unit_name')
                ->get();

            return response()->json($units);
        } catch (\Exception $e) {
            Log::error('Error in getWarehouseUnits', [
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => 'حدث خطأ'], 500);
        }
    }

    /**
     * تخزين حركة مخزنية (رصيد أول المدة) مع دعم الوحدات
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id',
            'quantities' => 'required|array',
            'quantities.*' => 'required|numeric|min:0',
            'movement_type' => 'required|string|in:initial,adjustment',
            'movement_date' => 'required|date',
            'warehouse_id' => 'required|exists:warehouses,id',
            'project_unit_id' => 'required|exists:project_units,id',
        ]);

        // التحقق من صلاحية المخزن
        if (!auth()->user()->warehouses->pluck('id')->contains($validated['warehouse_id'])) {
            return back()->withErrors(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.']);
        }

        // التحقق من أن الوحدة تابعة للمخزن
        $unit = ProjectUnit::where('id', $validated['project_unit_id'])
            ->where('warehouse_id', $validated['warehouse_id'])
            ->first();

        if (!$unit) {
            return back()->withErrors(['error' => 'الوحدة المختارة غير موجودة أو لا تنتمي لهذا المخزن.']);
        }

        $productIds = is_array($validated['product_ids']) ? $validated['product_ids'] : [$validated['product_ids']];
        $quantities = is_array($validated['quantities']) ? $validated['quantities'] : [$validated['quantities']];

        DB::transaction(function () use ($validated, $productIds, $quantities, $unit) {
            $savedCount = 0;

            foreach ($productIds as $index => $productId) {
                $quantity = (float) ($quantities[$index] ?? 0);

                if ($quantity <= 0) {
                    continue;
                }

                // 1️⃣ تسجيل الحركة في جدول stock_movements (مع project_unit_id)
                StockMovement::create([
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'movement_type' => $validated['movement_type'],
                    'movement_date' => $validated['movement_date'],
                    'warehouse_id' => $validated['warehouse_id'],
                    'project_unit_id' => $validated['project_unit_id'],
                    'created_by' => auth()->id(),
                    'notes' => 'رصيد أول المدة للوحدة: ' . $unit->unit_name,
                ]);

                // 2️⃣ تحديث المخزون العام
                $stock = WarehouseProductStock::firstOrNew([
                    'product_id' => $productId,
                    'warehouse_id' => $validated['warehouse_id'],
                ]);
                $stock->stock = ($stock->stock ?? 0) + $quantity;
                $stock->last_stock_update = now();
                $stock->save();

                $savedCount++;

                Log::info('✅ تم إضافة رصيد أول المدة', [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'warehouse_id' => $validated['warehouse_id'],
                    'project_unit_id' => $validated['project_unit_id'],
                    'unit_name' => $unit->unit_name,
                    'user_id' => auth()->id(),
                ]);
            }

            if ($savedCount === 0) {
                throw new \Exception('لم يتم إدخال أي كميات صحيحة.');
            }
        });

        return redirect()->route('stock_movements.index')
            ->with('success', '✅ تمت إضافة رصيد أول المدة بنجاح للوحدة: ' . $unit->unit_name);
    }

    /**
     * تصحيح جرد المخزن - وحدة واحدة فقط
     */
    public function storeStock_movements(Request $request)
    {
        // التحقق من صلاحية المستخدم للمخزن
        if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
            return back()->with('error', 'ليس لديك صلاحية في هذا المخزن.');
        }

        // التحقق من صحة البيانات
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'new_stock' => 'required|numeric|min:0',
            'selected_unit_id' => 'required|exists:project_units,id',
            'difference' => 'required|numeric',
            'movement_type' => 'required|string|in:initial,adjustment',
            'movement_date' => 'required|date',
            'adjustment_reason' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $warehouseId = $validated['warehouse_id'];
        $movementDate = $validated['movement_date'];
        $productIds = is_array($validated['product_ids']) ? $validated['product_ids'] : [$validated['product_ids']];
        $newStock = (float) $validated['new_stock'];
        $selectedUnitId = $validated['selected_unit_id'];
        $difference = (float) $validated['difference'];
        $adjustmentReason = $request->adjustment_reason ?? 'تصحيح جرد المخزن';

        // التحقق من أن الفرق ليس صفراً
        if (abs($difference) < 0.0001) {
            return back()->with('error', 'لا يوجد تغيير في الرصيد لإجراء التصحيح.');
        }

        DB::beginTransaction();

        try {
            foreach ($productIds as $productId) {
                $product = Product::findOrFail($productId);

                // 1. التحقق من أن الوحدة المختارة تابعة للمخزن
                $unit = ProjectUnit::where('id', $selectedUnitId)
                    ->where('warehouse_id', $warehouseId)
                    ->first();

                if (!$unit) {
                    throw new \Exception('الوحدة المختارة غير موجودة أو لا تنتمي لهذا المخزن.');
                }

                // 2. حساب الرصيد الحالي للوحدة
                $currentUnitBalance = $this->calculateUnitBalance($productId, $selectedUnitId);
                $newUnitBalance = $currentUnitBalance + $difference;

                // 3. التحقق من عدم وصول الرصيد للسالب
                if ($newUnitBalance < -0.0001) {
                    throw new \Exception("رصيد الوحدة سيصبح سالباً ({$newUnitBalance}) للمنتج: {$product->name}");
                }

                Log::info('بدء تصحيح الجرد - وحدة واحدة', [
                    'product_id' => $productId,
                    'product_name' => $product->name,
                    'unit_id' => $selectedUnitId,
                    'unit_name' => $unit->unit_name,
                    'current_unit_balance' => $currentUnitBalance,
                    'new_unit_balance' => $newUnitBalance,
                    'difference' => $difference,
                    'warehouse_id' => $warehouseId,
                    'new_total_stock' => $newStock
                ]);

                // 4. تحديث المخزون العام في جدول warehouse_product_stocks
                $this->updateGeneralStock($productId, $warehouseId, $difference, $movementDate);

                // 5. تحديث رصيد الوحدة المحددة (تسجيل حركة تصحيح)
                $this->adjustUnitStock($productId, $selectedUnitId, $difference, $warehouseId, $movementDate);

                // 6. تسجيل الحركة في جدول stock_movements
                StockMovement::create([
                    'product_id' => $productId,
                    'quantity' => $difference,
                    'movement_type' => 'adjustment',
                    'movement_date' => $movementDate,
                    'warehouse_id' => $warehouseId,
                    'project_unit_id' => $selectedUnitId,
                    'created_by' => auth()->id(),
                    'notes' => $adjustmentReason,
                ]);

                Log::info('تم تصحيح الجرد بنجاح - وحدة واحدة', [
                    'product_id' => $productId,
                    'unit_id' => $selectedUnitId,
                    'difference' => $difference,
                    'new_unit_balance' => $newUnitBalance
                ]);
            }

            DB::commit();

            return redirect()->route('stock_movements.index')
                ->with('success', "تم تصحيح الجرد بنجاح! (الفرق: " . ($difference > 0 ? '+' : '') . "{$difference})");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('فشل تصحيح الجرد', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);
            return back()->with('error', 'حدث خطأ أثناء تصحيح الجرد: ' . $e->getMessage());
        }
    }

    /**
     * تحديث المخزون العام
     */
    private function updateGeneralStock($productId, $warehouseId, $difference, $movementDate)
    {
        $stock = WarehouseProductStock::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            $stock = WarehouseProductStock::create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'stock' => 0,
            ]);
        }

        $newStock = $stock->stock + $difference;

        if ($newStock < -0.0001) {
            throw new \Exception("الرصيد الجديد ({$newStock}) لا يمكن أن يكون سالباً للمنتج ID: {$productId}");
        }

        $stock->stock = max(0, $newStock);
        $stock->last_stock_update = now();
        $stock->save();

        Log::info('تم تحديث المخزون العام', [
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'old_stock' => $stock->stock - $difference,
            'new_stock' => $stock->stock,
            'difference' => $difference
        ]);
    }

    /**
     * توزيع التصحيح على وحدات المشروع تلقائياً
     */
    private function distributeAdjustmentToUnits($productId, $warehouseId, $difference, $movementDate)
    {
        $unitQuantities = [];

        try {
            $regularUnits = DB::table('project_dispatch_distributions as pdd')
                ->join('project_dispatch_items as pdi', 'pdd.project_dispatch_item_id', '=', 'pdi.id')
                ->join('project_dispatches as pd', 'pdi.project_dispatch_id', '=', 'pd.id')
                ->where('pdd.product_id', $productId)
                ->where('pd.warehouse_id', $warehouseId)
                ->where('pd.status', 'completed')
                ->select('pdd.project_unit_id', DB::raw('SUM(pdd.quantity) as total_dispatched'))
                ->groupBy('pdd.project_unit_id')
                ->get();

            foreach ($regularUnits as $unit) {
                $unitQuantities[$unit->project_unit_id] = ($unitQuantities[$unit->project_unit_id] ?? 0) + $unit->total_dispatched;
            }
        } catch (\Exception $e) {
            Log::warning('Error getting regular units for distribution', [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage()
            ]);
        }

        try {
            $multiUnits = DB::table('project_multi_dispatch_distributions as pmdd')
                ->join('project_multi_dispatch_items as pmdi', 'pmdd.project_multi_dispatch_item_id', '=', 'pmdi.id')
                ->join('project_multi_dispatches as pmd', 'pmdi.project_multi_dispatch_id', '=', 'pmd.id')
                ->where('pmdd.product_id', $productId)
                ->where('pmd.warehouse_id', $warehouseId)
                ->select('pmdd.project_unit_id', DB::raw('SUM(pmdd.quantity) as total_dispatched'))
                ->groupBy('pmdd.project_unit_id')
                ->get();

            foreach ($multiUnits as $unit) {
                $unitQuantities[$unit->project_unit_id] = ($unitQuantities[$unit->project_unit_id] ?? 0) + $unit->total_dispatched;
            }
        } catch (\Exception $e) {
            Log::warning('Error getting multi units for distribution', [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage()
            ]);
        }

        $returnedQuantities = [];
        try {
            $returns = DB::table('project_dispatch_return_items as pdri')
                ->join('project_dispatch_returns as pdr', 'pdri.project_dispatch_return_id', '=', 'pdr.id')
                ->where('pdri.product_id', $productId)
                ->where('pdr.warehouse_id', $warehouseId)
                ->select('pdr.project_unit_id', DB::raw('SUM(pdri.quantity_returned) as total_returned'))
                ->groupBy('pdr.project_unit_id')
                ->get();

            foreach ($returns as $ret) {
                $returnedQuantities[$ret->project_unit_id] = $ret->total_returned;
            }
        } catch (\Exception $e) {
            Log::warning('Error getting returns for distribution', [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage()
            ]);
        }

        $netConsumption = [];
        foreach ($unitQuantities as $unitId => $dispatched) {
            $returned = $returnedQuantities[$unitId] ?? 0;
            $netConsumption[$unitId] = $dispatched - $returned;
        }

        $totalConsumption = array_sum($netConsumption);
        $distributionResult = [];

        if ($totalConsumption > 0) {
            foreach ($netConsumption as $unitId => $consumed) {
                $ratio = $consumed / $totalConsumption;
                $unitDifference = $difference * $ratio;

                if (abs($unitDifference) > 0.0001) {
                    $result = $this->adjustUnitStock($productId, $unitId, $unitDifference, $warehouseId, $movementDate);
                    if ($result) {
                        $distributionResult[] = $result;
                    }
                }
            }
        } else {
            $firstUnit = ProjectUnit::where('warehouse_id', $warehouseId)->first();
            if ($firstUnit) {
                $result = $this->adjustUnitStock($productId, $firstUnit->id, $difference, $warehouseId, $movementDate);
                if ($result) {
                    $distributionResult[] = $result;
                }
            }
        }

        return $distributionResult;
    }

    /**
     * تصحيح مخزون وحدة محددة
     */
    private function adjustUnitStock($productId, $projectUnitId, $difference, $warehouseId, $movementDate)
    {
        try {
            $unit = ProjectUnit::where('id', $projectUnitId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (!$unit) {
                Log::warning('وحدة المشروع غير موجودة', [
                    'project_unit_id' => $projectUnitId,
                    'warehouse_id' => $warehouseId
                ]);
                return null;
            }

            $currentBalance = $this->calculateUnitBalance($productId, $projectUnitId);
            $newBalance = $currentBalance + $difference;

            if ($newBalance < -0.0001) {
                Log::warning('رصيد الوحدة سيصبح سالباً', [
                    'product_id' => $productId,
                    'project_unit_id' => $projectUnitId,
                    'current_balance' => $currentBalance,
                    'difference' => $difference,
                    'new_balance' => $newBalance
                ]);
            }

            Log::info('تم تصحيح مخزون الوحدة', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'unit_name' => $unit->unit_name,
                'old_balance' => $currentBalance,
                'new_balance' => $newBalance,
                'difference' => $difference
            ]);

            return [
                'unit_id' => $projectUnitId,
                'unit_name' => $unit->unit_name,
                'old_balance' => $currentBalance,
                'new_balance' => $newBalance,
                'difference' => $difference
            ];

        } catch (\Exception $e) {
            Log::error('Error in adjustUnitStock', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * حساب رصيد الوحدة للمنتج
     */
    private function calculateUnitBalance($productId, $projectUnitId)
    {
        try {
            // 1. المصروفات
            $dispatchedRegular = DB::table('project_dispatch_distributions as pdd')
                ->join('project_dispatch_items as pdi', 'pdd.project_dispatch_item_id', '=', 'pdi.id')
                ->join('project_dispatches as pd', 'pdi.project_dispatch_id', '=', 'pd.id')
                ->where('pdd.product_id', $productId)
                ->where('pdd.project_unit_id', $projectUnitId)
                ->where('pd.status', 'completed')
                ->sum('pdd.quantity') ?? 0;

            $dispatchedMulti = DB::table('project_multi_dispatch_distributions as pmdd')
                ->join('project_multi_dispatch_items as pmdi', 'pmdd.project_multi_dispatch_item_id', '=', 'pmdi.id')
                ->join('project_multi_dispatches as pmd', 'pmdi.project_multi_dispatch_id', '=', 'pmd.id')
                ->where('pmdd.product_id', $productId)
                ->where('pmdd.project_unit_id', $projectUnitId)
                ->sum('pmdd.quantity') ?? 0;

            $transferredOut = DB::table('project_unit_transfers')
                ->where('from_project_unit_id', $projectUnitId)
                ->where('product_id', $productId)
                ->sum('quantity') ?? 0;

            $totalDispatched = $dispatchedRegular + $dispatchedMulti + $transferredOut;

            // 2. الاستلامات
            $received = 0;
            $allocationIds = PurchaseRequestItemAllocation::where('project_unit_id', $projectUnitId)
                ->pluck('id')
                ->toArray();

            if (!empty($allocationIds)) {
                $received = DB::table('goods_receipt_allocations as gra')
                    ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                    ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                    ->whereIn('gra.purchase_request_item_allocation_id', $allocationIds)
                    ->where('gri.product_id', $productId)
                    ->where('gr.status', 'completed')
                    ->sum('gra.quantity') ?? 0;
            }

            $transferredIn = DB::table('project_unit_transfer_items as puti')
                ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
                ->where('puti.to_project_unit_id', $projectUnitId)
                ->where('put.product_id', $productId)
                ->sum('puti.quantity') ?? 0;

            $totalReceived = $received + $transferredIn;

            // 3. المرتجعات
            $returned = DB::table('project_dispatch_return_items as pdri')
                ->join('project_dispatch_returns as pdr', 'pdri.project_dispatch_return_id', '=', 'pdr.id')
                ->where('pdri.product_id', $productId)
                ->where('pdri.project_unit_id', $projectUnitId)
                ->sum('pdri.quantity_returned') ?? 0;

            // 4. رصيد أول المدة (initial)
            $initialBalance = StockMovement::where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->where('movement_type', 'initial')
                ->whereNull('deleted_at')
                ->sum('quantity') ?? 0;

            // 5. حركات التصحيح (adjustment)
            $adjustments = StockMovement::where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->where('movement_type', 'adjustment')
                ->whereNull('deleted_at')
                ->sum('quantity') ?? 0;

            // 6. الرصيد النهائي
            $balance = ($totalReceived + $returned + $initialBalance + $adjustments) - $totalDispatched;

            Log::info('نتيجة حساب الرصيد (مع رصيد أول المدة)', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'total_dispatched' => $totalDispatched,
                'total_received' => $totalReceived,
                'returned' => $returned,
                'initial_balance' => $initialBalance,
                'adjustments' => $adjustments,
                'balance' => $balance
            ]);

            return $balance;

        } catch (\Exception $e) {
            Log::error('خطأ في calculateUnitBalance', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * جلب رصيد المنتج في المخزن
     */
    public function getStock($warehouseId, $productId)
    {
        try {
            if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            $stock = WarehouseProductStock::where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->first();

            return response()->json([
                'stock' => $stock ? (float) $stock->stock : 0
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting stock', [
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => 'حدث خطأ', 'stock' => 0], 500);
        }
    }

    /**
     * جلب الرصيد الكلي للمنتج في المخزن
     */
    public function getTotalStock($warehouseId, $productId)
    {
        try {
            if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            $stock = WarehouseProductStock::where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->first();

            return response()->json([
                'total_stock' => $stock ? (float) $stock->stock : 0
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting total stock', [
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => 'حدث خطأ', 'total_stock' => 0], 500);
        }
    }

    /**
     * جلب رصيد المنتج في وحدة محددة
     */
    public function getUnitStock($productId, $projectUnitId)
    {
        try {
            $product = Product::find($productId);
            if (!$product) {
                return response()->json([
                    'error' => 'المنتج غير موجود',
                    'balance' => 0,
                ], 404);
            }

            $unit = ProjectUnit::find($projectUnitId);
            if (!$unit) {
                return response()->json([
                    'error' => 'الوحدة غير موجودة',
                    'balance' => 0,
                ], 404);
            }

            if (!auth()->user()->warehouses->pluck('id')->contains($unit->warehouse_id)) {
                return response()->json([
                    'error' => 'غير مصرح بالوصول إلى هذا المخزن',
                    'balance' => 0,
                ], 403);
            }

            $balance = $this->calculateUnitBalance($productId, $projectUnitId);

            return response()->json([
                'success' => true,
                'balance' => (float) $balance,
                'product_name' => $product->name,
                'unit_name' => $unit->unit_name,
                'unit_id' => $unit->id,
                'warehouse_id' => $unit->warehouse_id,
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getUnitStock', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'حدث خطأ في جلب البيانات: ' . $e->getMessage(),
                'balance' => 0,
            ], 500);
        }
    }

    /**
     * جلب أرصدة جميع وحدات المخزن لمنتج معين (دفعة واحدة)
     */
    public function getUnitsStockBatch($warehouseId, $productId)
    {
        try {
            if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
                return response()->json(['error' => 'غير مصرح'], 403);
            }

            $units = ProjectUnit::where('warehouse_id', $warehouseId)
                ->select('id', 'unit_name')
                ->orderBy('unit_name')
                ->get();

            $result = [];
            foreach ($units as $unit) {
                $balance = $this->calculateUnitBalance($productId, $unit->id);
                $result[] = [
                    'id' => $unit->id,
                    'unit_name' => $unit->unit_name,
                    'balance' => $balance
                ];
            }

            return response()->json([
                'success' => true,
                'units' => $result
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getUnitsStockBatch', [
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => 'حدث خطأ', 'units' => []], 500);
        }
    }

    /**
     * عرض تفاصيل حركة مخزنية
     */
    public function show(Request $request)
    {
        // يمكن تنفيذ عرض تفاصيل حركة معينة لاحقاً إذا لزم الأمر
    }

    /**
     * عرض صفحة تعديل حركة مخزنية
     */
    public function edit($id)
    {
        $movement = StockMovement::findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($movement->warehouse_id)) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        $userWarehouses = auth()->user()->warehouses;

        return view('stock_movements.edit', [
            'movement' => $movement,
            'products' => Product::all(),
            'userWarehouses' => $userWarehouses,
        ]);
    }

    /**
     * تحديث الحركة المخزنية
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer',
            'movement_date' => 'required|date',
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        if (!auth()->user()->warehouses->pluck('id')->contains($validated['warehouse_id'])) {
            return back()->withErrors(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.']);
        }

        DB::transaction(function () use ($validated, $id) {
            $movement = StockMovement::findOrFail($id);
            $oldQuantity = $movement->quantity;
            $newQuantity = $validated['quantity'];

            $stock = WarehouseProductStock::where([
                'product_id' => $movement->product_id,
                'warehouse_id' => $movement->warehouse_id,
            ])->first();

            if ($stock) {
                $stock->stock = $stock->stock - $oldQuantity + $newQuantity;
                $stock->save();
            }

            $movement->update([
                'product_id' => $validated['product_id'],
                'quantity' => $newQuantity,
                'movement_date' => $validated['movement_date'],
                'warehouse_id' => $validated['warehouse_id'],
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()->route('stock_movements.index')->with('success', 'تم تعديل الحركة المخزنية بنجاح!');
    }

    /**
     * حذف الحركة المخزنية
     */
    public function destroy($id)
    {
        $movement = StockMovement::findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($movement->warehouse_id)) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        DB::transaction(function () use ($movement) {
            $stock = WarehouseProductStock::where([
                'product_id' => $movement->product_id,
                'warehouse_id' => $movement->warehouse_id,
            ])->first();

            if ($stock) {
                $stock->stock -= $movement->quantity;
                $stock->save();
            }

            $movement->delete();
        });

        return redirect()->route('stock_movements.index')->with('success', 'تم حذف الحركة المخزنية بنجاح!');
    }

    /**
     * صفحة مراجعة تناقضات المخزون
     */
    public function reconciliation()
    {
        $currentStocks = WarehouseProductStock::select(
            'warehouse_id',
            'product_id',
            'stock as current_stock'
        )->get();

        $currentMap = [];
        foreach ($currentStocks as $stock) {
            $key = $stock->warehouse_id . '_' . $stock->product_id;
            $currentMap[$key] = $stock->current_stock;
        }

        $calculatedStocks = DB::table('stock_movements')
            ->select(
                'warehouse_id',
                'product_id',
                DB::raw('SUM(quantity) as calculated_stock')
            )
            ->whereNull('deleted_at')
            ->groupBy('warehouse_id', 'product_id')
            ->get();

        $results = [];
        $allKeys = [];

        foreach ($calculatedStocks as $calc) {
            $key = $calc->warehouse_id . '_' . $calc->product_id;
            $allKeys[$key] = true;
            $current = $currentMap[$key] ?? 0;
            $calculated = (int) $calc->calculated_stock;
            $diff = $current - $calculated;

            if ($diff != 0) {
                $results[] = [
                    'warehouse_id' => $calc->warehouse_id,
                    'product_id' => $calc->product_id,
                    'current_stock' => $current,
                    'calculated_stock' => $calculated,
                    'difference' => $diff,
                ];
            }
        }

        foreach ($currentMap as $key => $current) {
            if (!isset($allKeys[$key])) {
                $parts = explode('_', $key);
                $warehouseId = $parts[0];
                $productId = $parts[1] ?? null;
                if ($productId && $current != 0) {
                    $results[] = [
                        'warehouse_id' => $warehouseId,
                        'product_id' => $productId,
                        'current_stock' => $current,
                        'calculated_stock' => 0,
                        'difference' => $current,
                    ];
                }
            }
        }

        $warehouseIds = array_unique(array_column($results, 'warehouse_id'));
        $productIds = array_unique(array_column($results, 'product_id'));

        $warehouses = Warehouse::whereIn('id', $warehouseIds)->pluck('name', 'id');
        $products = Product::whereIn('id', $productIds)->pluck('name', 'id');

        $userWarehouseIds = auth()->user()->warehouses->pluck('id');

        $negativeBalanceProducts = [];

        foreach ($userWarehouseIds as $warehouseId) {
            $productsInWarehouse = StockMovement::where('warehouse_id', $warehouseId)
                ->whereNull('deleted_at')
                ->with('product')
                ->get()
                ->groupBy('product_id');

            foreach ($productsInWarehouse as $productId => $movements) {
                $sortedMovements = $movements->sortBy('movement_date')
                    ->sortBy('created_at')
                    ->sortBy('id');

                $balance = 0;
                $lastMovement = null;

                foreach ($sortedMovements as $movement) {
                    $balance += $movement->quantity;
                    $lastMovement = $movement;
                }

                if ($balance < 0) {
                    $negativeBalanceProducts[] = [
                        'warehouse_id' => $warehouseId,
                        'product_id' => $productId,
                        'product_name' => $lastMovement->product->name ?? '---',
                        'warehouse_name' => $lastMovement->warehouse->name ?? '---',
                        'final_balance' => $balance,
                        'last_movement_date' => $lastMovement->movement_date,
                        'last_movement_type' => $lastMovement->movement_type
                    ];
                }
            }
        }

        return view('stock_movements.reconciliation', compact('results', 'warehouses', 'products', 'negativeBalanceProducts'));
    }

    /**
     * تقرير صافي استهلاك الوحدات
     */
    public function unitConsumptionReport(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $warehouseId = $request->warehouse_id;
        $categoryId = $request->category_id;
        $projectUnitId = $request->project_unit_id;
        $fromDate = $request->from_date ?? now()->subDays(30)->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();

        if ($warehouseId && !$userWarehouses->pluck('id')->contains($warehouseId)) {
            return redirect()->route('stock_movements.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        $availableUnits = collect();
        if ($warehouseId) {
            $availableUnits = DB::table('project_units')
                ->where('warehouse_id', $warehouseId)
                ->orderBy('unit_name')
                ->get();
        }

        $categories = Category::orderBy('name')->get();

        $warehouseIds = $userWarehouses->pluck('id')->implode(',');

        $rawQuery = "
            SELECT 
                sm.project_unit_id as actual_unit_id,
                pu1.unit_name as unit_name,
                sm.*,
                p.name as product_name,
                p.barcodes as product_barcodes,
                p.unit as product_unit,
                p.purchase_price,
                c.name as category_name,
                w.name as warehouse_name
            FROM stock_movements sm
            LEFT JOIN products p ON sm.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN warehouses w ON sm.warehouse_id = w.id
            LEFT JOIN project_units pu1 ON sm.project_unit_id = pu1.id
            WHERE sm.warehouse_id IN ({$warehouseIds})
                AND sm.movement_date >= ?
                AND sm.movement_date <= ?
                AND (
                    sm.project_dispatch_id IS NOT NULL 
                    OR sm.project_multi_dispatch_id IS NOT NULL
                    OR sm.project_dispatch_return_id IS NOT NULL
                )
                AND sm.project_unit_id IS NOT NULL
        ";

        $params = [$fromDate, $toDate];

        if ($warehouseId) {
            $rawQuery .= " AND sm.warehouse_id = ?";
            $params[] = $warehouseId;
        }

        if ($categoryId) {
            $rawQuery .= " AND p.category_id = ?";
            $params[] = $categoryId;
        }

        if ($projectUnitId) {
            $rawQuery .= " AND sm.project_unit_id = ?";
            $params[] = $projectUnitId;
        }

        $rawQuery .= " ORDER BY sm.movement_date DESC";

        $movements = DB::select($rawQuery, $params);
        $movements = collect($movements);

        $unitReports = [];
        $totalSummary = [
            'total_quantity' => 0,
            'total_cost' => 0,
            'products_count' => 0,
            'units_count' => 0,
            'movements_count' => $movements->count(),
            'old_system_count' => 0,
            'new_system_count' => $movements->where('project_dispatch_id')->count(),
        ];

        if ($movements->isNotEmpty()) {
            foreach ($movements as $movement) {
                $unitId = $movement->actual_unit_id;
                $unitName = $movement->unit_name ?? 'غير محدد';
                $productId = $movement->product_id;

                if (!$unitId || !$productId) {
                    continue;
                }

                $isReturn = $movement->quantity > 0 || !empty($movement->project_dispatch_return_id);
                $netQuantity = abs($movement->quantity);
                $purchasePrice = $movement->purchase_price ?? 0;
                $cost = $netQuantity * $purchasePrice;

                if (!isset($unitReports[$unitId])) {
                    $unitReports[$unitId] = [
                        'unit_id' => $unitId,
                        'unit_name' => $unitName,
                        'warehouse_name' => $movement->warehouse_name ?? 'غير محدد',
                        'products' => [],
                        'total_quantity' => 0,
                        'total_cost' => 0,
                        'products_count' => 0,
                    ];
                }

                $productKey = $productId . '_' . ($isReturn ? 'R' : 'D');

                if (!isset($unitReports[$unitId]['products'][$productKey])) {
                    $unitReports[$unitId]['products'][$productKey] = [
                        'product_id' => $productId,
                        'product_name' => $movement->product_name ?? 'غير محدد',
                        'product_barcodes' => $movement->product_barcodes ?? '---',
                        'category_name' => $movement->category_name ?? '---',
                        'unit' => $movement->product_unit ?? 'قطعة',
                        'purchase_price' => $purchasePrice,
                        'is_return' => $isReturn,
                        'net_quantity' => 0,
                        'total_cost' => 0,
                        'movements_count' => 0,
                    ];
                }

                $unitReports[$unitId]['products'][$productKey]['net_quantity'] += $netQuantity;
                $unitReports[$unitId]['products'][$productKey]['total_cost'] += $cost;
                $unitReports[$unitId]['products'][$productKey]['movements_count']++;

                $unitReports[$unitId]['total_quantity'] += $netQuantity;
                $unitReports[$unitId]['total_cost'] += $cost;
            }

            foreach ($unitReports as &$unitReport) {
                $unitReport['products_count'] = count($unitReport['products']);
                $unitReport['products'] = array_values($unitReport['products']);

                usort($unitReport['products'], function($a, $b) {
                    return $b['total_cost'] <=> $a['total_cost'];
                });

                $totalSummary['total_quantity'] += $unitReport['total_quantity'];
                $totalSummary['total_cost'] += $unitReport['total_cost'];
                $totalSummary['products_count'] += $unitReport['products_count'];
            }

            $totalSummary['units_count'] = count($unitReports);

            usort($unitReports, function($a, $b) {
                return $b['total_cost'] <=> $a['total_cost'];
            });
        }

        return view('stock_movements.unit_consumption_report', compact(
            'unitReports',
            'totalSummary',
            'userWarehouses',
            'availableUnits',
            'categories',
            'warehouseId',
            'categoryId',
            'projectUnitId',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * دالة مساعدة: تحديد مصدر الحركة
     */
    private function getMovementSource($movement)
    {
        if ($movement->project_dispatch_id) {
            return 'نظام جديد - صرف';
        } elseif ($movement->project_dispatch_return_id) {
            return 'نظام جديد - مرتجع';
        }

        return $movement->quantity > 0 ? 'مرتجع (غير محدد)' : 'صرف (غير محدد)';
    }

    /**
     * دالة تصحيح لعرض جميع حركات المنتج في الوحدة
     */
    public function debugProductMovements($productId, $projectUnitId)
    {
        try {
            $product = Product::find($productId);
            $unit = ProjectUnit::find($projectUnitId);

            if (!$product || !$unit) {
                return response()->json(['error' => 'المنتج أو الوحدة غير موجودة'], 404);
            }

            $results = [];

            // 1. الصرف العادي
            $regular = DB::table('project_dispatch_distributions as pdd')
                ->join('project_dispatch_items as pdi', 'pdd.project_dispatch_item_id', '=', 'pdi.id')
                ->join('project_dispatches as pd', 'pdi.project_dispatch_id', '=', 'pd.id')
                ->where('pdd.product_id', $productId)
                ->where('pdd.project_unit_id', $projectUnitId)
                ->where('pd.status', 'completed')
                ->select(
                    'pd.dispatch_number',
                    'pd.dispatch_date',
                    'pdd.quantity',
                    DB::raw("'صرف عادي' as type")
                )
                ->get();

            $results['regular_dispatches'] = $regular;
            $results['regular_total'] = $regular->sum('quantity');

            // 2. الصرف المجمع
            $multi = DB::table('project_multi_dispatch_distributions as pmdd')
                ->join('project_multi_dispatch_items as pmdi', 'pmdd.project_multi_dispatch_item_id', '=', 'pmdi.id')
                ->join('project_multi_dispatches as pmd', 'pmdi.project_multi_dispatch_id', '=', 'pmd.id')
                ->where('pmdd.product_id', $productId)
                ->where('pmdd.project_unit_id', $projectUnitId)
                ->select(
                    'pmd.dispatch_number',
                    'pmd.dispatch_date',
                    'pmdd.quantity',
                    DB::raw("'صرف مجمع' as type")
                )
                ->get();

            $results['multi_dispatches'] = $multi;
            $results['multi_total'] = $multi->sum('quantity');

            // 3. الاستلامات
            $allocationIds = PurchaseRequestItemAllocation::where('project_unit_id', $projectUnitId)
                ->pluck('id')
                ->toArray();

            $receipts = collect();
            $receiptsTotal = 0;
            if (!empty($allocationIds)) {
                $receipts = DB::table('goods_receipt_allocations as gra')
                    ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                    ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                    ->whereIn('gra.purchase_request_item_allocation_id', $allocationIds)
                    ->where('gri.product_id', $productId)
                    ->where('gr.status', 'completed')
                    ->select(
                        'gr.receipt_number',
                        'gr.receipt_date',
                        'gra.quantity',
                        DB::raw("'استلام' as type")
                    )
                    ->get();

                $receiptsTotal = $receipts->sum('quantity');
            }

            $results['receipts'] = $receipts;
            $results['receipts_total'] = $receiptsTotal;

            // 4. التحويلات الواردة
            $transfersIn = DB::table('project_unit_transfer_items as puti')
                ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
                ->where('puti.to_project_unit_id', $projectUnitId)
                ->where('put.product_id', $productId)
                ->select(
                    'put.id as transfer_id',
                    'put.created_at as transfer_date',
                    'puti.quantity',
                    'put.from_project_unit_id',
                    DB::raw("'تحويل وارد' as type")
                )
                ->get();

            $results['transfers_in'] = $transfersIn;
            $results['transfers_in_total'] = $transfersIn->sum('quantity');

            // 5. التحويلات الصادرة
            $transfersOut = DB::table('project_unit_transfers')
                ->where('from_project_unit_id', $projectUnitId)
                ->where('product_id', $productId)
                ->select(
                    'id as transfer_id',
                    'created_at as transfer_date',
                    'quantity',
                    DB::raw("'تحويل صادر' as type")
                )
                ->get();

            $results['transfers_out'] = $transfersOut;
            $results['transfers_out_total'] = $transfersOut->sum('quantity');

            // 6. المرتجعات
            $returns = DB::table('project_dispatch_return_items as pdri')
                ->join('project_dispatch_returns as pdr', 'pdri.project_dispatch_return_id', '=', 'pdr.id')
                ->where('pdri.product_id', $productId)
                ->where('pdri.project_unit_id', $projectUnitId)
                ->select(
                    'pdr.return_number',
                    'pdr.return_date',
                    'pdri.quantity_returned as quantity',
                    DB::raw("'مرتجع' as type")
                )
                ->get();

            $results['returns'] = $returns;
            $results['returns_total'] = $returns->sum('quantity');

            // 7. رصيد أول المدة
            $initial = StockMovement::where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->where('movement_type', 'initial')
                ->whereNull('deleted_at')
                ->select(
                    'id',
                    'movement_date',
                    'quantity',
                    'notes',
                    DB::raw("'رصيد أول المدة' as type")
                )
                ->get();

            $results['initial_balance'] = $initial;
            $results['initial_total'] = $initial->sum('quantity');

            // 8. حركات التصحيح
            $adjustments = StockMovement::where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->where('movement_type', 'adjustment')
                ->whereNull('deleted_at')
                ->select(
                    'id',
                    'movement_date',
                    'quantity',
                    'notes',
                    DB::raw("'تصحيح' as type")
                )
                ->get();

            $results['adjustments'] = $adjustments;
            $results['adjustments_total'] = $adjustments->sum('quantity');

            // 9. الإجماليات
            $totalDispatched = $results['regular_total'] + $results['multi_total'] + $results['transfers_out_total'];
            $totalReceived = $results['receipts_total'] + $results['transfers_in_total'] + $results['returns_total'] + $results['initial_total'] + $results['adjustments_total'];
            $balance = $totalReceived - $totalDispatched;

            $results['summary'] = [
                'total_dispatched' => (float) $totalDispatched,
                'total_received' => (float) $totalReceived,
                'initial_balance' => (float) $results['initial_total'],
                'adjustments' => (float) $results['adjustments_total'],
                'balance' => (float) $balance,
                'product_name' => $product->name,
                'unit_name' => $unit->unit_name,
                'product_id' => $productId,
                'unit_id' => $projectUnitId
            ];

            return response()->json([
                'success' => true,
                'data' => $results
            ]);

        } catch (\Exception $e) {
            Log::error('Error in debugProductMovements', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * دالة تصحيح الرصيد السالب
     */
    public function fixNegativeBalance($productId, $projectUnitId)
    {
        try {
            DB::beginTransaction();

            $balance = $this->calculateUnitBalance($productId, $projectUnitId);

            if ($balance >= 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'الرصيد غير سالب، لا حاجة للإصلاح',
                    'balance' => $balance
                ]);
            }

            $correction = abs($balance);
            $unit = ProjectUnit::find($projectUnitId);

            StockMovement::create([
                'product_id' => $productId,
                'quantity' => $correction,
                'movement_type' => 'adjustment',
                'movement_date' => now(),
                'warehouse_id' => $unit->warehouse_id,
                'project_unit_id' => $projectUnitId,
                'created_by' => auth()->id(),
                'notes' => 'تصحيح رصيد سالب آلي',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "تم تصحيح الرصيد السالب بإضافة {$correction} وحدة",
                'old_balance' => $balance,
                'new_balance' => 0
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in fixNegativeBalance', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}