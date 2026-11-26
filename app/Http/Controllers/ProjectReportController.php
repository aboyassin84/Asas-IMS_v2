<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\Warehouse;
use App\Models\Category;
use App\Models\ProjectUnitTransfer;
use App\Services\StockCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

class ProjectReportController extends Controller
{
    protected $stockService;
    
    public function __construct(StockCalculationService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    /**
     * عرض صفحة اختيار الصنف
     */
    public function index()
    {
        $products = Product::select('id', 'name', 'unit', 'barcodes')
            ->orderBy('name')
            ->get()
            ->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'barcodes' => $product->barcodes
                ];
            });

        return view('reports.project_stocks.index', compact('products'));
    }
   
    /**
     * جلب قائمة المنتجات للـ Ajax
     */
    public function getProductsList()
    {
        try {
            $products = Product::select('id', 'name', 'unit', 'barcodes')
                ->orderBy('name')
                ->get()
                ->map(function($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'unit' => $product->unit,
                        'barcodes' => $product->barcodes
                    ];
                });

            return response()->json([
                'success' => true,
                'products' => $products
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getProductsList', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب قائمة المنتجات'
            ], 500);
        }
    }

    /**
     * جلب بيانات توزيعات الصنف
     */
    public function getProductDistributions($productId)
    {
        try {
            $product = Product::findOrFail($productId);
            
            // 🔴 استخدام السيرفيس الجديد
            $distributions = $this->stockService->getProductDistributions($productId);
            
            // جلب الإجماليات
            $totals = $this->stockService->calculateUnitTotals($distributions);
            
            // جلب أول باركود
            $firstBarcode = $this->getFirstBarcode($product);
            
            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'barcodes' => $firstBarcode
                ],
                'distributions' => $distributions,
                'totals' => $totals
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in getProductDistributions', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب البيانات'
            ], 500);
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
 * عرض صفحة تقرير الوحدة
 */

/**
 * عرض صفحة تقرير الوحدة
 */
public function unitIndex(Request $request)
{
    $user = auth()->user();
    $userWarehouseIds = $user->warehouses->pluck('id');
    
    $projects = Warehouse::whereIn('id', $userWarehouseIds)
        ->where('is_active', 1)
        ->orderBy('name')
        ->get();
    
    $selectedProjectId = $request->get('project_id');
    if ($selectedProjectId && !$userWarehouseIds->contains((int) $selectedProjectId)) {
        $selectedProjectId = null;
    }
    
    $units = collect();
    if ($selectedProjectId) {
        $units = ProjectUnit::with('warehouse')
            ->whereIn('warehouse_id', $userWarehouseIds)
            ->where('warehouse_id', $selectedProjectId)
            ->orderBy('unit_name')
            ->get();
    }

    return view('reports.project_stocks.report', compact('projects', 'units', 'selectedProjectId'));
}

    /**
     * جلب قائمة الوحدات للـ Ajax
     */
    public function getUnitsList()
    {
        try {
            $userWarehouses = auth()->user()->warehouses->pluck('id');
            
            $units = ProjectUnit::whereIn('warehouse_id', $userWarehouses)
                ->with('warehouse')
                ->orderBy('unit_name')
                ->get()
                ->map(function($unit) {
                    return [
                        'id' => $unit->id,
                        'unit_name' => $unit->unit_name,
                        'project_name' => $unit->warehouse->name ?? 'غير محدد',
                        'full_name' => $unit->unit_name . ' - ' . ($unit->warehouse->name ?? '')
                    ];
                });

            return response()->json([
                'success' => true,
                'units' => $units
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getUnitsList', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'حدث خطأ'], 500);
        }
    }



// لكن المشكلة ليست في الفيو بل في الكنترولر. دعني أعدل الكنترولر:

public function getUnitProducts($unitId)
{
    try {
        $unit = ProjectUnit::with('warehouse')->findOrFail($unitId);
        
        // التحقق من الصلاحية
        if (!auth()->user()->warehouses->pluck('id')->contains($unit->warehouse_id)) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بالوصول لهذه الوحدة'
            ], 403);
        }
        
        // استخدام السيرفيس الجديد المحسن
        $products = $this->stockService->getUnitProducts($unitId);
        
        // جلب الإجماليات
        $totals = $this->stockService->calculateUnitTotals($products);
        
        // 🔴 الحصول على معلومات التحويلات
        $transferInfo = $this->getTransferInfo($unitId);
        
        \Log::info('Unit Products Data from Updated Service', [
            'unit_id' => $unitId,
            'products_count' => count($products),
            'transferred_only_count' => count(array_filter($products, fn($p) => $p['is_transferred_only'] ?? false)),
            'transfer_info' => $transferInfo
        ]);
        
        return response()->json([
            'success' => true,
            'unit' => [
                'id' => $unit->id,
                'unit_name' => $unit->unit_name ?? '',
                'project_name' => $unit->warehouse->name ?? 'غير محدد',
                'full_name' => ($unit->unit_name ?? '') . ' - ' . ($unit->warehouse->name ?? '')
            ],
            'products' => $products ?? [],
            'totals' => $totals ?? [],
            'transfer_info' => $transferInfo
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error in getUnitProducts', [
            'unit_id' => $unitId,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ في جلب البيانات',
            'error' => $e->getMessage()
        ], 500);
    }
}

/**
 * 🔴 الحصول على معلومات التحويلات
 */
private function getTransferInfo($unitId)
{
    try {
        // الوحدات التي تم التحويل منها إلى هذه الوحدة
        $receivedFrom = DB::table('project_unit_transfers as put')
            ->join('project_unit_transfer_items as puti', 'put.id', '=', 'puti.transfer_id')
            ->join('project_units as pu', 'put.from_project_unit_id', '=', 'pu.id')
            ->where('puti.to_project_unit_id', $unitId)
            ->select('pu.id', 'pu.unit_name as name')
            ->distinct()
            ->get()
            ->map(function($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name
                ];
            })
            ->toArray();
            
        // الوحدات التي تم التحويل إليها من هذه الوحدة
        $sentTo = DB::table('project_unit_transfers as put')
            ->join('project_unit_transfer_items as puti', 'put.id', '=', 'puti.transfer_id')
            ->join('project_units as pu', 'puti.to_project_unit_id', '=', 'pu.id')
            ->where('put.from_project_unit_id', $unitId)
            ->select('pu.id', 'pu.unit_name as name')
            ->distinct()
            ->get()
            ->map(function($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name
                ];
            })
            ->toArray();
            
        \Log::info('Transfer Info for unit', [
            'unit_id' => $unitId,
            'received_from_count' => count($receivedFrom),
            'sent_to_count' => count($sentTo)
        ]);
            
        return [
            'received_from' => $receivedFrom,
            'sent_to' => $sentTo
        ];
        
    } catch (\Exception $e) {
        \Log::error('Error in getTransferInfo', ['error' => $e->getMessage()]);
        return ['received_from' => [], 'sent_to' => []];
    }
}
/**
 * 🔴 الحصول على المنتجات التي تم تحويلها فقط (بدون أنشطة أخرى)
 */
private function getTransferredOnlyProducts($unitId)
{
    try {
        // جلب المنتجات التي تم تحويلها إلى الوحدة فقط (بدون تخصيصات أو صرف)
        $transferredProducts = DB::table('project_unit_transfer_items as puti')
            ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
            ->join('products as p', 'put.product_id', '=', 'p.id')
            ->leftJoin('goods_receipt_allocations as gra', function($join) use ($unitId) {
                $join->on('gra.product_id', '=', 'put.product_id')
                    ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
                    ->where('pria.project_unit_id', $unitId);
            })
            ->leftJoin('project_dispatch_distributions as pdd', function($join) use ($unitId) {
                $join->on('pdd.product_id', '=', 'put.product_id')
                    ->where('pdd.project_unit_id', $unitId);
            })
            ->leftJoin('project_multi_dispatch_distributions as pmdd', function($join) use ($unitId) {
                $join->on('pmdd.product_id', '=', 'put.product_id')
                    ->where('pmdd.project_unit_id', $unitId);
            })
            ->where('puti.to_project_unit_id', $unitId)
            ->whereNull('gra.id') // بدون استلام
            ->whereNull('pdd.id') // بدون صرف عادي
            ->whereNull('pmdd.id') // بدون صرف مجمع
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.unit as product_unit',
                'p.barcodes',
                DB::raw('0 as requested'),
                DB::raw('0 as allocated'),
                DB::raw('0 as dispatched'),
                DB::raw('0 as returned'),
                DB::raw('SUM(puti.quantity) as transferred_in'),
                DB::raw('0 as transferred_out'),
                DB::raw('SUM(puti.quantity) as available'),
                DB::raw('0 as receipt_percentage')
            )
            ->groupBy('p.id', 'p.name', 'p.unit', 'p.barcodes')
            ->get()
            ->map(function($item) {
                // جلب أول باركود
                $barcode = null;
                if ($item->barcodes) {
                    try {
                        $decoded = json_decode($item->barcodes, true);
                        if (is_array($decoded) && !empty($decoded)) {
                            $barcode = $decoded[0];
                        } else {
                            $barcode = $item->barcodes;
                        }
                    } catch (\Exception $e) {
                        $barcode = $item->barcodes;
                    }
                }
                
                return [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'product_unit' => $item->product_unit,
                    'barcode' => $barcode,
                    'requested' => floatval($item->requested),
                    'allocated' => floatval($item->allocated),
                    'dispatched' => floatval($item->dispatched),
                    'returned' => floatval($item->returned),
                    'transferred_in' => floatval($item->transferred_in),
                    'transferred_out' => floatval($item->transferred_out),
                    'available' => floatval($item->available),
                    'receipt_percentage' => floatval($item->receipt_percentage),
                    'can_return' => false,
                    'is_transferred_only' => true // 🔴 علامة أن المنتج تم تحويله فقط
                ];
            })
            ->toArray();
            
        \Log::info('Transferred only products', [
            'unit_id' => $unitId,
            'count' => count($transferredProducts),
            'products' => $transferredProducts
        ]);
        
        return $transferredProducts;
        
    } catch (\Exception $e) {
        \Log::error('Error in getTransferredOnlyProducts', [
            'error' => $e->getMessage()
        ]);
        return [];
    }
}


