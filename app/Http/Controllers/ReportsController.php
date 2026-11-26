<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\WarehouseProductStock;
use App\Models\Product;
use App\Models\ProductTotalMinimumStock;
use App\Models\WarehouseTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReportsController extends Controller
{
    /**
     * ReportsController constructor.
     * Apply authentication middleware.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Helper function to build invoice queries.
     *
     * @param string $model
     * @param string|null $warehouseId
     * @param string $startDate
     * @param string $endDate
     * @param array $groupBy
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function buildInvoiceQuery($model, $warehouseId, $startDate, $endDate, $groupBy)
    {
        $query = $model::whereBetween('invoice_date', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay()
        ]);

        if (!empty($warehouseId)) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->groupBy($groupBy);
    }

    /**
     * Display minimum stock report view.
     *
     * @return \Illuminate\View\View
     */
    public function minimumStock()
    {
        $warehouses = Auth::user()->warehouses;
        return view('reports.minimum_stock', compact('warehouses'));
    }

    /**
     * Update minimum stock for products in a warehouse.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateMinimumStock(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'stocks' => 'required|array',
            'stocks.*.minimum_stock' => 'required|integer|min:0',
        ]);

        foreach ($request->stocks as $productId => $data) {
            WarehouseProductStock::updateOrCreate(
                ['warehouse_id' => $request->warehouse_id, 'product_id' => $productId],
                ['minimum_stock' => $data['minimum_stock']]
            );
        }

        return redirect()->back()->with('success', 'تم تحديث الحد الأدنى للمخزون بنجاح!');
    }

    /**
     * Fetch warehouse stocks data.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWarehouseStocks(Request $request)
    {
        $stocks = WarehouseProductStock::with(['product' => function ($query) {
            $query->select('id', 'name');
        }])
            ->where('warehouse_id', $request->warehouse_id)
            ->select('id', 'warehouse_id', 'product_id', 'stock', 'minimum_stock')
            ->get();

        return response()->json($stocks);
    }

    /**
     * Display stock alerts report.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function stockAlerts(Request $request)
    {
        $warehouseId = $request->query('warehouse_id');
        $alertType = $request->query('alert_type', 'per_warehouse');

        Log::info("Stock Alerts Request: ", ['warehouse_id' => $warehouseId, 'alert_type' => $alertType]);

        $warehouses = Auth::user()->warehouses;
        $alerts = [];

        if ($alertType === 'per_warehouse') {
            $query = WarehouseProductStock::with(['product' => function ($query) {
                $query->select('id', 'name');
            }, 'warehouse' => function ($query) {
                $query->select('id', 'name');
            }])
                ->where(function ($q) {
                    $q->where('stock', '<=', DB::raw('minimum_stock'))
                        ->orWhere('stock', 0);
                })
                ->where('minimum_stock', '>', 0.000)
                ->select('id', 'warehouse_id', 'product_id', 'stock', 'minimum_stock');

            if (!empty($warehouseId)) {
                $query->where('warehouse_id', $warehouseId);
            }

            $alerts = $query->get();
        } else {
            $query = WarehouseProductStock::join('product_total_minimum_stocks', 'warehouse_product_stocks.product_id', '=', 'product_total_minimum_stocks.product_id')
                ->select('warehouse_product_stocks.product_id')
                ->groupBy('warehouse_product_stocks.product_id')
                ->havingRaw('SUM(warehouse_product_stocks.stock) <= MAX(product_total_minimum_stocks.total_minimum_stock)');

            if (!empty($warehouseId)) {
                $query->where('warehouse_product_stocks.warehouse_id', $warehouseId);
            }

            $productIds = $query->pluck('warehouse_product_stocks.product_id')->toArray();

            foreach ($productIds as $productId) {
                $stocks = WarehouseProductStock::with(['product' => function ($query) {
                    $query->select('id', 'name');
                }, 'warehouse' => function ($query) {
                    $query->select('id', 'name');
                }])
                    ->where('product_id', $productId)
                    ->select('id', 'warehouse_id', 'product_id', 'stock', 'minimum_stock')
                    ->get();

                $totalStock = $stocks->sum(DB::raw('CAST(stock AS DECIMAL(15,3))'));
                $totalMinimumStock = ProductTotalMinimumStock::where('product_id', $productId)->value('total_minimum_stock') ?? 0;

                $alerts[$productId] = [
                    'total_stock' => $totalStock,
                    'total_minimum_stock' => $totalMinimumStock,
                    'stocks' => $stocks
                ];
            }
        }

        Log::info("Number of alerts retrieved: " . count($alerts));

        $selectedWarehouse = $warehouseId;
        return view('reports.stock_alerts', compact('alerts', 'warehouses', 'selectedWarehouse', 'alertType'));
    }

    /**
     * Display total minimum stock report.
     *
     * @return \Illuminate\View\View
     */
    public function totalMinimumStock()
    {
        $products = Product::with(['warehouseStocks' => function ($query) {
            $query->select('product_id', 'stock');
        }, 'totalMinimumStock' => function ($query) {
            $query->select('product_id', 'total_minimum_stock');
        }])
            ->select('id', 'name')
            ->get()
            ->map(function ($product) {
                $product->total_stock = $product->warehouseStocks->sum(DB::raw('CAST(stock AS DECIMAL(15,3))'));
                $product->total_minimum_stock = $product->totalMinimumStock->total_minimum_stock ?? 0;
                return $product;
            });

        return view('reports.total_minimum_stock', compact('products'));
    }

    /**
     * Update total minimum stock for products.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateTotalMinimumStock(Request $request)
    {
        $request->validate([
            'products' => 'required|array',
            'products.*.total_minimum_stock' => 'required|integer|min:0',
        ]);

        foreach ($request->products as $productId => $data) {
            ProductTotalMinimumStock::updateOrCreate(
                ['product_id' => $productId],
                [
                    'total_minimum_stock' => $data['total_minimum_stock'],
                    'updated_by' => Auth::id(),
                    'created_by' => Auth::id(),
                ]
            );
        }

        return redirect()->back()->with('success', 'تم تحديث الحد الأدنى الإجمالي بنجاح!');
    }

    /**
     * Fetch warehouse details for a product.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWarehouseDetails(Request $request)
    {
        $productId = $request->query('product_id');

        $stocks = WarehouseProductStock::with(['warehouse' => function ($query) {
            $query->select('id', 'name');
        }])
            ->where('product_id', $productId)
            ->select('id', 'warehouse_id', 'product_id', 'stock', 'minimum_stock')
            ->get()
            ->map(function ($stock) {
                return [
                    'warehouse' => ['name' => $stock->warehouse->name],
                    'stock' => $stock->stock,
                    'minimum_stock' => $stock->minimum_stock
                ];
            });

        return response()->json(['warehouseStocks' => $stocks]);
    }

    /**
     * Display stock report view.
     *
     * @return \Illuminate\View\View
     */
    public function stockReport()
    {
        $user = Auth::user();
        $canViewCost = $user->hasPermission('عرض التكلفة');

        $warehouses = $user->warehouses()
            ->with(['products' => function ($query) {
                $query->where('stock', '>', 0.000)
                    ->select('id', 'warehouse_id', 'product_id', 'stock')
                    ->with(['product' => function ($q) {
                        $q->select('id', 'name', 'purchase_price', 'price');
                    }]);
            }])
            ->select('warehouses.id', 'warehouses.name')

            ->get()
            ->sortByDesc(function ($warehouse) use ($canViewCost) {
                if ($canViewCost) {
                    return $warehouse->products->sum(function ($stock) {
                        return $stock->stock * $stock->product->purchase_price;
                    });
                }
                return $warehouse->products->sum(DB::raw('CAST(stock AS DECIMAL(15,3))'));
            });

        $inTransitTransfersCount = WarehouseTransfer::where('status', 'in_transit')->count();

        return view('reports.stock_report', compact('warehouses', 'canViewCost', 'inTransitTransfersCount'));
    }


/**
 * Fetch stock data for a warehouse or all warehouses.
 *
 * @param Request $request
 * @return \Illuminate\Http\JsonResponse
 */
public function fetchStockData(Request $request)
{
    $warehouseId = $request->input('warehouse_id');

    if ($warehouseId) {
        $warehouse = Warehouse::findOrFail($warehouseId);

        $stocks = WarehouseProductStock::where('warehouse_id', $warehouseId)
            ->where('stock', '>', 0.000)
            ->with(['product' => function ($query) {
                $query->select('id', 'name', 'purchase_price'); // تم إزالة price
            }])
            ->select('id', 'warehouse_id', 'product_id', 'stock')
            ->get()
            ->map(function ($stock) {
                if (!$stock->product) return null;
                return [
                    'product_name' => $stock->product->name,
                    'quantity' => $stock->stock,
                    'purchase_price' => $stock->product->purchase_price ?? 0,
                    'total_cost' => $stock->stock * ($stock->product->purchase_price ?? 0),
                ];
            })
            ->filter()
            ->sortByDesc('total_cost')
            ->values();

        $totalCost = $stocks->sum('total_cost');

        $data = [
            'warehouse_name' => $warehouse->name,
            'products' => $stocks,
            'total_cost' => $totalCost,
        ];
    } else {
        $stocks = WarehouseProductStock::where('stock', '>', 0.000)
            ->with(['product' => function ($query) {
                $query->select('id', 'name', 'purchase_price'); // تم إزالة price
            }])
            ->select('id', 'warehouse_id', 'product_id', 'stock')
            ->get()
            ->groupBy('product_id')
            ->map(function ($group) {
                $product = $group->first()->product;
                // استخدام sum مباشرة بدون DB::raw
                $totalQuantity = $group->sum('stock');
                return [
                    'product_name' => $product->name,
                    'quantity' => $totalQuantity,
                    'purchase_price' => $product->purchase_price,
                    'total_cost' => $totalQuantity * $product->purchase_price,
                ];
            })
            ->sortByDesc('total_cost')
            ->values();

        $totalCost = $stocks->sum('total_cost');

        $data = [
            'warehouse_name' => 'كل المخازن',
            'products' => $stocks,
            'total_cost' => $totalCost,
        ];
    }

    return response()->json($data);
}






}
