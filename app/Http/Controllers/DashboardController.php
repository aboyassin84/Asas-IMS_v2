<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\WarehouseProductStock;
use App\Models\WarehouseTransfer;
use App\Models\CustodyHolder;
use App\Models\ProjectRequirement;
use App\Models\ProductTotalMinimumStock;
use App\Models\ProjectUnit;
use App\Models\Warehouse;
use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use App\Models\GoodsReceipt;
use App\Models\ProjectDispatch;
use App\Models\ProjectDispatchReturn;
use App\Models\ProjectMultiDispatch;
use App\Models\Supplier;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display stock dashboard view with key metrics.
     *
     * @return \Illuminate\View\View
     */
    public function Dashboard(Request $request)
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();
        $userWarehouses = Auth::user()->warehouses->pluck('id')->toArray();

        // =============================================
        // 1. الفلاتر
        // =============================================
        $selectedWarehouse = $request->input('warehouse_id');
        $selectedMonth = $request->input('month', now()->format('m'));
        $selectedYear = $request->input('year', now()->format('Y'));

        // قائمة الأشهر
        $months = [
            '01' => 'يناير',
            '02' => 'فبراير',
            '03' => 'مارس',
            '04' => 'أبريل',
            '05' => 'مايو',
            '06' => 'يونيو',
            '07' => 'يوليو',
            '08' => 'أغسطس',
            '09' => 'سبتمبر',
            '10' => 'أكتوبر',
            '11' => 'نوفمبر',
            '12' => 'ديسمبر'
        ];

        // قائمة السنوات (آخر 5 سنوات)
        $years = [];
        for ($i = 0; $i < 5; $i++) {
            $year = now()->year - $i;
            $years[$year] = $year;
        }

        // =============================================
        // 2. المخازن
        // =============================================
        $warehouses = Warehouse::whereIn('id', $userWarehouses)->get();
        $totalWarehouses = $warehouses->count();

        // =============================================
        // 3. مؤشرات المشتريات
        // =============================================
        
        $pendingPurchaseRequests = PurchaseRequest::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->whereIn('status', ['pending', 'approved'])
            ->count();

        $pendingPurchaseOrders = PurchaseOrder::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->whereIn('status', ['approved', 'partially_received'])
            ->count();

        $totalPurchaseOrdersMonth = PurchaseOrder::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', $selectedMonth)
            ->count();

        // =============================================
        // 4. مؤشرات الاستلام
        // =============================================
        
        $totalReceiptsMonth = GoodsReceipt::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->where('status', 'completed')
            ->whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', $selectedMonth)
            ->count();

        // =============================================
        // 5. مؤشرات الصرف
        // =============================================
        
        $regularDispatchesMonth = ProjectDispatch::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', $selectedMonth)
            ->count();

        $multiDispatchesMonth = ProjectMultiDispatch::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', $selectedMonth)
            ->count();

        $totalDispatchesMonth = $regularDispatchesMonth + $multiDispatchesMonth;

        $returnsMonth = ProjectDispatchReturn::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->whereYear('created_at', $selectedYear)
            ->whereMonth('created_at', $selectedMonth)
            ->count();

        // =============================================
        // 6. مؤشرات المخزون
        // =============================================
        
        $totalProducts = Product::where('deleted_at', null)
            ->where('is_active', 1)
            ->where('type', 'is_normal')
            ->count();

        // إجمالي قيمة المخزون
        $totalStockValue = WarehouseProductStock::whereIn('warehouse_id', $userWarehouses)
            ->when($selectedWarehouse, function ($query) use ($selectedWarehouse) {
                return $query->where('warehouse_id', $selectedWarehouse);
            })
            ->join('products', 'warehouse_product_stocks.product_id', '=', 'products.id')
            ->sum(DB::raw('warehouse_product_stocks.stock * products.purchase_price'));

        // =============================================
        // 7. مؤشرات الفئات والموردين (المطلوب إضافتها)
        // =============================================
        
        // عدد الفئات النشطة
        $totalCategories = Category::where('deleted_at', null)->count();
        
        // عدد الموردين النشطين
        $totalSuppliers = Supplier::count();

