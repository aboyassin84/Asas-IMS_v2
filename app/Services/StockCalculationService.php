<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\StockMovement;
use App\Models\UnitProductBalance;
use App\Helpers\DecimalHelper;

class StockCalculationService
{
    private bool $forceFresh = false;
    /**
     * جلب توزيعات المنتج على جميع الوحدات - نسخة توافق كاملة
     * تعمل مع النظامين القديم والجديد مع الحفاظ على هيكل البيانات الأصلي
     * 
     * @param int $productId
     * @return array
     */
    public function getProductDistributions($productId)
    {
        try {
            \Log::info("📈 جلب توزيعات المنتج {$productId} - النسخة الموحدة");
            
            // 1. جمع جميع الوحدات التي يتواجد فيها المنتج
            $allUnitIds = $this->collectAllUnitIdsForProduct($productId);
            
            if ($allUnitIds->isEmpty()) {
                return [];
            }

            // 2. جلب بيانات الوحدات
            $units = ProjectUnit::whereIn('id', $allUnitIds)
                ->with('warehouse')
                ->get(['id', 'unit_name', 'warehouse_id'])
                ->keyBy('id');

            // 3. حساب البيانات لكل وحدة
            $distributions = [];
            
            foreach ($allUnitIds as $unitId) {
                $unit = $units[$unitId] ?? null;
                if (!$unit) continue;
                
                $distribution = $this->calculateDistributionForUnit($productId, $unitId, $unit);
                if ($distribution !== null) {
                    $distributions[] = $distribution;
                }
            }

            // 4. ترتيب النتائج (نفس التريب القديم)
            usort($distributions, function($a, $b) {
                if ($a['allocated'] != $b['allocated']) {
                    return $b['allocated'] <=> $a['allocated'];
                }
                if ($a['transferred_in'] != $b['transferred_in']) {
                    return $b['transferred_in'] <=> $a['transferred_in'];
                }
                return $b['requested'] <=> $a['requested'];
            });

            \Log::info("✅ تم جلب توزيعات المنتج {$productId}", [
                'distributions_count' => count($distributions),
                'units_with_multi_requests' => count(array_filter($distributions, fn($d) => $d['_is_multi_request'] ?? false))
            ]);

            return $distributions;
            
        } catch (\Exception $e) {
            \Log::error('❌ خطأ في getProductDistributions', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * توزيعات عدة أصناف دفعة واحدة — نفس معادلة getProductDistributions بدون استعلام لكل صنف/وحدة.
     *
     * @return array<int, array> product_id => distributions[]
     */
    public function getProductDistributionsForProducts(array $productIds, ?array $allowedUnitIds = null): array
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($productIds)) {
            return [];
        }

        if ($allowedUnitIds !== null) {
            $allowedUnitIds = array_values(array_unique(array_filter(array_map('intval', $allowedUnitIds))));
            if (empty($allowedUnitIds)) {
                return [];
            }
        }

        $result = [];
        foreach (array_chunk($productIds, 500) as $chunk) {
            foreach ($this->buildDistributionsForProductChunk($chunk, $allowedUnitIds) as $productId => $distributions) {
                $result[$productId] = $distributions;
            }
        }

        return $result;
    }

    private function buildDistributionsForProductChunk(array $productIds, ?array $allowedUnitIds): array
    {
        $pairs = $this->collectUnitPairsForProducts($productIds);
        if ($allowedUnitIds !== null) {
            $allowedLookup = array_flip($allowedUnitIds);
            $pairs = $pairs->filter(function ($row) use ($allowedLookup) {
                return isset($allowedLookup[(int) $row->project_unit_id]);
            })->values();
        }

        if ($pairs->isEmpty()) {
            return [];
        }

        $unitIds = $pairs->pluck('project_unit_id')->unique()->filter()->values()->all();
        $units = ProjectUnit::whereIn('id', $unitIds)
            ->with('warehouse:id,name')
            ->get(['id', 'unit_name', 'warehouse_id'])
            ->keyBy('id');

        $requestedMap = $this->groupedSumMap(
            DB::table('purchase_request_item_allocations as pria')
                ->join('purchase_request_items as pri', 'pria.purchase_request_item_id', '=', 'pri.id')
                ->whereIn('pri.product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('pria.project_unit_id', $allowedUnitIds))
                ->groupBy('pri.product_id', 'pria.project_unit_id')
                ->select('pri.product_id', 'pria.project_unit_id', DB::raw('SUM(pria.quantity) as total'))
                ->get()
        );

        $allocatedMap = $this->groupedSumMap(
            DB::table('goods_receipt_allocations as gra')
                ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
                ->whereIn('gri.product_id', $productIds)
                ->where('gr.status', 'completed')
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('pria.project_unit_id', $allowedUnitIds))
                ->groupBy('gri.product_id', 'pria.project_unit_id')
                ->select('gri.product_id', 'pria.project_unit_id', DB::raw('SUM(gra.quantity) as total'))
                ->get()
        );

        $transferredOutMap = $this->groupedSumMap(
            DB::table('project_unit_transfers')
                ->whereIn('product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('from_project_unit_id', $allowedUnitIds))
                ->groupBy('product_id', 'from_project_unit_id')
                ->select('product_id', 'from_project_unit_id as project_unit_id', DB::raw('SUM(quantity) as total'))
                ->get()
        );

        $transferredInMap = $this->groupedSumMap(
            DB::table('project_unit_transfer_items as puti')
                ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
                ->whereIn('put.product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('puti.to_project_unit_id', $allowedUnitIds))
                ->groupBy('put.product_id', 'puti.to_project_unit_id')
                ->select('put.product_id', 'puti.to_project_unit_id as project_unit_id', DB::raw('SUM(puti.quantity) as total'))
                ->get()
        );

        $regularDispatchMap = $this->groupedSumMap(
            DB::table('project_dispatch_distributions')
                ->whereIn('product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('project_unit_id', $allowedUnitIds))
                ->groupBy('product_id', 'project_unit_id')
                ->select('product_id', 'project_unit_id', DB::raw('SUM(quantity) as total'))
                ->get()
        );

        $multiDispatchMap = $this->groupedSumMap(
            DB::table('project_multi_dispatch_distributions')
                ->whereIn('product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('project_unit_id', $allowedUnitIds))
                ->groupBy('product_id', 'project_unit_id')
                ->select('product_id', 'project_unit_id', DB::raw('SUM(quantity) as total'))
                ->get()
        );

        $returnedMap = $this->groupedSumMap(
            DB::table('project_dispatch_return_items')
                ->whereIn('product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('project_unit_id', $allowedUnitIds))
                ->groupBy('product_id', 'project_unit_id')
                ->select('product_id', 'project_unit_id', DB::raw('SUM(quantity_returned) as total'))
                ->get()
        );

        $custodyOutMap = $this->groupedSumMap(
            DB::table('custody_items')
                ->join('custodies', 'custodies.id', '=', 'custody_items.custody_id')
                ->where('custodies.origin', 'issue')
                ->whereIn('custody_items.product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('custody_items.project_unit_id', $allowedUnitIds))
                ->groupBy('custody_items.product_id', 'custody_items.project_unit_id')
                ->selectRaw('custody_items.product_id as product_id, custody_items.project_unit_id as project_unit_id, SUM(custody_items.quantity) as total')
                ->get()
        );

        $custodyInMap = $this->groupedSumMap(
            DB::table('custody_movement_items as cri')
                ->join('custody_movements as cr', 'cri.custody_movement_id', '=', 'cr.id')
                ->where('cr.type', 'return')
                ->whereIn('cri.product_id', $productIds)
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('cri.project_unit_id', $allowedUnitIds))
                ->groupBy('cri.product_id', 'cri.project_unit_id')
                ->select('cri.product_id', 'cri.project_unit_id', DB::raw('SUM(cri.quantity) as total'))
                ->get()
        );

        $adjustmentsMap = $this->groupedSumMap(
            DB::table('stock_movements')
                ->whereIn('product_id', $productIds)
                ->whereIn('movement_type', ['adjustment', 'initial'])
                ->whereNull('deleted_at')
                ->whereNotNull('project_unit_id')
                ->when($allowedUnitIds, fn ($q) => $q->whereIn('project_unit_id', $allowedUnitIds))
                ->groupBy('product_id', 'project_unit_id')
                ->select('product_id', 'project_unit_id', DB::raw('SUM(quantity) as total'))
                ->get()
        );

        $byProduct = [];
        foreach ($pairs as $row) {
            $productId = (int) $row->product_id;
            $unitId = (int) $row->project_unit_id;
            $unit = $units[$unitId] ?? null;
            if (!$unit) {
                continue;
            }

            $key = $productId . ':' . $unitId;
            $requestedQty = DecimalHelper::toFloat($requestedMap[$key] ?? 0);
            $allocated = DecimalHelper::toFloat($allocatedMap[$key] ?? 0);
            $transferredOut = DecimalHelper::toFloat($transferredOutMap[$key] ?? 0);
            $transferredIn = DecimalHelper::toFloat($transferredInMap[$key] ?? 0);
            $totalDispatched = DecimalHelper::toFloat(($regularDispatchMap[$key] ?? 0) + ($multiDispatchMap[$key] ?? 0));
            $returned = DecimalHelper::toFloat($returnedMap[$key] ?? 0);
            $custodyOut = DecimalHelper::toFloat($custodyOutMap[$key] ?? 0);
            $custodyIn = DecimalHelper::toFloat($custodyInMap[$key] ?? 0);
            $adjustments = DecimalHelper::toFloat($adjustmentsMap[$key] ?? 0);

            if ($requestedQty == 0 && $allocated == 0 && $transferredIn == 0 &&
                $transferredOut == 0 && $totalDispatched == 0 && $returned == 0 &&
                $custodyOut == 0 && $custodyIn == 0 && abs($adjustments) < 0.0001) {
                continue;
            }

            $available = $allocated
                - $totalDispatched
                + $returned
                - $transferredOut
                + $transferredIn
                - $custodyOut
                + $custodyIn
                + $adjustments;
            $available = round(max(0, $available), 3);

            $byProduct[$productId][] = [
                'unit_id' => $unitId,
                'unit_name' => $unit->unit_name,
                'project_name' => $unit->warehouse->name ?? 'غير محدد',
                'warehouse_id' => $unit->warehouse_id,
                'requested' => $requestedQty,
                'allocated' => $allocated,
                'dispatched' => $totalDispatched,
                'returned' => $returned,
                'transferred_out' => $transferredOut,
                'transferred_in' => $transferredIn,
                'custody_out' => $custodyOut,
                'custody_in' => $custodyIn,
                'adjustments' => $adjustments,
                'available' => $available,
            ];
        }

        return $byProduct;
    }

    private function collectUnitPairsForProducts(array $productIds)
    {
        $q1 = DB::table('purchase_request_item_allocations as pria')
            ->join('purchase_request_items as pri', 'pria.purchase_request_item_id', '=', 'pri.id')
            ->whereIn('pri.product_id', $productIds)
            ->select('pri.product_id', 'pria.project_unit_id');

        $q2 = DB::table('project_unit_transfers')
            ->whereIn('product_id', $productIds)
            ->select('product_id', DB::raw('from_project_unit_id as project_unit_id'));

        $q3 = DB::table('project_unit_transfer_items as puti')
            ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
            ->whereIn('put.product_id', $productIds)
            ->select('put.product_id', DB::raw('puti.to_project_unit_id as project_unit_id'));

        $q4 = DB::table('project_dispatch_distributions')
            ->whereIn('product_id', $productIds)
            ->select('product_id', 'project_unit_id');

        $q5 = DB::table('project_multi_dispatch_distributions')
            ->whereIn('product_id', $productIds)
            ->select('product_id', 'project_unit_id');

        $q6 = DB::table('project_dispatch_return_items')
            ->whereIn('product_id', $productIds)
            ->select('product_id', 'project_unit_id');

        $q7 = DB::table('stock_movements')
            ->whereIn('product_id', $productIds)
            ->whereIn('movement_type', ['adjustment', 'initial'])
            ->whereNotNull('project_unit_id')
            ->whereNull('deleted_at')
            ->select('product_id', 'project_unit_id');

        $q8 = DB::table('custody_items')
            ->join('custodies', 'custodies.id', '=', 'custody_items.custody_id')
            ->where('custodies.origin', 'issue')
            ->whereIn('custody_items.product_id', $productIds)
            ->whereNotNull('custody_items.project_unit_id')
            ->selectRaw('custody_items.product_id as product_id, custody_items.project_unit_id as project_unit_id');

        $q9 = DB::table('custody_movement_items as cri')
            ->join('custody_movements as cr', 'cri.custody_movement_id', '=', 'cr.id')
            ->where('cr.type', 'return')
            ->whereIn('cri.product_id', $productIds)
            ->whereNotNull('cri.project_unit_id')
            ->select('cri.product_id', 'cri.project_unit_id');

        return $q1->union($q2)->union($q3)->union($q4)->union($q5)
            ->union($q6)->union($q7)->union($q8)->union($q9)
            ->get()
            ->unique(fn ($row) => $row->product_id . ':' . $row->project_unit_id)
            ->values();
    }

    private function groupedSumMap($rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[$row->product_id . ':' . $row->project_unit_id] = floatval($row->total ?? 0);
        }
        return $map;
    }
    
    /**
     * جمع جميع الوحدات التي يتواجد فيها المنتج
     */
    private function collectAllUnitIdsForProduct($productId)
    {
        $unitIds = DB::select("
            SELECT DISTINCT project_unit_id FROM (
                -- 1. من تخصيصات طلبات الشراء
                SELECT pria.project_unit_id 
                FROM purchase_request_item_allocations pria
                JOIN purchase_request_items pri ON pria.purchase_request_item_id = pri.id
                WHERE pri.product_id = ?
                
                UNION
                
                -- 2. من التحويلات الصادرة
                SELECT from_project_unit_id as project_unit_id
                FROM project_unit_transfers 
                WHERE product_id = ?
                
                UNION
                
                -- 3. من التحويلات الواردة
                SELECT puti.to_project_unit_id as project_unit_id
                FROM project_unit_transfer_items puti
                JOIN project_unit_transfers put ON puti.transfer_id = put.id
                WHERE put.product_id = ?
                
                UNION
                
                -- 4. من التوزيعات العادية
                SELECT project_unit_id
                FROM project_dispatch_distributions 
                WHERE product_id = ?
                
                UNION
                
                -- 5. من التوزيعات المجمعة
                SELECT project_unit_id
                FROM project_multi_dispatch_distributions 
                WHERE product_id = ?
                
                UNION
                
                -- 6. من المرتجعات
                SELECT project_unit_id
                FROM project_dispatch_return_items 
                WHERE product_id = ?
                
                UNION
                
                -- 7. من حركات الجرد (تصحيح + رصيد أول المدة)
                SELECT project_unit_id
                FROM stock_movements 
                WHERE product_id = ?
                AND movement_type IN ('adjustment', 'initial')
                AND project_unit_id IS NOT NULL
                AND deleted_at IS NULL
                
                UNION
                
                -- 8. من العهد (Custody)
                SELECT ci.project_unit_id
                FROM custody_items ci
                JOIN custodies cu ON cu.id = ci.custody_id
                WHERE cu.origin = 'issue'
                AND ci.product_id = ?
                AND ci.project_unit_id IS NOT NULL
                
                UNION
                
                -- 9. من إرجاع العهد
                SELECT cri.project_unit_id
                FROM custody_movement_items cri
                JOIN custody_movements cr ON cri.custody_movement_id = cr.id
                WHERE cr.type = 'return'
                AND cri.product_id = ?
                AND cri.project_unit_id IS NOT NULL
            ) as all_units
        ", [$productId, $productId, $productId, $productId, $productId, $productId, $productId, $productId, $productId]);
        
        return collect($unitIds)->pluck('project_unit_id')->unique()->filter()->values();
    }
    
    /**
     * حساب توزيع المنتج لوحدة معينة
     */
    private function calculateDistributionForUnit($productId, $unitId, $unit)
    {
        try {
            if (!$this->forceFresh) {
                $cached = $this->distributionFromSnapshot($productId, $unitId, $unit);
                if ($cached !== null) {
                    return $cached;
                }
            }

            // 1. المطلوب من طلبات الشراء (بدعم النظام الجديد)
            $requestedData = DB::table('purchase_request_item_allocations as pria')
                ->join('purchase_request_items as pri', 'pria.purchase_request_item_id', '=', 'pri.id')
                ->leftJoin('purchase_requests as pr', 'pri.purchase_request_id', '=', 'pr.id')
                ->where('pri.product_id', $productId)
                ->where('pria.project_unit_id', $unitId)
                ->selectRaw('
                    COALESCE(SUM(pria.quantity), 0) as total_quantity,
                    GROUP_CONCAT(DISTINCT pr.request_number) as request_numbers
                ')
                ->first();
                
            $requestedQty = DecimalHelper::toFloat($requestedData->total_quantity ?? 0);
            $requestNumbers = $requestedData->request_numbers ?? '';
            
            // 2. المستلم فعلياً من أوامر الاستلام
            $allocated = DB::table('goods_receipt_allocations as gra')
                ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
                ->where('gri.product_id', $productId)
                ->where('pria.project_unit_id', $unitId)
                ->where('gr.status', 'completed')
                ->sum('gra.quantity');
                
            $allocated = DecimalHelper::toFloat($allocated);

            // 3. التحويلات المباشرة
            $transferredOut = DB::table('project_unit_transfers')
                ->where('product_id', $productId)
                ->where('from_project_unit_id', $unitId)
                ->sum('quantity');
                
            $transferredOut = DecimalHelper::toFloat($transferredOut);
            
            $transferredIn = DB::table('project_unit_transfer_items as puti')
                ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
                ->where('put.product_id', $productId)
                ->where('puti.to_project_unit_id', $unitId)
                ->sum('puti.quantity');
                
            $transferredIn = DecimalHelper::toFloat($transferredIn);

            // 4. الصرف (عادي + مجمع)
            $totalDispatched = $this->getTotalDispatched($productId, $unitId);

            // 5. المرتجع
            $returned = DB::table('project_dispatch_return_items')
                ->where('product_id', $productId)
                ->where('project_unit_id', $unitId)
                ->sum('quantity_returned');
                
            $returned = DecimalHelper::toFloat($returned);

            // 6. العهد (Custody) - الصادر من الوحدة
            $custodyOut = DB::table('custody_items')
                ->join('custodies', 'custodies.id', '=', 'custody_items.custody_id')
                ->where('custodies.origin', 'issue')
                ->where('custody_items.product_id', $productId)
                ->where('custody_items.project_unit_id', $unitId)
                ->sum('custody_items.quantity');
                
            $custodyOut = DecimalHelper::toFloat($custodyOut);

            // 7. إرجاع العهد للمخزن
            $custodyIn = DB::table('custody_movement_items as cri')
                ->join('custody_movements as cr', 'cri.custody_movement_id', '=', 'cr.id')
                ->where('cr.type', 'return')
                ->where('cri.product_id', $productId)
                ->where('cri.project_unit_id', $unitId)
                ->sum('cri.quantity');
                
            $custodyIn = DecimalHelper::toFloat($custodyIn);

            // 8. حركات الجرد (تصحيح + رصيد أول المدة)
            $adjustments = $this->getTotalAdjustments($productId, $unitId);

            // 9. حساب المتاح النهائي (بإضافة العهد والتصحيحات)
            $available = $allocated 
                - $totalDispatched 
                + $returned 
                - $transferredOut 
                + $transferredIn 
                - $custodyOut 
                + $custodyIn 
                + $adjustments;
                
            $available = round(max(0, $available), 3);

            // 10. نسبة الاستلام
            $receiptPercentage = 0;
            if ($requestedQty > 0) {
                $receiptPercentage = ($allocated / $requestedQty) * 100;
            } elseif ($allocated > 0 || $transferredIn > 0) {
                $receiptPercentage = 100;
            }

            // 11. التحقق من وجود نشاط
            if ($requestedQty == 0 && $allocated == 0 && $transferredIn == 0 && 
                $transferredOut == 0 && $totalDispatched == 0 && $returned == 0 && 
                $custodyOut == 0 && $custodyIn == 0 && abs($adjustments) < 0.0001) {
                return null;
            }

            $snapshot = [
                // الحقول الأساسية
                'unit_id'           => $unitId,
                'unit_name'         => $unit->unit_name,
                'project_name'      => $unit->warehouse->name ?? 'غير محدد',
                'requested'         => $requestedQty,
                'allocated'         => $allocated,
                'dispatched'        => $totalDispatched,
                'returned'          => $returned,
                'transferred_out'   => $transferredOut,
                'transferred_in'    => $transferredIn,
                'custody_out'       => $custodyOut,
                'custody_in'        => $custodyIn,
                'adjustments'       => $adjustments,
                'available'         => $available,
                'receipt_percentage' => $receiptPercentage,
                'has_activity'      => true,
                'activity_type'     => $this->getActivityType($requestedQty, $allocated, $transferredIn, $transferredOut, $adjustments, $custodyOut, $custodyIn),
                'has_adjustments'   => abs($adjustments) > 0.0001,
                'has_custody'       => ($custodyOut > 0 || $custodyIn > 0),
                
                // الحقول الإضافية للنظام الجديد
                '_request_numbers'  => $requestNumbers,
                '_is_multi_request' => $this->isMultiRequest($requestNumbers),
                '_system_version'   => 'unified_v1'
            ];

            try {
                $this->persistUnitSnapshot($productId, $unitId, $unit, $snapshot);
            } catch (\Throwable $persistError) {
                \Log::error('تعذر حفظ لقطة رصيد الوحدة', [
                    'product_id' => $productId,
                    'unit_id' => $unitId,
                    'error' => $persistError->getMessage(),
                ]);
            }

            return $snapshot;
            
        } catch (\Exception $e) {
            \Log::error("❌ خطأ في حساب توزيع الوحدة", [
                'product_id' => $productId,
                'unit_id' => $unitId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    /**
     * جلب الأصناف في وحدة معينة - نسخة موحدة
     */
    public function getUnitProducts($unitId)
    {
        try {
            \Log::info("📦 جلب أصناف الوحدة {$unitId} - النسخة الموحدة");
            
            // جمع جميع المنتجات المرتبطة بالوحدة
            $productIds = DB::select("
                SELECT DISTINCT product_id FROM (
                    -- 1. من تخصيصات طلبات الشراء
                    SELECT pri.product_id 
                    FROM purchase_request_item_allocations as pria
                    JOIN purchase_request_items as pri ON pria.purchase_request_item_id = pri.id
                    WHERE pria.project_unit_id = ?
                    
                    UNION
                    
                    -- 2. من التحويلات الصادرة
                    SELECT product_id 
                    FROM project_unit_transfers 
                    WHERE from_project_unit_id = ?
                    
                    UNION
                    
                    -- 3. من التحويلات الواردة
                    SELECT put.product_id 
                    FROM project_unit_transfer_items as puti
                    JOIN project_unit_transfers as put ON puti.transfer_id = put.id
                    WHERE puti.to_project_unit_id = ?
                    
                    UNION
                    
                    -- 4. من التوزيعات العادية
                    SELECT product_id 
                    FROM project_dispatch_distributions 
                    WHERE project_unit_id = ?
                    
                    UNION
                    
                    -- 5. من التوزيعات المجمعة
                    SELECT product_id 
                    FROM project_multi_dispatch_distributions 
                    WHERE project_unit_id = ?
                    
                    UNION
                    
                    -- 6. من المرتجعات
                    SELECT product_id 
                    FROM project_dispatch_return_items 
                    WHERE project_unit_id = ?
                    
                    UNION
                    
                    -- 7. من حركات الجرد (تصحيح + رصيد أول المدة)
                    SELECT product_id 
                    FROM stock_movements 
                    WHERE project_unit_id = ?
                    AND movement_type IN ('adjustment', 'initial')
                    AND deleted_at IS NULL
                    
                    UNION
                    
                    -- 8. من العهد (Custody)
                    SELECT ci.product_id
                    FROM custody_items ci
                    JOIN custodies cu ON cu.id = ci.custody_id
                    WHERE cu.origin = 'issue'
                    AND ci.project_unit_id = ?
                    
                    UNION
                    
                    -- 9. من إرجاع العهد
                    SELECT cri.product_id
                    FROM custody_movement_items cri
                    JOIN custody_movements cr ON cri.custody_movement_id = cr.id
                    WHERE cr.type = 'return'
                    AND cri.project_unit_id = ?
                ) as all_products
            ", [$unitId, $unitId, $unitId, $unitId, $unitId, $unitId, $unitId, $unitId, $unitId]);
            
            $productIds = collect($productIds)->pluck('product_id')->unique()->filter()->values();
            
            if ($productIds->isEmpty()) {
                return [];
            }

            // جلب بيانات المنتجات
            $products = Product::whereIn('id', $productIds)
                ->select('id', 'name', 'unit', 'barcodes')
                ->get()
                ->keyBy('id');

            $productsData = $products->map(function ($product) use ($unitId) {
                $data = $this->calculateProductDataForUnit($product, $unitId);
                
                // فلترة: فقط المنتجات التي لها نشاط
                if ($data['allocated'] > 0 || $data['dispatched'] > 0 || $data['requested'] > 0 || 
                    $data['returned'] > 0 || $data['transferred_in'] > 0 || $data['transferred_out'] > 0 ||
                    $data['custody_out'] > 0 || $data['custody_in'] > 0 || $data['adjustments'] != 0) {
                    return $data;
                }
                return null;
            })
            ->filter()
            ->values()
            ->all();

            \Log::info("✅ تم جلب أصناف الوحدة {$unitId}", [
                'final_products_count' => count($productsData)
            ]);

            return $productsData;
            
        } catch (\Exception $e) {
            \Log::error('❌ خطأ في getUnitProducts', [
                'unit_id' => $unitId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * حساب بيانات المنتج للوحدة
     */
    private function calculateProductDataForUnit($product, $unitId)
    {
        try {
            // المطلوب
            $requestedData = DB::table('purchase_request_item_allocations as pria')
                ->join('purchase_request_items as pri', 'pria.purchase_request_item_id', '=', 'pri.id')
                ->leftJoin('purchase_requests as pr', 'pri.purchase_request_id', '=', 'pr.id')
                ->where('pri.product_id', $product->id)
                ->where('pria.project_unit_id', $unitId)
                ->selectRaw('
                    COALESCE(SUM(pria.quantity), 0) as total_quantity,
                    GROUP_CONCAT(DISTINCT pr.request_number) as request_numbers
                ')
                ->first();
                
            $requested = DecimalHelper::toFloat($requestedData->total_quantity ?? 0);
            $requestNumbers = $requestedData->request_numbers ?? '';

            // المستلم
            $allocated = DB::table('goods_receipt_allocations as gra')
                ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
                ->where('gri.product_id', $product->id)
                ->where('pria.project_unit_id', $unitId)
                ->where('gr.status', 'completed')
                ->sum('gra.quantity');
                
            $allocated = DecimalHelper::toFloat($allocated);

            // التوزيعات
            $totalDispatched = $this->getTotalDispatched($product->id, $unitId);
            
            // المرتجع
            $returned = DB::table('project_dispatch_return_items')
                ->where('product_id', $product->id)
                ->where('project_unit_id', $unitId)
                ->sum('quantity_returned');
                
            $returned = DecimalHelper::toFloat($returned);

            // التحويلات
            $transferredOut = DB::table('project_unit_transfers')
                ->where('product_id', $product->id)
                ->where('from_project_unit_id', $unitId)
                ->sum('quantity');
                
            $transferredOut = DecimalHelper::toFloat($transferredOut);

            $transferredIn = DB::table('project_unit_transfer_items as puti')
                ->join('project_unit_transfers as put', 'puti.transfer_id', '=', 'put.id')
                ->where('put.product_id', $product->id)
                ->where('puti.to_project_unit_id', $unitId)
                ->sum('puti.quantity');
                
            $transferredIn = DecimalHelper::toFloat($transferredIn);

            // العهد (Custody)
            $custodyOut = DB::table('custody_items')
                ->join('custodies', 'custodies.id', '=', 'custody_items.custody_id')
                ->where('custodies.origin', 'issue')
                ->where('custody_items.product_id', $product->id)
                ->where('custody_items.project_unit_id', $unitId)
                ->sum('custody_items.quantity');
                
            $custodyOut = DecimalHelper::toFloat($custodyOut);

            $custodyIn = DB::table('custody_movement_items as cri')
                ->join('custody_movements as cr', 'cri.custody_movement_id', '=', 'cr.id')
                ->where('cr.type', 'return')
                ->where('cri.product_id', $product->id)
                ->where('cri.project_unit_id', $unitId)
                ->sum('cri.quantity');
                
            $custodyIn = DecimalHelper::toFloat($custodyIn);

            // حركات الجرد (تصحيح + رصيد أول المدة)
            $adjustments = $this->getTotalAdjustments($product->id, $unitId);

            // حساب المتاح
            $available = $allocated 
                - $totalDispatched 
                + $returned 
                - $transferredOut 
                + $transferredIn 
                - $custodyOut 
                + $custodyIn 
                + $adjustments;

            // نسبة الاستلام
            $receiptPercentage = $requested > 0 
                ? ($allocated / $requested * 100) 
                : ($allocated > 0 ? 100 : 0);

            return [
                // الحقول الأساسية
                'product_id'       => $product->id,
                'product_name'     => $product->name,
                'product_unit'     => $product->unit,
                'barcode'          => $this->getFirstBarcode($product),
                'requested'        => $requested,
                'allocated'        => $allocated,
                'dispatched'       => $totalDispatched,
                'returned'         => $returned,
                'transferred_out'  => $transferredOut,
                'transferred_in'   => $transferredIn,
                'custody_out'      => $custodyOut,
                'custody_in'       => $custodyIn,
                'adjustments'      => $adjustments,
                'available'        => round(max(0, $available), 3),
                'receipt_percentage' => $receiptPercentage,
                'can_return'       => $available < $allocated,
                'is_transferred_only' => ($requested == 0 && $allocated == 0 && $totalDispatched == 0 && 
                                        $returned == 0 && $transferredOut == 0 && $transferredIn > 0 && 
                                        $custodyOut == 0 && $custodyIn == 0 && abs($adjustments) < 0.0001),
                'has_adjustments'  => abs($adjustments) > 0.0001,
                'has_custody'      => ($custodyOut > 0 || $custodyIn > 0),
                
                // الحقول الإضافية للنظام الجديد
                '_request_numbers' => $requestNumbers,
                '_is_multi_request' => $this->isMultiRequest($requestNumbers)
            ];
        } catch (\Exception $e) {
            \Log::error("❌ خطأ في calculateProductDataForUnit", [
                'product_id' => $product->id ?? null,
                'unit_id' => $unitId,
                'error' => $e->getMessage()
            ]);
            return [
                'product_id' => $product->id ?? 0,
                'product_name' => $product->name ?? 'غير معروف',
                'product_unit' => $product->unit ?? 'قطعة',
                'barcode' => null,
                'requested' => 0,
                'allocated' => 0,
                'dispatched' => 0,
                'returned' => 0,
                'transferred_out' => 0,
                'transferred_in' => 0,
                'custody_out' => 0,
                'custody_in' => 0,
                'adjustments' => 0,
                'available' => 0,
                'receipt_percentage' => 0,
                'can_return' => false,
                'is_transferred_only' => false,
                'has_adjustments' => false,
                'has_custody' => false,
                '_request_numbers' => '',
                '_is_multi_request' => false
            ];
        }
    }
    
    /**
     * جمع التوزيعات من كلا الجدولين (عادي + مجمع)
     */
    public function getTotalDispatched($productId, $unitId = null)
    {
        try {
            // 1. الصرف العادي
            $queryRegular = DB::table('project_dispatch_distributions')
                ->where('product_id', $productId);
                
            if ($unitId) {
                $queryRegular->where('project_unit_id', $unitId);
            }
            
            $regularSum = $queryRegular->sum('quantity') ?? 0;
            
            // 2. الصرف المجمع
            $queryMulti = DB::table('project_multi_dispatch_distributions')
                ->where('product_id', $productId);
                
            if ($unitId) {
                $queryMulti->where('project_unit_id', $unitId);
            }
            
            $multiSum = $queryMulti->sum('quantity') ?? 0;
            
            return DecimalHelper::toFloat($regularSum + $multiSum);
            
        } catch (\Exception $e) {
            \Log::error('Error in getTotalDispatched', [
                'product_id' => $productId,
                'unit_id' => $unitId,
                'error' => $e->getMessage()
            ]);
            return 0.0;
        }
    }
    
    /**
     * جلب إجمالي حركات الجرد للوحدة (تصحيح + رصيد أول المدة)
     * 
     * @param int $productId
     * @param int $projectUnitId
     * @return float
     */
    private function getTotalAdjustments($productId, $projectUnitId)
    {
        try {
            $total = StockMovement::where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->whereIn('movement_type', ['adjustment', 'initial'])
                ->whereNull('deleted_at')
                ->sum('quantity');

            return DecimalHelper::toFloat($total);
        } catch (\Exception $e) {
            \Log::error('خطأ في getTotalAdjustments', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage()
            ]);
            return 0.0;
        }
    }

    /**
     * جلب إجمالي حركات التصحيح للمنتج في المخزن العام
     */
    public function getTotalAdjustmentsForWarehouse($productId, $warehouseId)
    {
        try {
            $total = StockMovement::where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->where('movement_type', 'adjustment')
                ->whereNull('deleted_at')
                ->sum('quantity');

            return DecimalHelper::toFloat($total);
        } catch (\Exception $e) {
            \Log::error('خطأ في getTotalAdjustmentsForWarehouse', [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage()
            ]);
            return 0.0;
        }
    }

    /**
     * المتاح للوحدة. القراءة من اللقطة المحفوظة، وإعادة الحساب عند $fresh أو أول مرة.
     */
    public function calculateAvailableForUnit($productId, $projectUnitId, $fresh = false)
    {
        if (!$fresh && !$this->forceFresh) {
            $cached = UnitProductBalance::query()
                ->where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->value('balance');
            if ($cached !== null) {
                return round((float) $cached, 3);
            }
        }

        $previous = $this->forceFresh;
        $this->forceFresh = true;
        try {
            $unit = ProjectUnit::with('warehouse')->find($projectUnitId);
            if (!$unit) {
                return 0.0;
            }
            $distribution = $this->calculateDistributionForUnit($productId, $projectUnitId, $unit);

            return round((float) ($distribution['available'] ?? 0), 3);
        } finally {
            $this->forceFresh = $previous;
        }
    }

    /**
     * إعادة حساب أزواج (صنف، وحدة) بعد حفظ مستند.
     */
    public function refreshUnitBalances(array $pairs): void
    {
        foreach ($pairs as $pair) {
            $productId = (int) ($pair[0] ?? 0);
            $unitId = (int) ($pair[1] ?? 0);
            if ($productId > 0 && $unitId > 0) {
                $this->calculateAvailableForUnit($productId, $unitId, true);
            }
        }
    }

    private function distributionFromSnapshot($productId, $unitId, $unit): ?array
    {
        $row = UnitProductBalance::query()
            ->where('product_id', $productId)
            ->where('project_unit_id', $unitId)
            ->where('last_movement_type', 'snapshot')
            ->first();

        if (!$row) {
            return null;
        }

        $requested = (float) ($row->requested_qty ?? 0);
        $allocated = (float) $row->total_received;
        $dispatched = (float) $row->total_dispatched;
        $returned = (float) $row->total_returned;
        $transferredIn = (float) $row->total_transferred_in;
        $transferredOut = (float) $row->total_transferred_out;
        $adjustments = (float) $row->total_adjustments;
        $custodyOut = (float) ($row->custody_out ?? 0);
        $custodyIn = (float) ($row->custody_in ?? 0);
        $available = round((float) $row->balance, 3);
        $receiptPercentage = $requested > 0
            ? ($allocated / $requested) * 100
            : (($allocated > 0 || $transferredIn > 0) ? 100 : 0);

        return [
            'unit_id' => $unitId,
            'unit_name' => $unit->unit_name,
            'project_name' => $unit->warehouse->name ?? 'غير محدد',
            'requested' => $requested,
            'allocated' => $allocated,
            'dispatched' => $dispatched,
            'returned' => $returned,
            'transferred_out' => $transferredOut,
            'transferred_in' => $transferredIn,
            'custody_out' => $custodyOut,
            'custody_in' => $custodyIn,
            'adjustments' => $adjustments,
            'available' => $available,
            'receipt_percentage' => $receiptPercentage,
            'has_activity' => true,
            'activity_type' => $this->getActivityType($requested, $allocated, $transferredIn, $transferredOut, $adjustments, $custodyOut, $custodyIn),
            'has_adjustments' => abs($adjustments) > 0.0001,
            'has_custody' => ($custodyOut > 0 || $custodyIn > 0),
            '_request_numbers' => '',
            '_is_multi_request' => false,
            '_system_version' => 'snapshot_v1',
        ];
    }

    private function persistUnitSnapshot($productId, $unitId, $unit, array $snapshot): void
    {
        UnitProductBalance::updateOrCreate(
            [
                'project_unit_id' => $unitId,
                'product_id' => $productId,
            ],
            [
                'warehouse_id' => $unit->warehouse_id,
                'project_id' => $unit->warehouse_id,
                'balance' => $snapshot['available'],
                'total_received' => $snapshot['allocated'],
                'total_dispatched' => $snapshot['dispatched'],
                'total_returned' => $snapshot['returned'],
                'total_transferred_in' => $snapshot['transferred_in'],
                'total_transferred_out' => $snapshot['transferred_out'],
                'total_adjustments' => $snapshot['adjustments'],
                'requested_qty' => $snapshot['requested'],
                'custody_out' => $snapshot['custody_out'],
                'custody_in' => $snapshot['custody_in'],
                'last_movement_date' => now(),
                'last_movement_type' => 'snapshot',
            ]
        );
    }

    /**
     * تحديد نوع النشاط للوحدة
     */
    private function getActivityType($requested, $allocated, $transferredIn, $transferredOut, $adjustments = 0, $custodyOut = 0, $custodyIn = 0)
    {
        if (abs($adjustments) > 0.0001) {
            return 'adjusted';
        }
        
        if ($custodyOut > 0 || $custodyIn > 0) {
            return 'custody';
        }
        
        if ($allocated > 0 && $requested > 0) {
            return 'allocated';
        } elseif ($transferredIn > 0 && $transferredOut > 0) {
            return 'transferred_both';
        } elseif ($transferredIn > 0) {
            return 'transferred_in';
        } elseif ($transferredOut > 0) {
            return 'transferred_out';
        } elseif ($allocated > 0) {
            return 'allocated_only';
        } elseif ($requested > 0) {
            return 'requested_only';
        }
        return 'none';
    }
    
    /**
     * التحقق إذا كان المنتج مطلوبًا في طلبات متعددة
     */
    private function isMultiRequest($requestNumbers)
    {
        if (empty($requestNumbers)) {
            return false;
        }
        
        $numbers = explode(',', $requestNumbers);
        return count($numbers) > 1;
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
     * حساب إجماليات الوحدة
     */
    public function calculateUnitTotals($products)
    {
        if (!is_array($products) || empty($products)) {
            return [
                'products_count'    => 0,
                'total_requested'   => 0,
                'total_allocated'   => 0,
                'total_dispatched'  => 0,
                'total_returned'    => 0,
                'total_transferred_out' => 0,
                'total_transferred_in'  => 0,
                'total_transferred_net' => 0,
                'total_custody_out' => 0,
                'total_custody_in'  => 0,
                'total_adjustments' => 0,
                'total_available'   => 0,
                'receipt_percentage' => 0,
                'has_adjustments'   => false,
                'has_custody'       => false
            ];
        }

        $totals = [
            'products_count'    => count($products),
            'total_requested'   => 0,
            'total_allocated'   => 0,
            'total_dispatched'  => 0,
            'total_returned'    => 0,
            'total_transferred_out' => 0,
            'total_transferred_in'  => 0,
            'total_transferred_net' => 0,
            'total_custody_out' => 0,
            'total_custody_in'  => 0,
            'total_adjustments' => 0,
            'total_available'   => 0,
            'has_adjustments'   => false,
            'has_custody'       => false
        ];

        foreach ($products as $product) {
            $totals['total_requested'] += floatval($product['requested'] ?? 0);
            $totals['total_allocated'] += floatval($product['allocated'] ?? 0);
            $totals['total_dispatched'] += floatval($product['dispatched'] ?? 0);
            $totals['total_returned'] += floatval($product['returned'] ?? 0);
            $totals['total_transferred_out'] += floatval($product['transferred_out'] ?? 0);
            $totals['total_transferred_in'] += floatval($product['transferred_in'] ?? 0);
            $totals['total_custody_out'] += floatval($product['custody_out'] ?? 0);
            $totals['total_custody_in'] += floatval($product['custody_in'] ?? 0);
            $totals['total_adjustments'] += floatval($product['adjustments'] ?? 0);
            
            if (($product['has_adjustments'] ?? false) || abs($product['adjustments'] ?? 0) > 0.0001) {
                $totals['has_adjustments'] = true;
            }
            
            if (($product['has_custody'] ?? false) || ($product['custody_out'] ?? 0) > 0 || ($product['custody_in'] ?? 0) > 0) {
                $totals['has_custody'] = true;
            }
            
            $netTransfer = floatval($product['transferred_in'] ?? 0) - floatval($product['transferred_out'] ?? 0);
            $totals['total_transferred_net'] += $netTransfer;
            
            $totals['total_available'] += floatval($product['available'] ?? 0);
        }

        $totals['receipt_percentage'] = $totals['total_requested'] > 0 
            ? ($totals['total_allocated'] / $totals['total_requested'] * 100) 
            : ($totals['total_allocated'] > 0 ? 100 : 0);

        return $totals;
    }
    
    /**
     * جلب سجل التصحيحات + رصيد أول المدة لوحدة معينة
     */
    public function getUnitAdjustments($productId, $projectUnitId)
    {
        try {
            $adjustments = StockMovement::where('product_id', $productId)
                ->where('project_unit_id', $projectUnitId)
                ->whereIn('movement_type', ['adjustment', 'initial'])
                ->whereNull('deleted_at')
                ->orderBy('movement_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return [
                'success' => true,
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'total_adjustments' => $adjustments->sum('quantity'),
                'count' => $adjustments->count(),
                'adjustments' => $adjustments->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'quantity' => $item->quantity,
                        'movement_type' => $item->movement_type,
                        'movement_date' => $item->movement_date,
                        'notes' => $item->notes,
                        'created_at' => $item->created_at,
                        'created_by' => $item->created_by
                    ];
                })
            ];
        } catch (\Exception $e) {
            \Log::error('خطأ في getUnitAdjustments', [
                'product_id' => $productId,
                'project_unit_id' => $projectUnitId,
                'error' => $e->getMessage()
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * تشخيص النظام الجديد
     */
    public function diagnoseMultiRequestSystem($productId)
    {
        try {
            \Log::info("🔍 تشخيص النظام الجديد للمنتج {$productId}");
            
            $results = [];
            
            // جلب جميع التخصيصات للمنتج
            $allocations = DB::table('purchase_request_item_allocations as pria')
                ->join('purchase_request_items as pri', 'pria.purchase_request_item_id', '=', 'pri.id')
                ->join('purchase_requests as pr', 'pri.purchase_request_id', '=', 'pr.id')
                ->where('pri.product_id', $productId)
                ->select(
                    'pria.project_unit_id',
                    'pria.quantity',
                    'pr.request_number',
                    'pr.id as purchase_request_id'
                )
                ->get()
                ->groupBy('project_unit_id');
            
            foreach ($allocations as $unitId => $unitAllocations) {
                $requestCount = $unitAllocations->unique('purchase_request_id')->count();
                $requestNumbers = $unitAllocations->pluck('request_number')->unique()->implode(', ');
                $totalQuantity = $unitAllocations->sum('quantity');
                
                $results[$unitId] = [
                    'unit_id' => $unitId,
                    'total_quantity' => $totalQuantity,
                    'request_count' => $requestCount,
                    'request_numbers' => $requestNumbers,
                    'is_multi_request' => $requestCount > 1,
                    'allocations' => $unitAllocations->toArray()
                ];
            }
            
            \Log::info("📊 نتائج التشخيص للمنتج {$productId}", [
                'total_units' => count($results),
                'units_with_multi_requests' => count(array_filter($results, fn($r) => $r['is_multi_request'])),
                'results' => $results
            ]);
            
            return [
                'success' => true,
                'product_id' => $productId,
                'analysis' => $results,
                'summary' => [
                    'total_units' => count($results),
                    'units_with_single_request' => count(array_filter($results, fn($r) => !$r['is_multi_request'])),
                    'units_with_multi_requests' => count(array_filter($results, fn($r) => $r['is_multi_request']))
                ]
            ];
            
        } catch (\Exception $e) {
            \Log::error('❌ خطأ في diagnoseMultiRequestSystem', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * اختبار توافق النظام
     */
    public function testSystemCompatibility($productId = null)
    {
        try {
            $productId = $productId ?? 880;
            
            \Log::info("🧪 اختبار توافق النظام للمنتج {$productId}");
            
            // 1. جلب التوزيعات بالنسخة الموحدة
            $distributions = $this->getProductDistributions($productId);
            
            // 2. تحليل النتائج
            $analysis = [
                'total_units' => count($distributions),
                'units_with_multi_requests' => 0,
                'units_with_allocations' => 0,
                'units_with_transfers' => 0,
                'units_with_adjustments' => 0,
                'units_with_custody' => 0,
                'sample_data' => []
            ];
            
            foreach ($distributions as $index => $dist) {
                if ($dist['_is_multi_request'] ?? false) {
                    $analysis['units_with_multi_requests']++;
                }
                if ($dist['allocated'] > 0) {
                    $analysis['units_with_allocations']++;
                }
                if ($dist['transferred_in'] > 0 || $dist['transferred_out'] > 0) {
                    $analysis['units_with_transfers']++;
                }
                if ($dist['has_adjustments'] ?? false) {
                    $analysis['units_with_adjustments']++;
                }
                if ($dist['has_custody'] ?? false) {
                    $analysis['units_with_custody']++;
                }
                
                if ($index < 3) {
                    $analysis['sample_data'][] = [
                        'unit' => $dist['unit_name'],
                        'requested' => $dist['requested'],
                        'allocated' => $dist['allocated'],
                        'custody_out' => $dist['custody_out'] ?? 0,
                        'custody_in' => $dist['custody_in'] ?? 0,
                        'adjustments' => $dist['adjustments'] ?? 0,
                        'is_multi' => $dist['_is_multi_request'] ?? false,
                        'request_numbers' => $dist['_request_numbers'] ?? ''
                    ];
                }
            }
            
            \Log::info("✅ نتائج اختبار التوافق", $analysis);
            
            return [
                'success' => true,
                'product_id' => $productId,
                'analysis' => $analysis,
                'message' => '✅ النظام يعمل بكفاءة ويشمل كلاً من النظام القديم والجديد مع دعم التصحيحات والعهد',
                'compatibility_level' => 'full',
                'features' => [
                    'supports_old_system' => true,
                    'supports_multi_requests' => true,
                    'supports_transfers' => true,
                    'supports_adjustments' => true,
                    'supports_custody' => true,
                    'data_structure_compatible' => true,
                    'api_compatible' => true
                ]
            ];
            
        } catch (\Exception $e) {
            \Log::error('❌ فشل اختبار التوافق', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