/**
 * عرض صفحة تقرير التحويلات مع فلتر
 */
public function simpleNetTransfers(Request $request)
{
    $user = auth()->user();
    
    // ✅ جلب المشاريع - طريقة مبسطة
    $userWarehouseIds = $user->warehouses->pluck('id');
    $projects = Warehouse::whereIn('id', $userWarehouseIds)
        ->where('is_active', 1)
        ->orderBy('name')
        ->get();
    
    $filters = [
        'project_id' => $request->get('project_id'),
        'unit_id' => $request->get('unit_id'),
        'date_from' => $request->get('date_from', Carbon::now()->subDays(30)->format('Y-m-d')),
        'date_to' => $request->get('date_to', Carbon::now()->format('Y-m-d'))
    ];
    if ($filters['project_id'] && !$userWarehouseIds->contains((int) $filters['project_id'])) {
        $filters['project_id'] = null;
    }
    
    $unitsQuery = ProjectUnit::with('warehouse')
        ->whereIn('warehouse_id', $userWarehouseIds)
        ->orderBy('unit_name');
    if ($filters['project_id']) {
        $unitsQuery->where('warehouse_id', $filters['project_id']);
    }
    $units = $unitsQuery->get();
    
    return view('reports.project_stocks.active_unit_transfers', compact('projects', 'units', 'filters'));
}
    
/**
 * جلب التحويلات مع الفلترة
 */
