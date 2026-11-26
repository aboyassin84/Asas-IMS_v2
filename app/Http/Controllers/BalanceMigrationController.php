<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Warehouse;
use App\Models\ProjectUnit;
use App\Models\UnitProductBalance;
use App\Models\PurchaseRequestItemAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BalanceMigrationController extends Controller
{
    /**
     * عرض صفحة تحديث الأرصدة
     */
    public function index()
    {
        $warehouses = Warehouse::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        
        return view('temp.balance_migration', compact('warehouses', 'categories'));
    }

    /**
     * ✅ جلب وحدات المخزن
     */
    public function getUnits($warehouseId)
    {
        try {
            $units = ProjectUnit::where('warehouse_id', $warehouseId)
                ->orderBy('unit_name')
                ->get(['id', 'unit_name']);
            
            Log::info('تم جلب الوحدات', [
                'warehouse_id' => $warehouseId,
                'count' => $units->count()
            ]);
            
            return response()->json($units);

        } catch (\Exception $e) {
            Log::error('خطأ في جلب الوحدات', [
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'حدث خطأ في جلب الوحدات: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب منتجات القسم
     */
    public function getProducts($categoryId)
    {
        try {
            $products = Product::where('category_id', $categoryId)
                ->orderBy('name')
                ->get(['id', 'name']);
                
            return response()->json($products);

        } catch (\Exception $e) {
            Log::error('خطأ في جلب منتجات القسم', [
                'category_id' => $categoryId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'حدث خطأ في جلب المنتجات: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * تنفيذ تحديث الأرصدة
     */
    public function migrate(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'category_id' => 'nullable|exists:categories,id',
            'unit_id' => 'nullable|exists:project_units,id',
            'product_id' => 'nullable|exists:products,id',
        ]);

        set_time_limit(0);

        $warehouseId = $request->warehouse_id;
        $categoryId = $request->category_id;
        $unitId = $request->unit_id;
        $productId = $request->product_id;

        // 1. جلب الوحدات المطلوبة
        $unitsQuery = ProjectUnit::where('warehouse_id', $warehouseId);
        
        if ($unitId) {
            $unitsQuery->where('id', $unitId);
        }
        
        $units = $unitsQuery->get();
        
        if ($units->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'لا توجد وحدات للمخزن المحدد'
            ]);
        }

        // 2. جلب المنتجات المطلوبة
        $productsQuery = Product::query();
        
        if ($categoryId) {
            $productsQuery->where('category_id', $categoryId);
        }
        
        if ($productId) {
            $productsQuery->where('id', $productId);
        }
        
        $products = $productsQuery->get();
        
        if ($products->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'لا توجد منتجات للمعايير المحددة'
            ]);
        }

        // 3. حذف السجلات القديمة
        $deleted = UnitProductBalance::where('warehouse_id', $warehouseId)
            ->when($unitId, fn($q) => $q->where('project_unit_id', $unitId))
            ->when($productId, fn($q) => $q->where('product_id', $productId))
            ->delete();

        // 4. حساب وتخزين الأرصدة
        $totalRecords = 0;
        $errors = [];
        $progress = [];

        foreach ($units as $unit) {
            foreach ($products as $product) {
                try {
                    // حساب الرصيد
                    $balanceData = $this->calculateBalance($product->id, $unit->id);
                    
                    // ✅ استخدام updateOrCreate بدلاً من create
                    UnitProductBalance::updateOrCreate(
                        [
                            'warehouse_id' => $warehouseId,
                            'project_unit_id' => $unit->id,
                            'product_id' => $product->id,
                        ],
                        [
                            'balance' => $balanceData['balance'],
                            'total_received' => $balanceData['total_received'],
                            'total_dispatched' => $balanceData['total_dispatched'],
                            'total_returned' => $balanceData['total_returned'],
                            'total_transferred_in' => $balanceData['total_transferred_in'],
                            'total_transferred_out' => $balanceData['total_transferred_out'],
                            'total_adjustments' => 0,
                            'last_movement_date' => $balanceData['last_movement_date'],
                            'last_movement_type' => $balanceData['last_movement_type'],
                            'last_movement_id' => $balanceData['last_movement_id'],
                        ]
                    );
                    
                    $totalRecords++;
                    
                    $progress[] = [
                        'unit' => $unit->unit_name,
                        'product' => $product->name,
                        'balance' => $balanceData['balance']
                    ];
                    
                } catch (\Exception $e) {
                    $errors[] = [
                        'unit' => $unit->unit_name,
                        'product' => $product->name,
                        'error' => $e->getMessage()
                    ];
                    
                    Log::error('خطأ في حساب رصيد المنتج', [
                        'product_id' => $product->id,
                        'unit_id' => $unit->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => "تم تحديث {$totalRecords} رصيد بنجاح",
            'total_records' => $totalRecords,
            'errors' => $errors,
            'progress' => $progress,
            'deleted' => $deleted
        ]);
    }

    /**
     * حساب رصيد المنتج في الوحدة
     */
    private function calculateBalance($productId, $unitId)
    {
        $result = [
            'balance' => 0,
            'total_received' => 0,
            'total_dispatched' => 0,
            'total_returned' => 0,
            'total_transferred_in' => 0,
            'total_transferred_out' => 0,
            'last_movement_date' => null,
            'last_movement_type' => null,
            'last_movement_id' => null,
        ];

        try {
            // 1. الاستلامات
            $allocationIds = PurchaseRequestItemAllocation::where('project_unit_id', $unitId)
                ->pluck('id')
                ->toArray();

            if (!empty($allocationIds)) {
                $received = DB::table('goods_receipt_allocations as gra')
                    ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                    ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                    ->whereIn('gra.purchase_request_item_allocation_id', $allocationIds)
                    ->where('gri.product_id', $productId)
                    ->where('gr.status', 'completed')
                    ->select(
                        DB::raw('SUM(gra.quantity) as total'),
                        DB::raw('MAX(gr.receipt_date) as last_date'),
                        DB::raw('MAX(gr.id) as last_id')
                    )
                    ->first();

                if ($received && $received->total > 0) {
                    $result['total_received'] = (float) $received->total;
                    $result['last_movement_date'] = $received->last_date;
                    $result['last_movement_type'] = 'receipt';
                    $result['last_movement_id'] = $received->last_id;
                }
            }

            // 2. الصرف العادي
            $dispatchedRegular = DB::table('project_dispatch_distributions as pdd')
                ->join('project_dispatch_items as pdi', 'pdd.project_dispatch_item_id', '=', 'pdi.id')
                ->join('project_dispatches as pd', 'pdi.project_dispatch_id', '=', 'pd.id')
                ->where('pdd.product_id', $productId)
                ->where('pdd.project_unit_id', $unitId)
                ->where('pd.status', 'completed')
                ->select(
                    DB::raw('SUM(pdd.quantity) as total'),
                    DB::raw('MAX(pd.dispatch_date) as last_date'),
                    DB::raw('MAX(pd.id) as last_id')
                )
                ->first();

            if ($dispatchedRegular && $dispatchedRegular->total > 0) {
                $result['total_dispatched'] += (float) $dispatchedRegular->total;
                
                if ($dispatchedRegular->last_date && 
                    (!$result['last_movement_date'] || $dispatchedRegular->last_date > $result['last_movement_date'])) {
                    $result['last_movement_date'] = $dispatchedRegular->last_date;
                    $result['last_movement_type'] = 'dispatch';
                    $result['last_movement_id'] = $dispatchedRegular->last_id;
                }
            }

            // 3. الصرف المجمع
            $dispatchedMulti = DB::table('project_multi_dispatch_distributions as pmdd')
                ->join('project_multi_dispatch_items as pmdi', 'pmdd.project_multi_dispatch_item_id', '=', 'pmdi.id')
                ->join('project_multi_dispatches as pmd', 'pmdi.project_multi_dispatch_id', '=', 'pmd.id')
                ->where('pmdd.product_id', $productId)
                ->where('pmdd.project_unit_id', $unitId)
                // إزالة شرط status لأن العمود غير موجود
                ->select(
                    DB::raw('SUM(pmdd.quantity) as total'),
                    DB::raw('MAX(pmd.dispatch_date) as last_date'),
                    DB::raw('MAX(pmd.id) as last_id')
                )
                ->first();

            if ($dispatchedMulti && $dispatchedMulti->total > 0) {
                $result['total_dispatched'] += (float) $dispatchedMulti->total;
                
                if ($dispatchedMulti->last_date && 
                    (!$result['last_movement_date'] || $dispatchedMulti->last_date > $result['last_movement_date'])) {
                    $result['last_movement_date'] = $dispatchedMulti->last_date;
                    $result['last_movement_type'] = 'multi_dispatch';
                    $result['last_movement_id'] = $dispatchedMulti->last_id;
                }
            }

            // 4. المرتجعات
            $returned = DB::table('project_dispatch_return_items as pdri')
                ->join('project_dispatch_returns as pdr', 'pdri.project_dispatch_return_id', '=', 'pdr.id')
                ->where('pdri.product_id', $productId)
                ->where('pdri.project_unit_id', $unitId)
                // إزالة شرط status لأن العمود غير موجود
                ->select(
                    DB::raw('SUM(pdri.quantity_returned) as total'),
                    DB::raw('MAX(pdr.return_date) as last_date'),
                    DB::raw('MAX(pdr.id) as last_id')
                )
                ->first();

            if ($returned && $returned->total > 0) {
                $result['total_returned'] = (float) $returned->total;
                
                if ($returned->last_date && 
                    (!$result['last_movement_date'] || $returned->last_date > $result['last_movement_date'])) {
                    $result['last_movement_date'] = $returned->last_date;
                    $result['last_movement_type'] = 'return';
                    $result['last_movement_id'] = $returned->last_id;
                }
            }

            // 5. التحويلات الواردة
            $transferredIn = DB::table('project_unit_transfer_items as puti')
                ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
                ->where('puti.to_project_unit_id', $unitId)
                ->where('put.product_id', $productId)
                ->select(
                    DB::raw('SUM(puti.quantity) as total'),
                    DB::raw('MAX(put.created_at) as last_date'),
                    DB::raw('MAX(put.id) as last_id')
                )
                ->first();

            if ($transferredIn && $transferredIn->total > 0) {
                $result['total_transferred_in'] = (float) $transferredIn->total;
                
                if ($transferredIn->last_date && 
                    (!$result['last_movement_date'] || $transferredIn->last_date > $result['last_movement_date'])) {
                    $result['last_movement_date'] = $transferredIn->last_date;
                    $result['last_movement_type'] = 'transfer_in';
                    $result['last_movement_id'] = $transferredIn->last_id;
                }
            }

            // 6. التحويلات الصادرة
            $transferredOut = DB::table('project_unit_transfers')
                ->where('from_project_unit_id', $unitId)
                ->where('product_id', $productId)
                ->select(
                    DB::raw('SUM(quantity) as total'),
                    DB::raw('MAX(created_at) as last_date'),
                    DB::raw('MAX(id) as last_id')
                )
                ->first();

            if ($transferredOut && $transferredOut->total > 0) {
                $result['total_transferred_out'] = (float) $transferredOut->total;
                
                if ($transferredOut->last_date && 
                    (!$result['last_movement_date'] || $transferredOut->last_date > $result['last_movement_date'])) {
                    $result['last_movement_date'] = $transferredOut->last_date;
                    $result['last_movement_type'] = 'transfer_out';
                    $result['last_movement_id'] = $transferredOut->last_id;
                }
            }

            // 7. الرصيد النهائي
            $result['balance'] = 
                $result['total_received'] + 
                $result['total_returned'] + 
                $result['total_transferred_in'] - 
                $result['total_dispatched'] - 
                $result['total_transferred_out'];

        } catch (\Exception $e) {
            Log::error('خطأ في حساب رصيد المنتج', [
                'product_id' => $productId,
                'unit_id' => $unitId,
                'error' => $e->getMessage()
            ]);
            
            // إعادة تعيين النتيجة بالصفر في حالة الخطأ
            $result = [
                'balance' => 0,
                'total_received' => 0,
                'total_dispatched' => 0,
                'total_returned' => 0,
                'total_transferred_in' => 0,
                'total_transferred_out' => 0,
                'last_movement_date' => null,
                'last_movement_type' => null,
                'last_movement_id' => null,
            ];
        }

        return $result;
    }

    /**
     * ✅ دالة إضافية لحذف جميع سجلات المخزن (للتنظيف)
     */
    public function clearWarehouse($warehouseId)
    {
        try {
            $deleted = UnitProductBalance::where('warehouse_id', $warehouseId)->delete();
            
            return response()->json([
                'success' => true,
                'message' => "تم حذف {$deleted} سجل للمخزن ID: {$warehouseId}"
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ دالة للتحقق من الأرصدة المحسوبة
     */
    public function checkBalances($warehouseId, $unitId = null, $productId = null)
    {
        try {
            $query = UnitProductBalance::where('warehouse_id', $warehouseId)
                ->with(['unit', 'product']);
            
            if ($unitId) {
                $query->where('project_unit_id', $unitId);
            }
            
            if ($productId) {
                $query->where('product_id', $productId);
            }
            
            $balances = $query->get();
            
            return response()->json([
                'success' => true,
                'count' => $balances->count(),
                'balances' => $balances
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}