// =============================================
// 8. مؤشرات العهد
// =============================================

// عدد المتعهدين الذين لديهم عهد نشطة (غير مرتجعة بالكامل)
if (!empty($userWarehouses)) {
    $activeCustodies = CustodyHolder::query()
        ->whereHas('custodies', function ($query) use ($userWarehouses) {
            $query->whereIn('warehouse_id', $userWarehouses)
                ->whereHas('items', function ($items) {
                    $items->whereRaw('(quantity - returned_qty - damaged_qty - transferred_qty) > 0.0001');
                });
        })
        ->count();
} else {
    $activeCustodies = 0;
}

        // =============================================
        // 9. الرواكد (الأصناف الخاملة 90 يوم)
        // =============================================
        
        $dormantProducts = $this->getDormantProducts($userWarehouses, $selectedWarehouse, 90, null);
        $dormantCount = $dormantProducts->count();

        $dormantDetails = [];
        foreach ($dormantProducts as $product) {
            $warehouseKey = $product->warehouse_name ?? 'بدون مخزن';
            if (!isset($dormantDetails[$warehouseKey])) {
                $dormantDetails[$warehouseKey] = [
                    'count' => 0,
                    'products' => []
                ];
            }
            $dormantDetails[$warehouseKey]['count']++;
            $dormantDetails[$warehouseKey]['products'][] = $product->product_name;
        }

        // =============================================
        // 10. أحدث الأنشطة
        // =============================================
        
        $recentActivities = $this->getRecentActivities($userWarehouses, $selectedWarehouse);

        // =============================================
        // 11. إحصائيات المخازن (لكل مخزن)
        // =============================================
        
        $warehouseStats = collect();
        foreach ($userWarehouses as $whId) {
            $warehouse = Warehouse::find($whId);
            if ($warehouse) {
                $totalProductsInWarehouse = WarehouseProductStock::where('warehouse_id', $whId)
                    ->where('stock', '>', 0)
                    ->count();
                
                $receiptsCount = GoodsReceipt::where('warehouse_id', $whId)
                    ->where('status', 'completed')
                    ->count();
                
                $dispatchesCount = ProjectDispatch::where('warehouse_id', $whId)->count();
                $multiDispatchesCount = ProjectMultiDispatch::where('warehouse_id', $whId)->count();
                $returnsCount = ProjectDispatchReturn::where('warehouse_id', $whId)->count();
                
                $warehouseStats->push((object) [
                    'id' => $whId,
                    'name' => $warehouse->name,
                    'total_products' => $totalProductsInWarehouse,
                    'receipts_count' => $receiptsCount,
                    'dispatches_count' => $dispatchesCount + $multiDispatchesCount,
                    'returns_count' => $returnsCount,
                ]);
            }
        }

        return view('dashboard', compact(
            'warehouses',
            'totalWarehouses',
            'totalProducts',
            'totalStockValue',
            'pendingPurchaseRequests',
            'pendingPurchaseOrders',
            'totalPurchaseOrdersMonth',
            'totalReceiptsMonth',
            'totalDispatchesMonth',
            'returnsMonth',
            'totalSuppliers',
            'totalCategories',
            'activeCustodies',
            'dormantCount',
            'dormantDetails',
            'dormantProducts',
            'recentActivities',
            'warehouseStats',
            'months',
            'years',
            'selectedWarehouse',
            'selectedMonth',
            'selectedYear'
        ));
    }
    
    /**
 * الحصول على الأصناف الراكدة (حسب عدد الأيام المحدد)
 * كل صنف يعرض بالمخزن الذي يوجد فيه الرصيد الفعلي
 *
 * @param array $userWarehouses
 * @param int|null $warehouseFilter
 * @param int $minDays
 * @param string|null $search
 * @return \Illuminate\Support\Collection
 */
