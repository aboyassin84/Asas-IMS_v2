<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\GoodsReceiptItem;
use App\Models\Product;
use App\Models\ProjectDispatchItem;
use App\Models\Category;
use App\Models\ProjectUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class GeneralReportController extends Controller
{
    /**
     * Helper function to calculate purchase and dispatch data.
     */
    private function calculatePurchaseDispatchData($warehouseId, $categoryId, $productId = null, $unitId = null, $startDate, $endDate)
    {
        try {
            // جلب المنتجات في الفئة والمتوفرة في المخزن (أو في أي مخزن إذا warehouseId = 'all')
            $products = Product::where('category_id', $categoryId)
                ->when($warehouseId !== 'all', function ($q) use ($warehouseId) {
                    $q->whereHas('warehouseStocks', function ($innerQ) use ($warehouseId) {
                        $innerQ->where('warehouse_id', $warehouseId);
                    });
                })
                ->when($productId, function ($q) use ($productId) {
                    $q->where('id', $productId);
                })
                ->get();

            if ($products->isEmpty()) {
                return ['data' => [], 'summary' => $this->emptySummary()];
            }

            $productIds = $products->pluck('id');

            $purchases = GoodsReceiptItem::select(
                'goods_receipt_items.product_id',
                DB::raw('SUM(goods_receipt_items.quantity_received) as total_quantity'),
                DB::raw('SUM(goods_receipt_items.total_price_lyd) as total_cost')
            )
                ->join('goods_receipts', 'goods_receipt_items.goods_receipt_id', '=', 'goods_receipts.id')
                ->whereIn('goods_receipt_items.product_id', $productIds)
                ->when($warehouseId !== 'all', function ($q) use ($warehouseId) {
                    $q->where('goods_receipts.warehouse_id', $warehouseId);
                })
                ->whereBetween('goods_receipts.receipt_date', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay()
                ])
                ->groupBy('goods_receipt_items.product_id')
                ->get()
                ->keyBy('product_id');

            $dispatches = ProjectDispatchItem::select(
                'project_dispatch_items.product_id',
                DB::raw('SUM(project_dispatch_items.quantity_dispatched) as total_quantity')
            )
                ->join('project_dispatches', 'project_dispatch_items.project_dispatch_id', '=', 'project_dispatches.id')
                ->whereIn('project_dispatch_items.product_id', $productIds)
                ->when($warehouseId !== 'all', function ($q) use ($warehouseId) {
                    $q->where('project_dispatches.warehouse_id', $warehouseId);
                })
                ->whereBetween('project_dispatches.dispatch_date', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay()
                ])
                ->when($unitId, function ($q) use ($unitId) {
                    $q->where('project_dispatches.project_unit_id', $unitId);
                })
                ->groupBy('project_dispatch_items.product_id')
                ->get()
                ->keyBy('product_id');

            $avgCosts = GoodsReceiptItem::select(
                'goods_receipt_items.product_id',
                DB::raw('SUM(goods_receipt_items.total_price_lyd) / NULLIF(SUM(goods_receipt_items.quantity_received), 0) as avg_cost')
            )
                ->join('goods_receipts', 'goods_receipt_items.goods_receipt_id', '=', 'goods_receipts.id')
                ->whereIn('goods_receipt_items.product_id', $productIds)
                ->when($warehouseId !== 'all', function ($q) use ($warehouseId) {
                    $q->where('goods_receipts.warehouse_id', $warehouseId);
                })
                ->where('goods_receipt_items.quantity_received', '>', 0)
                ->groupBy('goods_receipt_items.product_id')
                ->get()
                ->keyBy('product_id');

            $data = [];
            $totalPurchasedQty = 0;
            $totalPurchasedCost = 0;
            $totalDispatchedQty = 0;
            $totalDispatchedCost = 0;

            foreach ($products as $product) {
                $purchase = $purchases->get($product->id);
                $dispatch = $dispatches->get($product->id);
                $avgCost = $avgCosts->get($product->id)?->avg_cost ?? 0;

                $quantityPurchased = $purchase ? (float)$purchase->total_quantity : 0;
                $costPurchased = $purchase ? (float)$purchase->total_cost : 0;
                $quantityDispatched = $dispatch ? (float)$dispatch->total_quantity : 0;
                $costDispatched = $quantityDispatched * $avgCost;

                // تخطي الأصناف بدون حركة
                if ($quantityPurchased == 0 && $quantityDispatched == 0) {
                    continue;
                }

                $data[] = [
                    'product_name' => $product->name,
                    'barcodes' => $product->barcodes,
                    'quantity_purchased' => $quantityPurchased,
                    'cost_purchased' => $costPurchased,
                    'quantity_dispatched' => $quantityDispatched,
                    'cost_dispatched' => $costDispatched,
                ];

                $totalPurchasedQty += $quantityPurchased;
                $totalPurchasedCost += $costPurchased;
                $totalDispatchedQty += $quantityDispatched;
                $totalDispatchedCost += $costDispatched;
            }

            $summary = [
                'total_quantity_purchased' => $totalPurchasedQty,
                'total_cost_purchased' => $totalPurchasedCost,
                'total_quantity_dispatched' => $totalDispatchedQty,
                'total_cost_dispatched' => $totalDispatchedCost,
            ];

            return compact('data', 'summary');
        } catch (\Exception $e) {
            Log::error("Error in calculatePurchaseDispatchData: " . $e->getMessage());
            throw $e;
        }
    }

    public function purchaseDispatchReport(Request $request)
    {
        $warehouses = Auth::user()->warehouses;
        $categories = Category::all();

        $selectedWarehouse = $request->input('warehouse_id');
        $selectedCategory = $request->input('category_id');
        $selectedProduct = $request->input('product_id');
        $selectedUnit = $request->input('project_unit_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $userWarehouseIds = $warehouses->pluck('id');
        $allProjectUnits = ProjectUnit::select('id', 'unit_name', 'warehouse_id')
            ->whereIn('warehouse_id', $userWarehouseIds)
            ->orderBy('unit_name')
            ->get();

        $projectUnits = $allProjectUnits;
        if ($selectedWarehouse && $selectedWarehouse !== 'all') {
            $projectUnits = $allProjectUnits->where('warehouse_id', (int) $selectedWarehouse)->values();
        }

        $data = [];
        $summary = $this->emptySummary();
        $categorySummaries = [];
        $warehouse_name = null;
        $category_name = null;
        $unit_name = null;

        // إذا تم اختيار مخزن (أو كل المخازن) + تواريخ
        if (($selectedWarehouse && $selectedWarehouse !== 'all') || $selectedWarehouse === 'all') {
            // تحديد اسم المخزن المعروض
            if ($selectedWarehouse === 'all') {
                $warehouse_name = 'كل المخازن';
            } else {
                $warehouse_name = Warehouse::find($selectedWarehouse)?->name;
            }

            $unit_name = $selectedUnit ? ProjectUnit::find($selectedUnit)?->unit_name : 'جميع الوحدات';

            // فقط إذا تم تحديد تاريخ البداية والنهاية
            if ($startDate && $endDate) {
                // إذا لم يتم اختيار فئة → عرض إجماليات لكل الفئات
                if (empty($selectedCategory)) {
                    $allCategories = Category::all();
                    $grandTotal = $this->emptySummary();

                    foreach ($allCategories as $category) {
                        $result = $this->calculatePurchaseDispatchData(
                            $selectedWarehouse, // قد تكون 'all' أو ID
                            $category->id,
                            $selectedProduct,
                            $selectedUnit,
                            $startDate,
                            $endDate
                        );

                        // إضافة الفئة فقط إذا كان لديها حركة
                        if (
                            !empty($result['data']) ||
                            $result['summary']['total_quantity_purchased'] > 0 ||
                            $result['summary']['total_quantity_dispatched'] > 0
                        ) {

                            $categorySummaries[] = [
                                'category_name' => $category->name,
                                'total_quantity_purchased' => $result['summary']['total_quantity_purchased'],
                                'total_cost_purchased' => $result['summary']['total_cost_purchased'],
                                'total_quantity_dispatched' => $result['summary']['total_quantity_dispatched'],
                                'total_cost_dispatched' => $result['summary']['total_cost_dispatched'],
                            ];

                            // تحديث الإجمالي العام
                            $grandTotal['total_quantity_purchased'] += $result['summary']['total_quantity_purchased'];
                            $grandTotal['total_cost_purchased'] += $result['summary']['total_cost_purchased'];
                            $grandTotal['total_quantity_dispatched'] += $result['summary']['total_quantity_dispatched'];
                            $grandTotal['total_cost_dispatched'] += $result['summary']['total_cost_dispatched'];
                        }
                    }

                    $summary = $grandTotal;
                } else {
                    // إذا تم اختيار فئة محددة
                    $category_name = Category::find($selectedCategory)?->name;

                    try {
                        $result = $this->calculatePurchaseDispatchData(
                            $selectedWarehouse,
                            $selectedCategory,
                            $selectedProduct,
                            $selectedUnit,
                            $startDate,
                            $endDate
                        );
                        $data = $result['data'];
                        $summary = $result['summary'];
                    } catch (\Exception $e) {
                        Log::error("Error in purchaseDispatchReport: " . $e->getMessage());
                        session()->flash('error', 'حدث خطأ أثناء جلب البيانات.');
                    }
                }
            }
        }

        return view('reports.purchase_dispatch_report', compact(
            'warehouses',
            'categories',
            'selectedWarehouse',
            'selectedCategory',
            'selectedProduct',
            'selectedUnit',
            'startDate',
            'endDate',
            'data',
            'summary',
            'categorySummaries',
            'warehouse_name',
            'category_name',
            'unit_name',
            'projectUnits',
            'allProjectUnits'
        ));
    }

    public function getProjectUnits($warehouse_id)
    {
        $userWarehouseIds = Auth::user()->warehouses->pluck('id');
        $query = ProjectUnit::select('id', 'unit_name', 'warehouse_id')
            ->whereIn('warehouse_id', $userWarehouseIds)
            ->orderBy('unit_name');

        if ($warehouse_id && $warehouse_id !== 'all') {
            if (!$userWarehouseIds->contains((int) $warehouse_id)) {
                return response()->json([]);
            }
            $query->where('warehouse_id', $warehouse_id);
        }

        return response()->json($query->get());
    }

    private function emptySummary()
    {
        return [
            'total_quantity_purchased' => 0,
            'total_cost_purchased' => 0,
            'total_quantity_dispatched' => 0,
            'total_cost_dispatched' => 0,
        ];
    }
}