public function getSimpleNetTransfers(Request $request)
{
    try {
        $user = auth()->user();
        $userWarehouses = $user->warehouses->pluck('id')->toArray();
        
        // ✅ جلب الفلاتر
        $projectId = $request->get('project_id');
        $unitId = $request->get('unit_id');
        $dateFrom = $request->get('date_from', Carbon::now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->get('date_to', Carbon::now()->format('Y-m-d'));
        
        // ✅ بناء الاستعلام
        $transfersQuery = DB::table('project_unit_transfer_items as puti')
            ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
            ->join('products as p', 'put.product_id', '=', 'p.id')
            ->join('project_units as from_pu', 'put.from_project_unit_id', '=', 'from_pu.id')
            ->join('project_units as to_pu', 'puti.to_project_unit_id', '=', 'to_pu.id')
            ->leftJoin('warehouses as from_w', 'from_pu.warehouse_id', '=', 'from_w.id')
            ->leftJoin('warehouses as to_w', 'to_pu.warehouse_id', '=', 'to_w.id')
            ->select(
                'put.id',
                'put.product_id',
                'p.name as product_name',
                'p.unit as product_unit',
                'p.barcodes',
                'put.from_project_unit_id',
                'from_pu.unit_name as from_unit_name',
                'from_w.name as from_project_name',
                'puti.to_project_unit_id',
                'to_pu.unit_name as to_unit_name', 
                'to_w.name as to_project_name',
                'puti.quantity',
                'put.created_at',
                'put.notes'
            )
            ->whereBetween('put.created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
        
        // ✅ فلتر حسب المشروع
        if ($projectId) {
            $transfersQuery->where(function($q) use ($projectId) {
                $q->where('from_pu.warehouse_id', $projectId)
                  ->orWhere('to_pu.warehouse_id', $projectId);
            });
        } else {
            // إذا لم يتم تحديد مشروع، جلب فقط اللي المستخدم له صلاحية
            if (!empty($userWarehouses)) {
                $transfersQuery->where(function($q) use ($userWarehouses) {
                    $q->whereIn('from_pu.warehouse_id', $userWarehouses)
                      ->orWhereIn('to_pu.warehouse_id', $userWarehouses);
                });
            }
        }
        
        // ✅ فلتر حسب الوحدة
        if ($unitId) {
            $transfersQuery->where(function($q) use ($unitId) {
                $q->where('put.from_project_unit_id', $unitId)
                  ->orWhere('puti.to_project_unit_id', $unitId);
            });
        }
        
        $transfers = $transfersQuery->orderBy('put.created_at', 'desc')->get();
        
        $result = [];
        
        foreach ($transfers as $transfer) {
            // جلب أول باركود
            $barcode = null;
            if ($transfer->barcodes) {
                if (is_string($transfer->barcodes)) {
                    try {
                        $barcodes = json_decode($transfer->barcodes, true) ?? [];
                    } catch (\Exception $e) {
                        $barcodes = [$transfer->barcodes];
                    }
                } else {
                    $barcodes = $transfer->barcodes;
                }
                
                if (is_array($barcodes) && !empty($barcodes)) {
                    $barcode = $barcodes[0];
                } elseif (is_string($barcodes)) {
                    $barcode = $barcodes;
                }
            }
            
            $result[] = [
                'id' => $transfer->id,
                'product' => [
                    'name' => $transfer->product_name ?? 'غير معروف',
                    'unit' => $transfer->product_unit ?? 'وحدة',
                    'barcode' => $barcode
                ],
                'from_unit' => [
                    'id' => $transfer->from_project_unit_id,
                    'name' => $transfer->from_unit_name ?? 'غير معروف',
                    'project_name' => $transfer->from_project_name ?? 'غير محدد'
                ],
                'to_unit' => [
                    'id' => $transfer->to_project_unit_id,
                    'name' => $transfer->to_unit_name ?? 'غير معروف',
                    'project_name' => $transfer->to_project_name ?? 'غير محدد'
                ],
                'quantity' => floatval($transfer->quantity),
                'transfer_date' => Carbon::parse($transfer->created_at)->format('Y-m-d H:i'),
                'transfer_date_hijri' => Carbon::parse($transfer->created_at)->format('d/m/Y'),
                'notes' => $transfer->notes
            ];
        }
        
        return response()->json([
            'success' => true,
            'transfers' => $result,
            'count' => count($result),
            'filters' => [
                'project_id' => $projectId,
                'unit_id' => $unitId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error in getSimpleNetTransfers: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ في جلب البيانات: ' . $e->getMessage()
        ], 500);
    }
}
/**
 * تقرير حركة صنف معين (مع دعم الصرف المجمع والتحويلات الجديدة)
 * مع إضافة فلتر المشروع ثم الوحدة
 */
/**
 * تقرير حركة صنف معين (مع دعم الصرف المجمع والتحويلات الجديدة)
 * مع إضافة فلتر المشروع ثم الوحدة
 */
public function productMovement(Request $request, StockCalculationService $stockService)
{
    $user = auth()->user();
    $userWarehouses = $user->warehouses;
    $warehouseIds = $userWarehouses->pluck('id')->toArray();

    // ✅ جلب المشاريع (المخازن) - طريقة مبسطة
    $projects = Warehouse::whereIn('id', $warehouseIds)
        ->where('is_active', 1)
        ->orderBy('name')
        ->get();

    // ✅ جلب المتغيرات من الـ Request
    $productId = $request->get('product_id');
    $projectId = $request->get('project_id');
    $projectUnitId = $request->get('project_unit_id');
    $dateFrom = $request->get('date_from', Carbon::now()->subMonths(6)->format('Y-m-d'));
    $dateTo = $request->get('date_to', now()->format('Y-m-d'));

    // ✅ جلب الوحدات بناءً على المشروع المختار
    if ($projectId && !in_array((int) $projectId, array_map('intval', $warehouseIds), true)) {
        $projectId = null;
    }

    $projectUnitsQuery = ProjectUnit::with('warehouse')
        ->whereIn('warehouse_id', $warehouseIds)
        ->orderBy('unit_name');
    if ($projectId) {
        $projectUnitsQuery->where('warehouse_id', $projectId);
    }
    $projectUnits = $projectUnitsQuery->get();

    // ✅ جلب المنتجات للفلتر
    $products = Product::where('is_active', true)
        ->orderBy('name')
        ->get(['id', 'name', 'unit', 'barcodes']);

    // ✅ Log للتأكد
    \Log::info('productMovement data:', [
        'projects_count' => $projects->count(),
        'products_count' => $products->count(),
        'units_count' => $projectUnits->count(),
        'projectId' => $projectId,
        'productId' => $productId
    ]);

    // ✅ إذا لم يتم اختيار منتج
    if (!$productId) {
        $product = null;
        $movements = collect();
        return view('reports.project_stocks.product_movement', compact(
            'product',
            'movements',
            'projects',
            'projectUnits',
            'products',
            'projectId',
            'projectUnitId',
            'dateFrom',
            'dateTo'
        ))->with('error', 'اختر صنفًا لعرض حركته من القائمة أو الفلاتر أعلاه.');
    }

    $product = Product::findOrFail($productId);
    $movements = collect();

    // =============================================
    // 1. طلبات الشراء
    // =============================================
    $requests = DB::table('purchase_requests as pr')
        ->join('purchase_request_items as pri', 'pr.id', '=', 'pri.purchase_request_id')
        ->join('purchase_request_item_allocations as pria', 'pri.id', '=', 'pria.purchase_request_item_id')
        ->join('project_units as pu', 'pria.project_unit_id', '=', 'pu.id')
        ->selectRaw("
            pr.request_date as movement_date,
            'طلب شراء' as movement_type,
            pr.request_number as reference,
            pria.quantity as quantity,
            pu.unit_name,
            pu.id as unit_id,
            NULL as notes,
            'request' as source
        ")
        ->where('pri.product_id', $productId)
        ->whereBetween('pr.request_date', [$dateFrom, $dateTo]);

    if ($projectUnitId) {
        $requests->where('pria.project_unit_id', $projectUnitId);
    } elseif ($projectId) {
        $unitIds = ProjectUnit::where('warehouse_id', $projectId)->pluck('id')->toArray();
        if (!empty($unitIds)) {
            $requests->whereIn('pria.project_unit_id', $unitIds);
        }
    }
    $movements = $movements->merge($requests->get());

    // =============================================
    // 2. الاستلامات
    // =============================================
    $receipts = DB::table('goods_receipts as gr')
        ->join('goods_receipt_items as gri', 'gr.id', '=', 'gri.goods_receipt_id')
        ->join('goods_receipt_allocations as gra', 'gri.id', '=', 'gra.goods_receipt_item_id')
        ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
        ->join('project_units as pu', 'pria.project_unit_id', '=', 'pu.id')
        ->selectRaw("
            gr.receipt_date as movement_date,
            'استلام بضاعة' as movement_type,
            gr.receipt_number as reference,
            gra.quantity as quantity,
            pu.unit_name,
            pu.id as unit_id,
            gr.notes,
            'receipt' as source
        ")
        ->where('gri.product_id', $productId)
        ->whereBetween('gr.receipt_date', [$dateFrom, $dateTo]);

    if ($projectUnitId) {
        $receipts->where('pria.project_unit_id', $projectUnitId);
    } elseif ($projectId) {
        $unitIds = ProjectUnit::where('warehouse_id', $projectId)->pluck('id')->toArray();
        if (!empty($unitIds)) {
            $receipts->whereIn('pria.project_unit_id', $unitIds);
        }
    }
    $movements = $movements->merge($receipts->get());

    // =============================================
    // 3. الصرف العادي
    // =============================================
    $regularDispatches = DB::table('project_dispatches as pd')
        ->join('project_dispatch_items as pdi', 'pd.id', '=', 'pdi.project_dispatch_id')
        ->join('project_dispatch_distributions as pdd', 'pdi.id', '=', 'pdd.project_dispatch_item_id')
        ->join('project_units as pu', 'pdd.project_unit_id', '=', 'pu.id')
        ->selectRaw("
            pd.dispatch_date as movement_date,
            'صرف مشروع' as movement_type,
            pd.dispatch_number as reference,
            pdd.quantity as quantity,
            pu.unit_name,
            pu.id as unit_id,
            pd.notes,
            'regular_dispatch' as source
        ")
        ->where('pdi.product_id', $productId)
        ->whereBetween('pd.dispatch_date', [$dateFrom, $dateTo]);

    if ($projectUnitId) {
        $regularDispatches->where('pdd.project_unit_id', $projectUnitId);
    } elseif ($projectId) {
        $unitIds = ProjectUnit::where('warehouse_id', $projectId)->pluck('id')->toArray();
        if (!empty($unitIds)) {
            $regularDispatches->whereIn('pdd.project_unit_id', $unitIds);
        }
    }
    $movements = $movements->merge($regularDispatches->get());

    // =============================================
    // 4. الصرف المجمع
    // =============================================
    $multiDispatches = DB::table('project_multi_dispatches as pmd')
        ->join('project_multi_dispatch_items as pmdi', 'pmd.id', '=', 'pmdi.project_multi_dispatch_id')
        ->join('project_multi_dispatch_distributions as pmdd', 'pmdi.id', '=', 'pmdd.project_multi_dispatch_item_id')
        ->join('project_units as pu', 'pmdd.project_unit_id', '=', 'pu.id')
        ->selectRaw("
            pmd.dispatch_date as movement_date,
            'صرف مجمع' as movement_type,
            pmd.dispatch_number as reference,
            pmdd.quantity as quantity,
            pu.unit_name,
            pu.id as unit_id,
            pmd.notes,
            'multi_dispatch' as source
        ")
        ->where('pmdd.product_id', $productId)
        ->whereBetween('pmd.dispatch_date', [$dateFrom, $dateTo]);

    if ($projectUnitId) {
        $multiDispatches->where('pmdd.project_unit_id', $projectUnitId);
    } elseif ($projectId) {
        $unitIds = ProjectUnit::where('warehouse_id', $projectId)->pluck('id')->toArray();
        if (!empty($unitIds)) {
            $multiDispatches->whereIn('pmdd.project_unit_id', $unitIds);
        }
    }
    $movements = $movements->merge($multiDispatches->get());

    // =============================================
    // 5. المرتجعات
    // =============================================
    $returns = DB::table('project_dispatch_returns as pdr')
        ->join('project_dispatch_return_items as pdri', 'pdr.id', '=', 'pdri.project_dispatch_return_id')
        ->join('project_units as pu', 'pdri.project_unit_id', '=', 'pu.id')
        ->selectRaw("
            pdr.return_date as movement_date,
            'مرتجع صرف' as movement_type,
            pdr.return_number as reference,
            pdri.quantity_returned as quantity,
            pu.unit_name,
            pu.id as unit_id,
            pdr.notes,
            'return' as source
        ")
        ->where('pdri.product_id', $productId)
        ->whereBetween('pdr.return_date', [$dateFrom, $dateTo]);

    if ($projectUnitId) {
        $returns->where('pdri.project_unit_id', $projectUnitId);
    } elseif ($projectId) {
        $unitIds = ProjectUnit::where('warehouse_id', $projectId)->pluck('id')->toArray();
        if (!empty($unitIds)) {
            $returns->whereIn('pdri.project_unit_id', $unitIds);
        }
    }
    $movements = $movements->merge($returns->get());

    // =============================================
    // 6. التحويلات بين الوحدات
    // =============================================
    $transfersQuery = DB::table('project_unit_transfers as put')
        ->join('project_unit_transfer_items as puti', 'put.id', '=', 'puti.transfer_id')
        ->join('project_units as from_pu', 'put.from_project_unit_id', '=', 'from_pu.id')
        ->join('project_units as to_pu', 'puti.to_project_unit_id', '=', 'to_pu.id')
        ->where('put.product_id', $productId)
        ->whereBetween('put.created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);

    // فلتر حسب المشروع
    if ($projectId) {
        $unitIds = ProjectUnit::where('warehouse_id', $projectId)->pluck('id')->toArray();
        if (!empty($unitIds)) {
            $transfersQuery->where(function($q) use ($unitIds) {
                $q->whereIn('put.from_project_unit_id', $unitIds)
                  ->orWhereIn('puti.to_project_unit_id', $unitIds);
            });
        }
    }

    if ($projectUnitId) {
        $transfersQuery->where(function($q) use ($projectUnitId) {
            $q->where('put.from_project_unit_id', $projectUnitId)
              ->orWhere('puti.to_project_unit_id', $projectUnitId);
        });
        
        $transfers = $transfersQuery->selectRaw("
            put.created_at as movement_date,
            CASE 
                WHEN put.from_project_unit_id = ? THEN 'تحويل صادر'
                ELSE 'تحويل وارد'
            END as movement_type,
            put.id as reference,
            CASE 
                WHEN put.from_project_unit_id = ? THEN -puti.quantity
                ELSE puti.quantity
            END as quantity,
            CONCAT('من: ', from_pu.unit_name, ' → إلى: ', to_pu.unit_name) as unit_name,
            CASE 
                WHEN put.from_project_unit_id = ? THEN from_pu.id
                ELSE to_pu.id
            END as unit_id,
            put.notes,
            'transfer' as source
        ", [$projectUnitId, $projectUnitId, $projectUnitId])->get();
    } else {
        $transfers = $transfersQuery->selectRaw("
            put.created_at as movement_date,
            'تحويل وحدة' as movement_type,
            put.id as reference,
            puti.quantity,
            CONCAT('من: ', from_pu.unit_name, ' → إلى: ', to_pu.unit_name) as unit_name,
            puti.to_project_unit_id as unit_id,
            put.notes,
            'transfer' as source
        ")->get();
    }

    $movements = $movements->merge($transfers);

    // =============================================
    // 7. ملخص الحركة
    // =============================================
    $summary = null;
    if ($productId) {
        $summary = $this->generateMovementSummary($stockService, $productId, $projectUnitId, $dateFrom, $dateTo);
    }

    // =============================================
    // 8. ترتيب النتائج
    // =============================================
    $priority = [
        'طلب شراء' => 1,
        'استلام بضاعة' => 2,
        'صرف مشروع' => 3,
        'صرف مجمع' => 4,
        'مرتجع صرف' => 5,
        'تحويل وحدة' => 6,
        'تحويل صادر' => 6,
        'تحويل وارد' => 6,
    ];

    $movements = $movements->map(function($item) use ($priority) {
        $date = $item->movement_date
            ? Carbon::parse($item->movement_date)
            : Carbon::create(1970, 1, 1);
        $item->formatted_date = $date->format('Y-m-d H:i');
        $item->hijri_date = $this->convertToHijri($date->format('Y-m-d'));
        $item->priority = $priority[$item->movement_type] ?? 99;
        
        // إضافة علامة موجبة/سلبية حسب نوع الحركة
        if (in_array($item->movement_type, ['طلب شراء', 'استلام بضاعة', 'مرتجع صرف', 'تحويل وارد'])) {
            $item->quantity_display = '+' . $item->quantity;
            $item->quantity_class = 'text-success fw-bold';
        } else {
            $item->quantity_display = '-' . $item->quantity;
            $item->quantity_class = 'text-danger fw-bold';
        }
        
        return $item;
    })
    ->sortByDesc('priority')
    ->sortByDesc(function($item) {
        return Carbon::parse($item->movement_date)->timestamp;
    })
    ->values();

    return view('reports.project_stocks.product_movement', compact(
        'product',
        'movements',
        'projects',
        'projectUnits',
        'products',
        'projectId',
        'projectUnitId',
        'dateFrom',
        'dateTo',
        'summary'
    ));
}
/**
 * 🔴 دالة مساعدة: توليد ملخص الحركة باستخدام السيرفيس
 */
private function generateMovementSummary(StockCalculationService $stockService, $productId, $projectUnitId = null, $dateFrom, $dateTo)
{
    try {
        $summary = [
            'total_requested' => 0,
            'total_received' => 0,
            'total_dispatched' => 0,
            'total_returned' => 0,
            'total_transferred' => 0,
            'current_balance' => 0,
            'available_for_return' => 0
        ];

        // الحسابات الأساسية
        if ($projectUnitId) {
            // إذا كان هناك وحدة محددة
            $summary['current_balance'] = $stockService->calculateAvailableForUnit($productId, $projectUnitId);
            
            // حساب المطلوب
            $summary['total_requested'] = DB::table('purchase_request_item_allocations as pria')
                ->join('purchase_request_items as pri', 'pria.purchase_request_item_id', '=', 'pri.id')
                ->where('pri.product_id', $productId)
                ->where('pria.project_unit_id', $projectUnitId)
                ->sum('pria.quantity');
            
            // حساب المستلم
            $summary['total_received'] = DB::table('goods_receipt_allocations as gra')
                ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
                ->where('gri.product_id', $productId)
                ->where('pria.project_unit_id', $projectUnitId)
                ->where('gr.status', 'completed')
                ->sum('gra.quantity');
            
            // حساب المصروف (عادي + مجمع)
            $summary['total_dispatched'] = $stockService->getTotalDispatched($productId, $projectUnitId);
            
            // حساب المرتجع
            $summary['total_returned'] = DB::table('project_dispatch_return_items')
                ->where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->sum('quantity_returned');
                
            // حساب التحويلات الصادرة
            $summary['total_transferred'] = DB::table('project_unit_transfers')
                ->where('product_id', $productId)
                ->where('from_project_unit_id', $projectUnitId)
                ->sum('quantity');
            
            // حساب المتاح للإرجاع
            $summary['available_for_return'] = max(0, $summary['total_dispatched'] - $summary['total_returned']);
        } else {
            // إذا لم يكن هناك وحدة محددة (إجمالي)
            $distributions = $stockService->getProductDistributions($productId);
            
            $summary['total_requested'] = collect($distributions)->sum('requested');
            $summary['total_received'] = collect($distributions)->sum('allocated');
            $summary['total_dispatched'] = collect($distributions)->sum('dispatched');
            $summary['total_returned'] = collect($distributions)->sum('returned');
            $summary['total_transferred'] = collect($distributions)->sum('transferred_out');
            $summary['current_balance'] = collect($distributions)->sum('available');
            
            // حساب المتاح للإرجاع إجمالي
            $summary['available_for_return'] = max(0, $summary['total_dispatched'] - $summary['total_returned']);
        }

        return $summary;
        
    } catch (\Exception $e) {
        Log::error('Error generating movement summary', [
            'product_id' => $productId,
            'project_unit_id' => $projectUnitId,
            'error' => $e->getMessage()
        ]);
        return null;
    }
}

/**
 * 🔴 دالة مساعدة: تحويل التاريخ للهجري
 */
private function convertToHijri($gregorianDate)
{
    try {
        $date = Carbon::parse($gregorianDate);
        return $date->format('d/m/Y');
    } catch (\Exception $e) {
        return $gregorianDate;
    }
}


public function comprehensiveMatrix(Request $request)
{
    $user = auth()->user();
    
    // ✅ جلب المخازن (المشاريع) اللي المستخدم له صلاحية عليها
    $projects = Warehouse::whereHas('users', function($query) use ($user) {
            $query->where('users.id', $user->id);
        })
        ->where('is_active', 1)
        ->orderBy('name')
        ->get();
    
    // ✅ إذا مفيش مشاريع، ارجع error
    if ($projects->isEmpty()) {
        return redirect()->back()->with('error', 'ليس لديك صلاحية على أي مشروع');
    }
    
    // ✅ اجبار المستخدم على اختيار مشروع
    $projectId = $request->get('project_id');
    
    // ✅ لو مفيش project_id مختار، خد أول مشروع كـ default
    if (empty($projectId)) {
        $projectId = $projects->first()->id;
    }
    
    // ✅ جلب الوحدات الخاصة بالمشروع المختار فقط (بدل كل الوحدات)
    $units = ProjectUnit::where('warehouse_id', $projectId)
        ->with('warehouse')
        ->orderBy('unit_name')
        ->get();
    
    // ✅ جلب الأقسام (categories) اللي ليها منتجات في المشروع المختار
    $categories = Category::whereHas('products', function($query) use ($projectId) {
            // فلتر المنتجات اللي لها رصيد في وحدات المشروع المختار
            $query->whereHas('warehouseStocks', function($q) use ($projectId) {
                $q->where('warehouse_id', $projectId);
            });
        })
        ->orderBy('name')
        ->get();
    
    // ✅ جلب المنتجات الخاصة بالمشروع المختار فقط
    $products = Product::whereHas('warehouseStocks', function($query) use ($projectId) {
            $query->where('warehouse_id', $projectId)
                  ->where('stock', '>', 0);
        })
        ->with('category')
        ->orderBy('name')
        ->get();
    
    // فلترة الطلب
    $categoryId = $request->get('category_id');
    $unitId = $request->get('unit_id');
    $productId = $request->get('product_id');
    
    return view('reports.project_stocks.matrix_report', compact(
        'projects',
        'categories',
        'units',
        'products',
        'categoryId',
        'unitId',
        'productId',
        'projectId'  // ✅ المشروع المختار (افتراضي أو من الـ request)
    ));
}

public function getMatrixData(Request $request)
{
    try {
        $user = auth()->user();
        
        $projectId = $request->get('project_id');
        if (empty($projectId)) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى اختيار مشروع أولاً'
            ], 400);
        }
        
        $warehouseIds = DB::table('user_warehouse')
            ->where('user_id', $user->id)
            ->pluck('warehouse_id')
            ->toArray();
        
        if (!in_array($projectId, $warehouseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بالوصول لهذا المشروع'
            ], 403);
        }
        
        $filters = [
            'category_id' => $request->get('category_id'),
            'unit_id' => $request->get('unit_id'),
            'product_id' => $request->get('product_id'),
            'project_id' => $projectId
        ];
        
        \Log::info('🔴 [Matrix Report] Filters:', $filters);
        
        $unitsQuery = ProjectUnit::where('warehouse_id', $projectId)
            ->with('warehouse');
        
        if ($filters['unit_id']) {
            $unitsQuery->where('id', $filters['unit_id']);
        }
        
        $units = $unitsQuery->orderBy('unit_name')->get();
        
        \Log::info('🔴 [Matrix Report] Found units:', ['count' => $units->count()]);
        
        // ✅ استخدم warehouseStocks بدلاً من stocks
        $productsQuery = Product::whereHas('warehouseStocks', function($query) use ($projectId) {
                $query->where('warehouse_id', $projectId)
                      ->where('stock', '>', 0);
            })
            ->with('category');
        
        if ($filters['category_id']) {
            $productsQuery->where('category_id', $filters['category_id']);
        }
        
        if ($filters['product_id']) {
            $productsQuery->where('id', $filters['product_id']);
        }
        
        $products = $productsQuery->orderBy('name')->get();
        
        \Log::info('🔴 [Matrix Report] Found products:', ['count' => $products->count()]);
        
        $reportData = [];
        $unitColumns = [];
        
        foreach ($units as $unit) {
            $unitColumns[$unit->id] = [
                'id' => $unit->id,
                'name' => $unit->unit_name,
                'warehouse_name' => $unit->warehouse->name ?? 'غير محدد',
                'full_name' => $unit->unit_name . ' (' . ($unit->warehouse->name ?? 'غير محدد') . ')'
            ];
        }
        
        foreach ($products as $product) {
            $productData = [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $this->getFirstBarcode($product),
                'unit' => $product->unit,
                'category' => $product->category->name ?? 'غير محدد',
                'category_id' => $product->category_id,
                'total_quantity' => 0,
                'unit_quantities' => [],
                'has_stock' => false
            ];
            
            $totalQuantity = 0;
            
            try {
                $distributions = $this->stockService->getProductDistributions($product->id);
            } catch (\Exception $e) {
                \Log::error("Error getting distributions for product {$product->id}: " . $e->getMessage());
                $distributions = [];
            }
            
            foreach ($unitColumns as $unitId => $unitInfo) {
                $quantity = 0;
                
                foreach ($distributions as $distribution) {
                    if (isset($distribution['unit_id']) && $distribution['unit_id'] == $unitId) {
                        $quantity = floatval($distribution['available'] ?? 0);
                        break;
                    }
                }
                
                $productData['unit_quantities'][$unitId] = $quantity;
                $totalQuantity += $quantity;
            }
            
            $productData['total_quantity'] = $totalQuantity;
            $productData['has_stock'] = $totalQuantity > 0;
            
            if ($totalQuantity <= 0) {
                continue;
            }
            
            if ($filters['unit_id'] && ($productData['unit_quantities'][$filters['unit_id']] ?? 0) <= 0) {
                continue;
            }
            
            $reportData[] = $productData;
        }
        
        \Log::info('🔴 [Matrix Report] Final data count:', ['count' => count($reportData)]);
        
        $stats = [
            'total_products' => count($reportData),
            'total_units' => count($unitColumns),
            'products_with_stock' => count($reportData),
            'products_without_stock' => 0,
            'total_quantity_all' => array_sum(array_column($reportData, 'total_quantity'))
        ];
        
        return response()->json([
            'success' => true,
            'data' => $reportData,
            'units' => array_values($unitColumns),
            'stats' => $stats,
            'filters' => $filters
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error in matrix report: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'request' => $request->all()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ في تحميل التقرير: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * 🔴 جلب الوحدات حسب القسم - النسخة البسيطة والناجحة
 */
public function getUnitsByCategory(Request $request)
{
    try {
        $user = auth()->user();
        
        // الحصول على مخازن المستخدم
        $warehouseIds = DB::table('user_warehouse')
            ->where('user_id', $user->id)
            ->pluck('warehouse_id')
            ->toArray();
        
        // 🔴 ببساطة: نرجع جميع الوحدات في مخازن المستخدم
        $units = ProjectUnit::whereIn('warehouse_id', $warehouseIds)
            ->with('warehouse')
            ->orderBy('unit_name')
            ->get()
            ->map(function($unit) {
                return [
                    'id' => $unit->id,
                    'unit_name' => $unit->unit_name,
                    'warehouse_name' => $unit->warehouse->name ?? 'غير محدد'
                ];
            });
        
        return response()->json([
            'success' => true,
            'units' => $units
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error in getUnitsByCategory: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ], 500);
    }
}
/**
 * 🔴 جلب بيانات التقرير المصفوفي مع تحسين الأداء
 */
public function getMatrixDataOptimized(Request $request)
{
    try {
        $user = auth()->user();
        
        // فلترة الطلب
        $filters = [
            'category_id' => $request->get('category_id'),
            'unit_id' => $request->get('unit_id'),
            'product_id' => $request->get('product_id'),
            'page' => $request->get('page', 1),
            'per_page' => $request->get('per_page', 100) // 🔴 تقليل عدد النتائج في كل مرة
        ];
        
        \Log::info('🔴 [Matrix Report Optimized] Filters:', $filters);
        
        // 1. جلب الوحدات (كما هي)
        $unitsQuery = ProjectUnit::whereHas('warehouse.users', function($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->with('warehouse');
        
        if ($filters['category_id']) {
            $unitsQuery->whereHas('warehouse', function($query) use ($filters) {
                $query->where('category_id', $filters['category_id']);
            });
        }
        
        if ($filters['unit_id']) {
            $unitsQuery->where('id', $filters['unit_id']);
        }
        
        $units = $unitsQuery->orderBy('unit_name')->get();
        
        // 2. 🔴 تحسين جلب المنتجات مع Pagination
        $productsQuery = Product::query();
        
        if ($filters['product_id']) {
            $productsQuery->where('id', $filters['product_id']);
        }
        
        if ($filters['category_id']) {
            $productsQuery->whereHas('warehouses.categories', function($query) use ($filters) {
                $query->where('categories.id', $filters['category_id']);
            });
        }
        
        // 🔴 إضافة شرط جلب المنتجات التي لها رصيد فقط
        $productsQuery->whereHas('stocks', function($query) {
            $query->where('quantity', '>', 0);
        });
        
        // 🔴 تطبيق Pagination
        $paginatedProducts = $productsQuery->orderBy('name')
            ->paginate($filters['per_page'], ['*'], 'page', $filters['page']);
        
        \Log::info('🔴 [Matrix Report Optimized] Found products:', [
            'total' => $paginatedProducts->total(),
            'per_page' => $paginatedProducts->perPage(),
            'current_page' => $paginatedProducts->currentPage(),
            'count' => $paginatedProducts->count()
        ]);
        
        // 3. تحضير هيكل البيانات
        $reportData = [];
        $unitColumns = [];
        
        // تحضير أسماء الأعمدة (الوحدات)
        foreach ($units as $unit) {
            $unitColumns[$unit->id] = [
                'id' => $unit->id,
                'name' => $unit->unit_name,
                'warehouse_name' => $unit->warehouse->name ?? 'غير محدد',
                'full_name' => $unit->unit_name . ' (' . ($unit->warehouse->name ?? 'غير محدد') . ')'
            ];
        }
        
        // 🔴 تحسين: جلب جميع التوزيعات مرة واحدة بدلاً من جلب كل منتج على حدة
        $allDistributions = [];
        $productIds = $paginatedProducts->pluck('id')->toArray();
        
        if (!empty($productIds)) {
            try {
                // 🔴 جلب توزيعات جميع المنتجات في استعلام واحد
                $allDistributions = $this->stockService->getMultipleProductsDistributions($productIds);
            } catch (\Exception $e) {
                \Log::error("🔴 Error getting multiple distributions: " . $e->getMessage());
                $allDistributions = [];
            }
        }
        
        // 4. 🔴 معالجة البيانات بشكل أسرع
        foreach ($paginatedProducts as $product) {
            $productData = [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $this->getFirstBarcode($product),
                'unit' => $product->unit,
                'total_quantity' => 0,
                'unit_quantities' => [],
                'has_stock' => false
            ];
            
            $totalQuantity = 0;
            
            // 🔴 استرجاع التوزيعات من الذاكرة المخبأة
            $productDistributions = $allDistributions[$product->id] ?? [];
            
            // تعبئة كميات الوحدات
            foreach ($unitColumns as $unitId => $unitInfo) {
                $quantity = 0;
                
                // البحث عن كمية هذا المنتج في هذه الوحدة
                foreach ($productDistributions as $distribution) {
                    if (isset($distribution['unit_id']) && $distribution['unit_id'] == $unitId) {
                        $quantity = floatval($distribution['available'] ?? 0);
                        break;
                    }
                }
                
                $productData['unit_quantities'][$unitId] = $quantity;
                $totalQuantity += $quantity;
            }
            
            $productData['total_quantity'] = $totalQuantity;
            
            // 🔴 نتأكد أن الكمية أكبر من صفر (لأننا جلبنا منتجات لها رصيد)
            if ($totalQuantity > 0) {
                $reportData[] = $productData;
            }
        }
        
        // 5. إحصائيات
        $stats = [
            'total_products' => $paginatedProducts->total(),
            'current_count' => count($reportData),
            'total_units' => count($unitColumns),
            'total_quantity_all' => array_sum(array_column($reportData, 'total_quantity')),
            'pagination' => [
                'current_page' => $paginatedProducts->currentPage(),
                'per_page' => $paginatedProducts->perPage(),
                'total' => $paginatedProducts->total(),
                'last_page' => $paginatedProducts->lastPage(),
                'has_more' => $paginatedProducts->hasMorePages()
            ]
        ];
        
        return response()->json([
            'success' => true,
            'data' => $reportData,
            'units' => array_values($unitColumns),
            'stats' => $stats,
            'filters' => $filters
        ]);
        
    } catch (\Exception $e) {
        \Log::error('🔴 Error in optimized matrix report: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ في تحميل التقرير: ' . $e->getMessage()
        ], 500);
    }
}



/**
 * 🔴 تقرير مقارنة أرصدة المخازن مع أرصدة الوحدات
 */
public function compareStocks(Request $request)
{
    $user = auth()->user();
    
    // جلب المخازن التي يصل إليها المستخدم
    $warehouses = Warehouse::whereHas('users', function($query) use ($user) {
            $query->where('users.id', $user->id);
        })
        ->orderBy('name')
        ->get();
    
    // جلب الأقسام للمرونة
    $categories = Category::orderBy('name')->get();
    
    // جلب المشاريع (المستودعات) للفلتر
    $projects = Warehouse::whereHas('users', function($query) use ($user) {
            $query->where('users.id', $user->id);
        })
        ->orderBy('name')
        ->get();
    
    // جلب الوحدات (لكل المستخدم) مع إمكانية التصفية حسب المشروع
    $projectUnitsQuery = ProjectUnit::whereIn('warehouse_id', $warehouses->pluck('id'))
        ->with('warehouse')
        ->orderBy('unit_name');
    
    // إذا تم تحديد مشروع معين، نأخذ وحداته فقط
    if ($request->filled('project_id')) {
        $projectUnitsQuery->where('warehouse_id', $request->project_id);
    }
    
    $projectUnits = $projectUnitsQuery->get();
    
    // فلترة الطلب
    $filters = [
        'project_id' => $request->get('project_id'),
        'warehouse_id' => $request->get('warehouse_id'),
        'category_id' => $request->get('category_id'),
        'product_id' => $request->get('product_id'),
        'unit_id' => $request->get('unit_id'),
        'show_zero_only' => $request->get('show_zero_only', false),
        'show_differences_only' => $request->get('show_differences_only', true),
        'product_type' => $request->get('product_type', '')
    ];
    
    return view('reports.project_stocks.compare_stocks', compact(
        'warehouses',
        'categories',
        'projects',
        'projectUnits',
        'filters'
    ));
}

/**
 * 🔴 جلب بيانات المقارنة - مع دعم فلتر المشروع والوحدة
 */
public function getCompareStocksData(Request $request)
{
    try {
        \Log::info('🔴 [Compare Stocks] Starting with filters:', $request->all());
        
        $user = auth()->user();
        
        if (!$user) {
            \Log::warning('User not authenticated');
            return response()->json([
                'success' => false,
                'message' => 'يرجى تسجيل الدخول أولاً'
            ], 401);
        }
        
        // فلترة
        $filters = [
            'project_id' => $request->get('project_id', ''),
            'warehouse_id' => $request->get('warehouse_id', ''),
            'category_id' => $request->get('category_id', ''),
            'product_id' => $request->get('product_id', ''),
            'unit_id' => $request->get('unit_id', ''),
            'show_differences_only' => filter_var($request->get('show_differences_only', false), FILTER_VALIDATE_BOOLEAN),
            'show_zero_only' => filter_var($request->get('show_zero_only', false), FILTER_VALIDATE_BOOLEAN),
            'product_type' => $request->get('product_type', '')
        ];
        
        \Log::info('🔴 Processed filters:', $filters);
        
        // 1. جلب مخازن المستخدم
        $warehouseIds = [];
        try {
            $warehouseIds = DB::table('user_warehouse')
                ->where('user_id', $user->id)
                ->pluck('warehouse_id')
                ->toArray();
                
            \Log::info('🔴 User warehouse IDs:', $warehouseIds);
        } catch (\Exception $e) {
            \Log::error('Error getting user warehouses: ' . $e->getMessage());
        }
        
        if (empty($warehouseIds)) {
            return response()->json([
                'success' => true,
                'data' => [],
                'summary' => $this->getEmptySummary(),
                'count' => 0,
                'message' => 'ليس لديك صلاحية على أي مخزن'
            ]);
        }
        
        // ===== تطبيق فلتر المشروع =====
        if (!empty($filters['project_id'])) {
            if (!in_array($filters['project_id'], $warehouseIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول لهذا المشروع'
                ], 403);
            }
            $warehouseIds = [$filters['project_id']];
        }
        
        // ===== تطبيق فلتر المخزن (إذا كان مختلفاً عن المشروع) =====
        if (!empty($filters['warehouse_id']) && $filters['warehouse_id'] != $filters['project_id']) {
            if (!in_array($filters['warehouse_id'], $warehouseIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول لهذا المخزن'
                ], 403);
            }
            $warehouseIds = [$filters['warehouse_id']];
        }
        
        // ===== جلب الوحدات المطلوبة للفلتر =====
        $unitIds = null;
        if (!empty($filters['unit_id'])) {
            $unitIds = [$filters['unit_id']];
        } elseif (!empty($filters['project_id'])) {
            // إذا تم تحديد مشروع، نأخذ جميع وحداته
            $unitIds = ProjectUnit::where('warehouse_id', $filters['project_id'])
                ->pluck('id')
                ->toArray();
        }
        
        \Log::info('🔴 Unit IDs filter:', ['unit_ids' => $unitIds]);
        
        // 2. جلب المنتجات - مع تطبيق جميع الفلاتر
        $productsQuery = Product::query();
        
        // فلتر القسم
        if (!empty($filters['category_id'])) {
            $productsQuery->where('category_id', $filters['category_id']);
        }
        
        // فلتر المنتج المحدد
        if (!empty($filters['product_id'])) {
            $productsQuery->where('id', $filters['product_id']);
        }
        
        // فلتر نوع المنتج
        if ($filters['product_type'] == 'commodity') {
            $productsQuery->where('is_commodity', 1);
            \Log::info('🔴 Applying filter: سلعي فقط');
        } elseif ($filters['product_type'] == 'non_commodity') {
            $productsQuery->where('is_commodity', 0);
            \Log::info('🔴 Applying filter: غير سلعي فقط');
        }
        
        // تنفيذ الاستعلام مع العلاقات
        $products = $productsQuery
            ->select(['id', 'name', 'unit', 'barcodes', 'is_commodity', 'category_id'])
            ->with('category:id,name')
            ->orderBy('name')
            ->get();

        $productIds = $products->pluck('id')->all();

        $warehouseStockByProduct = [];
        if (!empty($productIds) && !empty($warehouseIds)) {
            $warehouseStockByProduct = DB::table('warehouse_product_stocks')
                ->select('product_id', DB::raw('SUM(stock) as stock'))
                ->whereIn('warehouse_id', $warehouseIds)
                ->whereIn('product_id', $productIds)
                ->groupBy('product_id')
                ->pluck('stock', 'product_id')
                ->all();
        }

        $unitsQuery = ProjectUnit::whereIn('warehouse_id', $warehouseIds)
            ->with('warehouse:id,name');
        if ($unitIds !== null) {
            $unitsQuery->whereIn('id', $unitIds);
        }
        $unitsById = $unitsQuery->get(['id', 'unit_name', 'warehouse_id'])->keyBy('id');
        $allowedUnitIds = $unitsById->keys()->map(fn ($id) => (int) $id)->all();

        $distributionsByProduct = [];
        try {
            $distributionsByProduct = $this->stockService->getProductDistributionsForProducts(
                $productIds,
                $allowedUnitIds
            );
        } catch (\Exception $e) {
            \Log::warning('Error getting batched distributions: ' . $e->getMessage());
        }
        
        $reportData = [];
        $summary = $this->getEmptySummary();
        
        foreach ($products as $product) {
            try {
                // أ) رصيد المخزن
                $warehouseStock = floatval($warehouseStockByProduct[$product->id] ?? 0);
                
                // ب) رصيد الوحدات - مع تطبيق فلتر الوحدة
                $unitsStock = 0;
                $unitDetails = [];
                $distributions = $distributionsByProduct[$product->id] ?? [];
                    
                    foreach ($distributions as $distribution) {
                        if (isset($distribution['unit_id'])) {
                            $unitId = $distribution['unit_id'];
                            
                            // تحقق أن الوحدة تابعة لمخازن المستخدم
                            $unit = $unitsById->get($unitId) ?: $unitsById->get((string) $unitId);
                            if (!$unit || !in_array($unit->warehouse_id, $warehouseIds)) {
                                continue;
                            }
                            
                            // ===== فلتر الوحدة المحددة =====
                            if ($unitIds !== null && !in_array($unitId, $unitIds)) {
                                continue;
                            }
                            
                            $available = floatval($distribution['available'] ?? 0);
                            $unitsStock += $available;
                            
                            // جمع تفاصيل الوحدات
                            if ($available > 0 || !empty($unitIds)) {
                                $unitDetails[] = [
                                    'unit_id' => $unit->id,
                                    'unit_name' => $unit->unit_name,
                                    'warehouse_name' => $unit->warehouse->name ?? 'غير محدد',
                                    'stock' => $available,
                                    'requested' => floatval($distribution['requested'] ?? 0),
                                    'allocated' => floatval($distribution['allocated'] ?? 0),
                                    'dispatched' => floatval($distribution['dispatched'] ?? 0),
                                    'returned' => floatval($distribution['returned'] ?? 0),
                                    'transferred_in' => floatval($distribution['transferred_in'] ?? 0),
                                    'transferred_out' => floatval($distribution['transferred_out'] ?? 0)
                                ];
                            }
                        }
                    }
                
                // إذا لم يكن هناك رصيد إطلاقاً، تخطى (إلا إذا كان هناك فلتر وحدة محدد)
                if ($warehouseStock <= 0 && $unitsStock <= 0) {
                    if (empty($filters['unit_id']) && empty($filters['project_id'])) {
                        continue;
                    }
                    // إذا كان هناك فلتر وحدة، نريد عرض حتى المنتجات التي ليس لها رصيد في تلك الوحدة
                    if (empty($filters['unit_id']) && empty($filters['project_id'])) {
                        continue;
                    }
                }
                
                // ج) حساب الفرق
                $difference = $warehouseStock - $unitsStock;
                $differencePercentage = 0;
                
                if ($warehouseStock > 0) {
                    $differencePercentage = round(($difference / $warehouseStock) * 100, 2);
                } elseif ($unitsStock > 0) {
                    $differencePercentage = 100;
                }
                
                // تحديد الحالة
                $differenceStatus = 'match';
                if (abs($difference) > 0.001) {
                    $differenceStatus = $difference > 0 ? 'warehouse_higher' : 'units_higher';
                }
                
                // د) فلترة حسب الخيارات
                $shouldInclude = true;
                
                // "عرض الفروق فقط"
                if ($filters['show_differences_only'] && $differenceStatus === 'match') {
                    $shouldInclude = false;
                }
                
                // "عرض بدون رصيد وحدات فقط"
                if ($filters['show_zero_only'] && $unitsStock > 0) {
                    $shouldInclude = false;
                }
                
                // إذا كان هناك فلتر وحدة محدد ونريد عرض المنتجات التي ليس لها رصيد في هذه الوحدة
                if (!empty($filters['unit_id']) && $unitsStock <= 0 && !$filters['show_zero_only']) {
                    // نعرضها لأن المستخدم يريد معرفة المنتجات التي ليس لها رصيد في هذه الوحدة
                    // لكننا نحتفظ بها
                }
                
                if (!$shouldInclude) {
                    continue;
                }
                
                // هـ) إضافة المنتج
                $reportData[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'barcode' => $this->getFirstBarcode($product),
                    'unit' => $product->unit,
                    'is_commodity' => (int)$product->is_commodity,
                    'category' => $product->category->name ?? 'غير محدد',
                    'warehouse_stock' => round($warehouseStock, 3),
                    'units_stock' => round($unitsStock, 3),
                    'difference' => round($difference, 3),
                    'difference_percentage' => $differencePercentage,
                    'difference_status' => $differenceStatus,
                    'unit_details' => $unitDetails,
                    'has_zero_units_stock' => $unitsStock <= 0 && $warehouseStock > 0
                ];
                
                // تحديث الإحصائيات
                $summary['total_products']++;
                $summary['total_warehouse_stock'] += $warehouseStock;
                $summary['total_units_stock'] += $unitsStock;
                $summary['total_difference'] += $difference;
                
                if ($differenceStatus !== 'match') {
                    $summary['products_with_stock_differences']++;
                }
                
                if ($unitsStock <= 0 && $warehouseStock > 0) {
                    $summary['products_with_zero_units_stock']++;
                }
                
                if (abs($difference) > 10) {
                    $summary['critical_differences']++;
                }
                
            } catch (\Exception $e) {
                \Log::error('Error processing product ' . $product->id . ': ' . $e->getMessage());
                continue;
            }
        }
        
        \Log::info('🔴 Report generated successfully', [
            'products_in_report' => count($reportData),
            'summary' => $summary
        ]);
        
        // رسالة خاصة إذا لم توجد بيانات
        $message = null;
        if (count($reportData) === 0) {
            if ($filters['show_differences_only']) {
                $message = 'جميع المنتجات متطابقة! جرب إلغاء خيار "عرض الفروق فقط" لعرض جميع المنتجات.';
            } elseif ($filters['show_zero_only']) {
                $message = 'جميع المنتجات لها رصيد في الوحدات! جرب إلغاء خيار "عرض المنتجات بدون رصيد في الوحدات".';
            } elseif ($filters['product_type'] == 'commodity') {
                $message = 'لا توجد منتجات سلعية تطابق معايير البحث.';
            } elseif ($filters['product_type'] == 'non_commodity') {
                $message = 'لا توجد منتجات غير سلعية تطابق معايير البحث.';
            } elseif (!empty($filters['unit_id'])) {
                $message = 'لا توجد منتجات في هذه الوحدة تطابق معايير البحث.';
            } elseif (!empty($filters['project_id'])) {
                $message = 'لا توجد منتجات في هذا المشروع تطابق معايير البحث.';
            } else {
                $message = 'لا توجد منتجات تطابق معايير البحث.';
            }
        }
        
        return response()->json([
            'success' => true,
            'data' => $reportData,
            'summary' => $summary,
            'filters' => $filters,
            'count' => count($reportData),
            'message' => $message
        ]);
        
    } catch (\Exception $e) {
        \Log::error('🔴 CRITICAL ERROR in compare stocks: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'request' => $request->all()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ في الخادم',
            'debug' => config('app.debug') ? [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ] : null,
            'count' => 0
        ], 500);
    }
}

/**
 * 🔴 إحصائيات فارغة
 */
private function getEmptySummary()
{
    return [
        'total_products' => 0,
        'products_with_stock_differences' => 0,
        'products_with_zero_units_stock' => 0,
        'products_with_zero_warehouse_stock' => 0,
        'total_warehouse_stock' => 0,
        'total_units_stock' => 0,
        'total_difference' => 0,
        'critical_differences' => 0
    ];
}
/**
 * 🔴 دالة لجلب رصيد الوحدات - نفس طريقة التقرير الشامل
 */
private function getUnitsStockFromDistributions($productId, $warehouseIds)
{
    try {
        // استخدم السيرفيس الموجود فعلاً
        $distributions = $this->stockService->getProductDistributions($productId);
        
        $total = 0;
        
        foreach ($distributions as $distribution) {
            if (isset($distribution['unit_id'])) {
                // تحقق أن الوحدة تابعة لمخازن المستخدم
                $unit = \App\Models\ProjectUnit::find($distribution['unit_id']);
                if ($unit && in_array($unit->warehouse_id, $warehouseIds)) {
                    $total += floatval($distribution['available'] ?? 0);
                }
            }
        }
        
        return $total;
        
    } catch (\Exception $e) {
        \Log::error('Error in getUnitsStockFromDistributions: ' . $e->getMessage());
        return 0;
    }
}

/**
 * 🔴 دالة لجلب تفاصيل الوحدات - نفس طريقة التقرير الشامل
 */
private function getUnitDetailsFromDistributions($productId, $warehouseIds)
{
    try {
        $distributions = $this->stockService->getProductDistributions($productId);
        $details = [];
        
        foreach ($distributions as $distribution) {
            if (isset($distribution['unit_id']) && ($distribution['available'] ?? 0) > 0) {
                $unit = \App\Models\ProjectUnit::with('warehouse')->find($distribution['unit_id']);
                
                if ($unit && in_array($unit->warehouse_id, $warehouseIds)) {
                    $details[] = [
                        'unit_id' => $unit->id,
                        'unit_name' => $unit->unit_name,
                        'warehouse_name' => $unit->warehouse->name ?? 'غير محدد',
                        'stock' => floatval($distribution['available'] ?? 0),
                        'requested' => floatval($distribution['requested'] ?? 0),
                        'allocated' => floatval($distribution['allocated'] ?? 0),
                        'dispatched' => floatval($distribution['dispatched'] ?? 0),
                        'returned' => floatval($distribution['returned'] ?? 0)
                    ];
                }
            }
        }
        
        return $details;
        
    } catch (\Exception $e) {
        \Log::error('Error in getUnitDetailsFromDistributions: ' . $e->getMessage());
        return [];
    }
}


/**
 * 🔴 نسخة بسيطة للتأكد من الحساب
 */
public function testCalculation($productId = 1)
{
    try {
        $product = \App\Models\Product::find($productId);
        
        if (!$product) {
            return 'Product not found';
        }
        
        // 1. رصيد المخزن
        $warehouseStock = $product->warehouseStocks->sum('stock');
        
        // 2. رصيد الوحدات من السيرفيس
        $unitsStock = 0;
        $distributions = $this->stockService->getProductDistributions($productId);
        
        foreach ($distributions as $dist) {
            $unitsStock += floatval($dist['available'] ?? 0);
        }
        
        // 3. عرض النتائج
        $result = "
        <h3>اختبار حساب للمنتج: {$product->name}</h3>
        <p><strong>رصيد المخزن:</strong> {$warehouseStock}</p>
        <p><strong>رصيد الوحدات:</strong> {$unitsStock}</p>
        <p><strong>الفرق:</strong> " . ($warehouseStock - $unitsStock) . "</p>
        
        <h4>تفاصيل التوزيعات:</h4>
        <pre>" . json_encode($distributions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>
        
        <h4>بيانات المخزون في المخازن:</h4>
        <ul>";
        
        foreach ($product->warehouseStocks as $stock) {
            $result .= "<li>المخزن ID {$stock->warehouse_id}: {$stock->stock}</li>";
        }
        
        $result .= "</ul>";
        
        return $result;
        
    } catch (\Exception $e) {
        return 'Error: ' . $e->getMessage();
    }
}

/**
 * 🔴 جلب الوحدات حسب المشروع (المستودع)
 */
public function getUnitsByProject(Request $request)
{
    try {
        $projectId = $request->get('project_id');
        $user = auth()->user();
        
        // جلب مخازن المستخدم
        $warehouseIds = $user->warehouses->pluck('id')->toArray();
        
        if (empty($warehouseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'ليس لديك صلاحية على أي مخزن'
            ]);
        }
        
        $query = ProjectUnit::with('warehouse')
            ->orderBy('unit_name');
        
        if ($projectId) {
            // التأكد من أن المستخدم لديه صلاحية على هذا المشروع
            if (!in_array($projectId, $warehouseIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول لهذا المشروع'
                ]);
            }
            $query->where('warehouse_id', $projectId);
        } else {
            $query->whereIn('warehouse_id', $warehouseIds);
        }
        
        $units = $query->get()->map(function($unit) {
            return [
                'id' => $unit->id,
                'unit_name' => $unit->unit_name,
                'warehouse_name' => $unit->warehouse->name ?? 'غير محدد',
                'project_id' => $unit->warehouse_id
            ];
        });
        
        return response()->json([
            'success' => true,
            'units' => $units
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error in getUnitsByProject: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ], 500);
    }
}


/**
 * 🔴 جلب الأقسام حسب المشروع (فقط الأقسام اللي ليها منتجات برصيد في المشروع)
 */
public function getCategoriesByProject(Request $request)
{
    try {
        $projectId = $request->get('project_id');
        $user = auth()->user();

        if (!$projectId) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى اختيار مشروع'
            ], 400);
        }

        // ✅ التحقق من صلاحية المستخدم
        $warehouseIds = $user->warehouses->pluck('id')->toArray();
        if (!in_array($projectId, $warehouseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بالوصول لهذا المشروع'
            ], 403);
        }

        // ✅ جلب الأقسام اللي ليها منتجات برصيد في المشروع المختار فقط
        $categories = Category::whereHas('products', function($query) use ($projectId) {
                $query->whereHas('warehouseStocks', function($q) use ($projectId) {
                    $q->where('warehouse_id', $projectId)
                      ->where('stock', '>', 0);
                });
            })
            ->orderBy('name')
            ->get()
            ->map(function($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name
                ];
            });

        \Log::info('🔴 [getCategoriesByProject] Project:', [
            'project_id' => $projectId,
            'categories_count' => $categories->count()
        ]);

        return response()->json([
            'success' => true,
            'categories' => $categories
        ]);

    } catch (\Exception $e) {
        \Log::error('Error in getCategoriesByProject: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * 🔴 جلب المنتجات حسب المشروع (واختياري حسب القسم)
 */
public function getProductsByProject(Request $request)
{
    try {
        $projectId = $request->get('project_id');
        $categoryId = $request->get('category_id');
        $user = auth()->user();

        if (!$projectId) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى اختيار مشروع'
            ], 400);
        }

        // ✅ التحقق من صلاحية المستخدم
        $warehouseIds = $user->warehouses->pluck('id')->toArray();
        if (!in_array($projectId, $warehouseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بالوصول لهذا المشروع'
            ], 403);
        }

        // ✅ جلب المنتجات اللي ليها رصيد في المشروع المختار
        $query = Product::select('id', 'name', 'unit', 'barcodes', 'category_id')
            ->where('is_active', true)
            ->whereHas('warehouseStocks', function($q) use ($projectId) {
                $q->where('warehouse_id', $projectId)
                  ->where('stock', '>', 0);
            })
            ->orderBy('name');

        // ✅ فلتر حسب القسم لو موجود
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $products = $query->get()->map(function($product) {
            // استخراج أول باركود
            $barcode = null;
            if ($product->barcodes) {
                if (is_string($product->barcodes)) {
                    try {
                        $decoded = json_decode($product->barcodes, true) ?? [];
                        $barcode = is_array($decoded) && !empty($decoded) ? $decoded[0] : $product->barcodes;
                    } catch (\Exception $e) {
                        $barcode = $product->barcodes;
                    }
                } elseif (is_array($product->barcodes) && !empty($product->barcodes)) {
                    $barcode = $product->barcodes[0];
                }
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'unit' => $product->unit,
                'barcode' => $barcode
            ];
        });

        \Log::info('🔴 [getProductsByProject] Project:', [
            'project_id' => $projectId,
            'category_id' => $categoryId,
            'products_count' => $products->count()
        ]);

        return response()->json([
            'success' => true,
            'products' => $products
        ]);

    } catch (\Exception $e) {
        \Log::error('Error in getProductsByProject: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * 🔴 جلب المنتجات حسب القسم
 */
public function getProductsByCategory(Request $request)
{
    try {
        $categoryId = $request->get('category_id');
        
        $query = Product::select('id', 'name', 'unit', 'barcodes')
            ->where('is_active', true)
            ->orderBy('name');
        
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        
        $products = $query->get()->map(function($product) {
            // جلب الباركود الأول
            $barcode = null;
            if ($product->barcodes) {
                if (is_string($product->barcodes)) {
                    try {
                        $barcodes = json_decode($product->barcodes, true) ?? [];
                        $barcode = is_array($barcodes) && !empty($barcodes) ? $barcodes[0] : $product->barcodes;
                    } catch (\Exception $e) {
                        $barcode = $product->barcodes;
                    }
                } elseif (is_array($product->barcodes) && !empty($product->barcodes)) {
                    $barcode = $product->barcodes[0];
                }
            }
            
            return [
                'id' => $product->id,
                'name' => $product->name,
                'unit' => $product->unit,
                'barcode' => $barcode
            ];
        });
        
        return response()->json([
            'success' => true,
            'products' => $products
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error in getProductsByCategory: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ], 500);
    }
}
}