private function getDormantProducts($userWarehouses = [], $warehouseFilter = null, $minDays = 90, $search = null)
{
    $createdThreshold = now()->subDays($minDays);

    $warehouses = Warehouse::whereIn('id', $userWarehouses)
        ->when($warehouseFilter, function ($query) use ($warehouseFilter) {
            return $query->where('id', $warehouseFilter);
        })
        ->get();

    if ($warehouses->isEmpty()) {
        return collect();
    }

    $dormantProducts = collect();

    foreach ($warehouses as $warehouse) {
        $stocks = WarehouseProductStock::where('warehouse_id', $warehouse->id)
            ->where('stock', '>', 0)
            ->with(['product' => function($query) use ($search) {
                $query->where('deleted_at', null)
                    ->where('is_active', 1)
                    ->where('type', 'is_normal');
                
                if ($search) {
                    $query->where('name', 'like', '%' . $search . '%');
                }
            }])
            ->get();

        foreach ($stocks as $stock) {
            $product = $stock->product;
            
            if (!$product) {
                continue;
            }

            if ($product->created_at > $createdThreshold) {
                continue;
            }

            $lastMovement = StockMovement::where('product_id', $product->id)
                ->where('warehouse_id', $warehouse->id)
                ->orderBy('movement_date', 'desc')
                ->first();

            $lastMovementDate = $lastMovement ? $lastMovement->movement_date : $product->created_at;
            $daysInactive = now()->diffInDays($lastMovementDate);

            if ($daysInactive >= $minDays) {
                $barcode = null;
                try {
                    if ($product->barcodes) {
                        if (is_string($product->barcodes)) {
                            $barcodes = json_decode($product->barcodes, true);
                            $barcode = is_array($barcodes) ? ($barcodes[0] ?? null) : null;
                        } elseif (is_array($product->barcodes)) {
                            $barcode = $product->barcodes[0] ?? null;
                        }
                    }
                } catch (\Exception $e) {
                    $barcode = null;
                }

                $dormantProducts->push((object) [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_created_at' => $product->created_at,
                    'product_barcode' => $barcode,
                    'last_movement_date' => $lastMovementDate,
                    'days_inactive' => $daysInactive,
                    'warehouse_name' => $warehouse->name,
                    'warehouse_id' => $warehouse->id,
                    'total_stock' => $stock->stock,
                ]);
            }
        }
    }

    return $dormantProducts->sortByDesc('days_inactive')->values();
}
/**
 * جلب أحدث الأنشطة
 *
 * @param array $userWarehouses
 * @param int|null $warehouseFilter
 * @return \Illuminate\Support\Collection
 */
private function getRecentActivities($userWarehouses = [], $warehouseFilter = null)
{
    $activities = collect();

    // 1. أحدث أوامر التوريد
    $orders = PurchaseOrder::with(['warehouse', 'supplier'])
        ->whereIn('warehouse_id', $userWarehouses)
        ->when($warehouseFilter, function ($query) use ($warehouseFilter) {
            return $query->where('warehouse_id', $warehouseFilter);
        })
        ->latest()
        ->limit(5)
        ->get()
        ->map(function($order) {
            return (object) [
                'type' => 'purchase_order',
                'title' => 'أمر توريد #' . $order->order_number,
                'subtitle' => 'المورد: ' . ($order->supplier->name ?? 'غير محدد'),
                'warehouse' => $order->warehouse->name ?? 'بدون مخزن',
                'date' => $order->created_at,
                'status' => $order->status,
                'icon' => 'fas fa-cart-plus',
                'color' => 'primary'
            ];
        });

    // 2. أحدث إذونات الاستلام
    $receipts = GoodsReceipt::with(['warehouse', 'supplier'])
        ->whereIn('warehouse_id', $userWarehouses)
        ->when($warehouseFilter, function ($query) use ($warehouseFilter) {
            return $query->where('warehouse_id', $warehouseFilter);
        })
        ->where('status', 'completed')
        ->latest()
        ->limit(5)
        ->get()
        ->map(function($receipt) {
            return (object) [
                'type' => 'receipt',
                'title' => 'إذن استلام #' . $receipt->receipt_number,
                'subtitle' => 'المورد: ' . ($receipt->supplier->name ?? 'غير محدد'),
                'warehouse' => $receipt->warehouse->name ?? 'بدون مخزن',
                'date' => $receipt->created_at,
                'status' => 'completed',
                'icon' => 'fas fa-box-seam',
                'color' => 'success'
            ];
        });

    // 3. أحدث إذونات الصرف
    $dispatches = ProjectDispatch::with(['warehouse'])
        ->whereIn('warehouse_id', $userWarehouses)
        ->when($warehouseFilter, function ($query) use ($warehouseFilter) {
            return $query->where('warehouse_id', $warehouseFilter);
        })
        ->latest()
        ->limit(5)
        ->get()
        ->map(function($dispatch) {
            // استخدام contractor_name إذا كان موجوداً، وإلا استخدام اسم المشروع من الحقول المتاحة
            $subtitle = $dispatch->contractor_name ?? 'صرف مخزني';
            
            // إذا كان هناك مشروع مرتبط، يمكن إضافة رقمه
            if ($dispatch->project_id) {
                $subtitle .= ' (مشروع #' . $dispatch->project_id . ')';
            }
            
            return (object) [
                'type' => 'dispatch',
                'title' => 'إذن صرف #' . $dispatch->dispatch_number,
                'subtitle' => $subtitle,
                'warehouse' => $dispatch->warehouse->name ?? 'بدون مخزن',
                'date' => $dispatch->created_at,
                'status' => $dispatch->status,
                'icon' => 'fas fa-truck',
                'color' => 'warning'
            ];
        });

    // 4. أحدث مرتجعات الصرف
    $returns = ProjectDispatchReturn::with(['warehouse'])
        ->whereIn('warehouse_id', $userWarehouses)
        ->when($warehouseFilter, function ($query) use ($warehouseFilter) {
            return $query->where('warehouse_id', $warehouseFilter);
        })
        ->latest()
        ->limit(5)
        ->get()
        ->map(function($return) {
            return (object) [
                'type' => 'return',
                'title' => 'مرتجع صرف #' . $return->return_number,
                'subtitle' => '',
                'warehouse' => $return->warehouse->name ?? 'بدون مخزن',
                'date' => $return->created_at,
                'status' => $return->status,
                'icon' => 'fas fa-undo-alt',
                'color' => 'info'
            ];
        });

    // 5. أحدث تحويلات المخازن (إذا كان النموذج موجوداً)
    if (class_exists('App\Models\WarehouseTransfer')) {
        $transfers = WarehouseTransfer::with(['fromWarehouse', 'toWarehouse'])
            ->where(function($query) use ($userWarehouses) {
                $query->whereIn('from_warehouse_id', $userWarehouses)
                      ->orWhereIn('to_warehouse_id', $userWarehouses);
            })
            ->when($warehouseFilter, function ($query) use ($warehouseFilter) {
                return $query->where(function($q) use ($warehouseFilter) {
                    $q->where('from_warehouse_id', $warehouseFilter)
                      ->orWhere('to_warehouse_id', $warehouseFilter);
                });
            })
            ->latest()
            ->limit(3)
            ->get()
            ->map(function($transfer) {
                $warehouseName = 'تحويل';
                if ($transfer->fromWarehouse && $transfer->toWarehouse) {
                    $warehouseName = $transfer->fromWarehouse->name . ' → ' . $transfer->toWarehouse->name;
                }
                return (object) [
                    'type' => 'transfer',
                    'title' => 'تحويل مخزني #' . $transfer->transfer_number,
                    'subtitle' => $transfer->notes ?? 'تحويل بين المخازن',
                    'warehouse' => $warehouseName,
                    'date' => $transfer->created_at,
                    'status' => $transfer->status,
                    'icon' => 'fas fa-exchange-alt',
                    'color' => 'purple'
                ];
            });
    } else {
        $transfers = collect();
    }

    // دمج جميع الأنشطة
    $activities = $orders->merge($receipts)->merge($dispatches)->merge($returns)->merge($transfers)
        ->sortByDesc('date')
        ->take(20)
        ->values();

    return $activities;
}

/**
 * عرض تقرير الأصناف الراكدة
 * كل صنف يعرض بالمخزن الذي يوجد فيه الرصيد الفعلي
 *
 * @param Request $request
 * @return \Illuminate\View\View
 */
public function dormantReport(Request $request)
{
    $userWarehouses = Auth::user()->warehouses->pluck('id')->toArray();
    $minDays = $request->input('min_days', 90);
    $warehouseFilter = $request->input('warehouse_id');
    $search = $request->input('search');
    $sortBy = $request->input('sort_by', 'days_desc');

    // استخدام الدالة المعدلة للحصول على الرواكد مع المخزن الصحيح
    $dormantProducts = $this->getDormantProducts(
        $userWarehouses, 
        $warehouseFilter, 
        $minDays, 
        $search
    );

    // ترتيب النتائج
    switch ($sortBy) {
        case 'days_asc':
            $dormantProducts = $dormantProducts->sortBy('days_inactive');
            break;
        case 'name':
            $dormantProducts = $dormantProducts->sortBy('product_name');
            break;
        case 'quantity':
            $dormantProducts = $dormantProducts->sortByDesc('total_stock');
            break;
        default:
            $dormantProducts = $dormantProducts->sortByDesc('days_inactive');
            break;
    }

    $dormantProducts = $dormantProducts->values();

    // جلب المخازن للفلتر
    $warehouses = Warehouse::whereIn('id', $userWarehouses)->get();

    return view('reports.dormant_products', compact(
        'dormantProducts',
        'warehouses',
        'minDays',
        'warehouseFilter',
        'search',
        'sortBy'
    ));
}

   /**
 * تصدير تقرير الأصناف الراكدة إلى CSV
 *
 * @param Request $request
 * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
 */
public function exportDormant(Request $request)
{
    $userWarehouses = Auth::user()->warehouses->pluck('id')->toArray();
    $minDays = $request->input('min_days', 90);
    $warehouseFilter = $request->input('warehouse_id');
    $search = $request->input('search');

    // استخدام الدالة المعدلة للحصول على الرواكد مع المخزن الصحيح
    $dormantProducts = $this->getDormantProducts(
        $userWarehouses,
        $warehouseFilter,
        $minDays,
        $search
    );

    if ($dormantProducts->isEmpty()) {
        $filename = 'تقرير_الرواكد_' . Carbon::now()->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fprintf($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['رقم الصنف', 'اسم الصنف', 'الباركود', 'المخزن', 'إجمالي الرصيد', 'آخر حركة', 'عدد الأيام بدون حركة', 'تاريخ الإنشاء']);
            fputcsv($handle, ['لا توجد أصناف راكدة']);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    $dormantProducts = $dormantProducts->sortByDesc('days_inactive')->values();

    $filename = 'تقرير_الرواكد_' . Carbon::now()->format('Y-m-d') . '.csv';
    $headers = [
        'Content-Type' => 'text/csv; charset=utf-8',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
    ];

    $callback = function () use ($dormantProducts) {
        $handle = fopen('php://output', 'w');
        
        fprintf($handle, "\xEF\xBB\xBF");
        
        fputcsv($handle, [
            'رقم الصنف',
            'اسم الصنف',
            'الباركود',
            'المخزن',
            'إجمالي الرصيد',
            'آخر حركة',
            'عدد الأيام بدون حركة',
            'تاريخ الإنشاء'
        ]);

        foreach ($dormantProducts as $product) {
            fputcsv($handle, [
                $product->product_id,
                $product->product_name,
                $product->product_barcode ?? '—',
                $product->warehouse_name,
                number_format($product->total_stock, 2),
                $product->last_movement_date ? Carbon::parse($product->last_movement_date)->format('Y-m-d') : '—',
                $product->days_inactive,
                Carbon::parse($product->product_created_at)->format('Y-m-d')
            ]);
        }

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
}
}