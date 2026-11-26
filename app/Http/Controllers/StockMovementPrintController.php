<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Models\Category;
use App\Models\Warehouse;
use App\Models\ProjectUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockMovementPrintController extends Controller
{
    /**
     * صفحة واحدة: فلاتر + تقرير + طباعة
     */
    public function index(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        $userWarehouses = $user->warehouses;
        $userWarehouseIds = $userWarehouses->pluck('id')->toArray();

        // ===== القوائم المنسدلة =====
        $products = Product::where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'barcodes', 'category_id']);

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $projectUnits = ProjectUnit::select('id', 'unit_name', 'warehouse_id')
            ->whereIn('warehouse_id', $userWarehouseIds)
            ->orderBy('unit_name')
            ->get();
        $movementTypes = $this->getMovementTypes();

        // ===== الفلاتر =====
        $fromDate = $request->from_date ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();
        $warehouseIds = $request->warehouse_ids ?? $userWarehouseIds;
        $movementTypesSelected = $request->movement_types ?? [];
        $productIds = $request->product_ids ?? [];
        $categoryIds = $request->category_ids ?? [];
        $projectUnitIds = $request->project_unit_ids ?? [];
        $groupBy = $request->group_by ?? 'category';

        // ✅ استخدم المخازن المختارة كما هي (بدون array_intersect)
        // هذا يحل مشكلة الفرق 95 وحدة
        if (empty($warehouseIds)) {
            $warehouseIds = $userWarehouseIds;
        }

        $groupedData = [];
        $statistics = $this->emptyStats();
        $hasFiltered = $request->has('from_date');
        $showItems = !in_array($groupBy, ['category', 'warehouse']);

        // ===== جلب البيانات عند وجود فلترة =====
        if ($hasFiltered) {
            $with = [
                'product:id,name,unit,barcodes,category_id,price',
                'product.category:id,name',
                'warehouse:id,name',
            ];

            if ($showItems) {
                $with = array_merge($with, [
                    'user:id,name',
                    'purchaseInvoice:id,invoice_number,supplier_id',
                    'purchaseInvoice.supplier:id,name',
                    'saleInvoice:id,invoice_number',
                    'dispatchNote:id,note_number,project_unit_id',
                    'dispatchNote.projectUnit:id,unit_name',
                    'dispatchReturnNote:id,return_number,project_unit_id',
                    'dispatchReturnNote.projectUnit:id,unit_name',
                    'custody:id,custody_number',
                    'transfer:id,invoice_number',
                    'goodsReceipt:id,receipt_number,supplier_id',
                    'goodsReceipt.supplier:id,name',
                    'purchaseOrder:id,order_number,supplier_id',
                    'purchaseOrder.supplier:id,name',
                    'projectDispatch:id,dispatch_number',
                    'projectMultiDispatch:id,dispatch_number',
                    'projectDispatchReturn:id,return_number',
                    'projectUnit:id,unit_name',
                ]);
            }

            $query = StockMovement::with($with)
            ->whereIn('warehouse_id', $warehouseIds)
            ->where('movement_date', '>=', $fromDate)
            ->where('movement_date', '<=', $toDate);

            // فلتر أنواع الحركات
            if (!empty($movementTypesSelected)) {
                $query->whereIn('movement_type', $movementTypesSelected);
            }

            // فلتر الأصناف
            if (!empty($productIds)) {
                $query->whereIn('product_id', $productIds);
            }

            // فلتر الفئات
            if (!empty($categoryIds)) {
                $query->whereIn(
                    'product_id',
                    Product::query()->whereIn('category_id', $categoryIds)->select('id')
                );
            }

            // فلتر وحدات المشروع
            if (!empty($projectUnitIds)) {
                $query->where(function ($q) use ($projectUnitIds) {
                    $q->whereHas('dispatchNote', fn($q) => $q->whereIn('project_unit_id', $projectUnitIds))
                      ->orWhereHas('dispatchReturnNote', fn($q) => $q->whereIn('project_unit_id', $projectUnitIds))
                      ->orWhereIn('project_unit_id', $projectUnitIds);
                });
            }

            $movements = $query->orderBy('movement_date', 'desc')->get();

            // ===== جلب الأسعار من الفيو — نفس المصدر السابق =====
            $movementIds = $movements->pluck('id')->toArray();
            $prices = [];

            if (!empty($movementIds)) {
                foreach (array_chunk($movementIds, 1000) as $chunk) {
                    $priceData = DB::table('stock_movements_full')
                        ->whereIn('id', $chunk)
                        ->select('id as ref_id', 'unit_price', 'total_amount')
                        ->get();

                    foreach ($priceData as $price) {
                        $prices[$price->ref_id] = [
                            'unit_price'   => (float) ($price->unit_price ?? 0),
                            'total_amount' => (float) ($price->total_amount ?? 0),
                        ];
                    }
                }

                // Fallback: لو ما وجدنا أسعار → استخدم سعر المنتج مباشرة
                if (empty($prices)) {
                    foreach ($movements as $movement) {
                        $unitPrice = (float) ($movement->product?->price ?? 0);
                        $prices[$movement->id] = [
                            'unit_price'   => $unitPrice,
                            'total_amount' => abs((float) $movement->quantity) * $unitPrice,
                        ];
                    }
                }
            }

            $groupedData = $this->groupMovements($movements, $prices, $groupBy, $showItems);
            $statistics = $this->calculateStatistics($movements, $prices);
            unset($movements, $prices, $movementIds);
        }

        // ===== معلومات الفلاتر للعرض =====
        $filterInfo = [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'warehouses' => Warehouse::whereIn('id', $warehouseIds)->pluck('name')->toArray(),
            'movement_types' => !empty($movementTypesSelected)
                ? array_map(fn($t) => $this->getMovementTypeLabel($t), $movementTypesSelected)
                : ['جميع الأنواع'],
            'products' => !empty($productIds)
                ? Product::whereIn('id', $productIds)->pluck('name')->toArray()
                : ['جميع الأصناف'],
            'categories' => !empty($categoryIds)
                ? Category::whereIn('id', $categoryIds)->pluck('name')->toArray()
                : ['جميع الفئات'],
            'group_by' => $this->getGroupByLabel($groupBy),
        ];

        return view('stock_movements.report_print_single', compact(
            'userWarehouses',
            'products',
            'categories',
            'projectUnits',
            'movementTypes',
            'groupedData',
            'statistics',
            'filterInfo',
            'groupBy',
            'fromDate',
            'toDate',
            'warehouseIds',
            'movementTypesSelected',
            'productIds',
            'categoryIds',
            'projectUnitIds',
            'hasFiltered'
        ));
    }

    /**
     * تجميع الحركات
     *
     * @param  bool  $showItems  true = إضافة تفاصيل كل حركة، false = ملخص فقط
     */
    private function groupMovements($movements, $prices, $groupBy, $showItems = true)
    {
        $grouped = [];

        foreach ($movements as $movement) {
            $key = '';
            $label = '';
            $subLabel = '';

            switch ($groupBy) {
                case 'category':
                    $category = $movement->product?->category;
                    $key = $category?->id ?? 'uncategorized';
                    $label = $category?->name ?? 'بدون فئة';
                    break;

                case 'product':
                    $key = $movement->product_id ?? 'unknown';
                    $label = $movement->product?->name ?? 'غير محدد';
                    $subLabel = $movement->product?->barcodes
                        ? (is_array($movement->product->barcodes)
                            ? implode(' - ', $movement->product->barcodes)
                            : $movement->product->barcodes)
                        : '';
                    break;

                case 'warehouse':
                    $key = $movement->warehouse_id ?? 'unknown';
                    $label = $movement->warehouse?->name ?? 'غير محدد';
                    break;

                case 'movement_type':
                    $key = $movement->movement_type;
                    $label = $this->getMovementTypeLabel($movement->movement_type);
                    break;

                default:
                    $key = 'all';
                    $label = 'الكل';
            }

            // تهيئة المجموعة عند أول ظهور
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'sub_label' => $subLabel,
                    'items' => [],
                    'total_in' => 0,
                    'total_out' => 0,
                    'total_net' => 0,
                    'total_value' => 0,
                    'count' => 0,
                    'product_ids' => [],
                    'warehouse_ids' => [],
                ];
            }

            // حساب القيم
            $price = $prices[$movement->id] ?? ['unit_price' => 0, 'total_amount' => 0];
            $quantity = (float) $movement->quantity;
            $unitPrice = $price['unit_price'];
            $totalAmount = abs($price['total_amount']) ?: (abs($quantity) * $unitPrice);

            if ($quantity > 0) {
                $grouped[$key]['total_in'] += $quantity;
            } else {
                $grouped[$key]['total_out'] += abs($quantity);
            }

            $grouped[$key]['total_net']   += $quantity;
            $grouped[$key]['total_value'] += abs($totalAmount);
            $grouped[$key]['count']++;

            // الأصناف والمخازن الفريدة
            if ($movement->product_id && !in_array($movement->product_id, $grouped[$key]['product_ids'])) {
                $grouped[$key]['product_ids'][] = $movement->product_id;
            }
            if ($movement->warehouse_id && !in_array($movement->warehouse_id, $grouped[$key]['warehouse_ids'])) {
                $grouped[$key]['warehouse_ids'][] = $movement->warehouse_id;
            }

            // إضافة التفاصيل فقط لو مطلوبة
            if ($showItems) {
                $grouped[$key]['items'][] = [
                    'id' => $movement->id,
                    'date' => $movement->movement_date,
                    'warehouse' => $movement->warehouse?->name ?? '—',
                    'movement_type' => $movement->movement_type,
                    'movement_type_label' => $this->getMovementTypeLabel($movement->movement_type),
                    'product_name' => $movement->product?->name ?? '—',
                    'product_barcode' => $movement->product?->barcodes
                        ? (is_array($movement->product->barcodes)
                            ? implode(' - ', $movement->product->barcodes)
                            : $movement->product->barcodes)
                        : '',
                    'unit' => $movement->product?->unit ?? '',
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_value' => abs($totalAmount),
                    'reference' => $this->getReferenceNumber($movement),
                    'user' => $movement->user?->name ?? 'نظام',
                    'project_unit' => $this->getProjectUnitName($movement),
                ];
            }
        }

        // حساب عدد الأصناف والمخازن الفريدة
        foreach ($grouped as $key => $item) {
            $grouped[$key]['product_count'] = count($item['product_ids']);
            $grouped[$key]['warehouse_count'] = count($item['warehouse_ids']);
        }

        // ترتيب أبجدي حسب الاسم
        uasort($grouped, fn($a, $b) => strcmp($a['label'], $b['label']));

        return $grouped;
    }

  /**
 * الإحصائيات العامة
 */
private function calculateStatistics($movements, $prices)
{
    $totalIn = 0;
    $totalOut = 0;
    $totalNet = 0;
    $totalValue = 0;
    $totalCount = 0;
    $productIds = [];
    $warehouseIds = [];

    // ✅ اكتشاف نوع الفلتر: هل يشمل الطرفين أم طرفاً واحداً فقط؟
    $types = $movements->pluck('movement_type')->unique()->toArray();
    $hasTransferOut = in_array('warehouse_transfer_out', $types);
    $hasTransferIn  = in_array('warehouse_transfer_in', $types);
    $bothTransferSides = $hasTransferOut && $hasTransferIn;

    foreach ($movements as $movement) {
        $price = $prices[$movement->id] ?? ['unit_price' => 0, 'total_amount' => 0];
        $quantity = (float) $movement->quantity;
        $totalAmount = abs($price['total_amount']) ?: (abs($quantity) * $price['unit_price']);

        // ✅ معالجة تحويلات المخازن
        if ($movement->movement_type === 'warehouse_transfer_out') {
            $totalOut += abs($quantity);
            $totalValue += abs($totalAmount);
            // ✅ نزيد العدد فقط إذا كان الطرفان معروضين (لتجنب العد المزدوج)
            if ($bothTransferSides) {
                $totalCount++;
            } else {
                $totalCount++; // إذا كان الفلتر على out فقط
            }
        } elseif ($movement->movement_type === 'warehouse_transfer_in') {
            $totalIn += abs($quantity);
            // ✅ الحل: إذا كان الطرف المقابل (out) غير موجود في الفلتر → نحسب القيمة والعدد
            if (!$bothTransferSides) {
                $totalValue += abs($totalAmount);
                $totalCount++;
            }
            // إذا كان الطرفان موجودان → لا نضيف (لأن out سيضيفها)
        } else {
            // الحركات العادية
            if ($quantity > 0) {
                $totalIn += $quantity;
            } else {
                $totalOut += abs($quantity); 
            }
            $totalValue += abs($totalAmount);
            $totalCount++;
        }

        $totalNet += $quantity;

        if ($movement->product_id) $productIds[$movement->product_id] = true;
        if ($movement->warehouse_id) $warehouseIds[$movement->warehouse_id] = true;
    }

    return [
        'total_in'         => $totalIn,
        'total_out'        => $totalOut,
        'total_net'        => $totalNet,
        'total_value'      => $totalValue,
        'total_count'      => $totalCount,
        'total_products'   => count($productIds),
        'total_warehouses' => count($warehouseIds),
    ];
}

    /**
     * إحصائيات فارغة
     */
    private function emptyStats()
    {
        return [
            'total_in' => 0,
            'total_out' => 0,
            'total_net' => 0,
            'total_value' => 0,
            'total_count' => 0,
            'total_products' => 0,
            'total_warehouses' => 0,
        ];
    }

    /**
     * استخراج رقم المرجع
     */
    private function getReferenceNumber($movement)
    {
        if ($movement->dispatchNote?->note_number) return $movement->dispatchNote->note_number;
        if ($movement->dispatchReturnNote?->return_number) return $movement->dispatchReturnNote->return_number;
        if ($movement->custody?->custody_number) return $movement->custody->custody_number;
        if ($movement->purchaseInvoice?->invoice_number) return $movement->purchaseInvoice->invoice_number;
        if ($movement->saleInvoice?->invoice_number) return $movement->saleInvoice->invoice_number;
        if ($movement->transfer?->invoice_number) return $movement->transfer->invoice_number;
        if ($movement->goodsReceipt?->receipt_number) return $movement->goodsReceipt->receipt_number;
        if ($movement->purchaseOrder?->order_number) return $movement->purchaseOrder->order_number;
        if ($movement->projectDispatch?->dispatch_number) return $movement->projectDispatch->dispatch_number;
        if ($movement->projectMultiDispatch?->dispatch_number) return $movement->projectMultiDispatch->dispatch_number;
        if ($movement->projectDispatchReturn?->return_number) return $movement->projectDispatchReturn->return_number;
        return '—';
    }

    /**
     * استخراج اسم وحدة المشروع
     */
    private function getProjectUnitName($movement)
    {
        if ($movement->dispatchNote?->projectUnit?->unit_name) return $movement->dispatchNote->projectUnit->unit_name;
        if ($movement->dispatchReturnNote?->projectUnit?->unit_name) return $movement->dispatchReturnNote->projectUnit->unit_name;
        if ($movement->projectUnit?->unit_name) return $movement->projectUnit->unit_name;
        return '—';
    }

 private function getMovementTypeLabel($type)
{
    $labels = [
        'initial' => 'رصيد أول المدة',
        'adjustment' => 'تصحيح جرد المخزن',
        'warehouse_transfer_out' => 'تحويل من المخزن',   // ✅
        'warehouse_transfer_in'  => 'تحويل إلى المخزن',  // ✅
        'Sales' => 'فاتورة بيع',
        'Purchases' => 'فاتورة شراء',
        'dispatch' => 'صرف لأذن',
        'Dispatch' => 'إذن صرف',
        'Dispatch Adjustment' => 'تعديل إذن صرف',
        'Dispatch Reversal' => 'حذف إذن صرف',
        'Return' => 'مرتجع صرف',
        'Return (Composite)' => 'مرتجع صرف (مجمع)',
        'Return Reversal' => 'حذف مرتجع صرف',
        'Return Reversal (Composite)' => 'حذف مرتجع صرف (مجمع)',
        'Return Adjustment' => 'تعديل مرتجع صرف',
        'Return Adjustment (Composite)' => 'تعديل مرتجع صرف (مجمع)',
        'Custody' => 'صرف عهدة',
        'CustodyReturn' => 'مرتجع عهدة',
        'Purchase Return' => 'مرتجع شراء',
        'Purchase Order Receipt' => 'إستلام أمر توريد',
        'Project Dispatch' => 'إذن صرف مشروع',
        'Project Multi Dispatch' => 'إذن صرف مجمع',
        'Project Dispatch Return' => 'مرتجع إذن صرف',
    ];
    return $labels[$type] ?? $type;
}

    /**
     * تسمية طريقة التجميع
     */
    private function getGroupByLabel($groupBy)
    {
        $labels = [
            'category' => 'الفئة',
            'product' => 'الصنف',
            'warehouse' => 'المخزن',
            'movement_type' => 'نوع الحركة',
        ];
        return $labels[$groupBy] ?? 'الفئة';
    }

private function getMovementTypes()
{
    return [
        'initial' => 'رصيد أول المدة',
        'adjustment' => 'تصحيح جرد المخزن',
        'warehouse_transfer_out' => 'تحويل من المخزن',   // ✅ الاسم الحقيقي
        'warehouse_transfer_in'  => 'تحويل إلى المخزن',  // ✅ الاسم الحقيقي
        'Sales' => 'فاتورة بيع',
        'Purchases' => 'فاتورة شراء',
        'Dispatch' => 'إذن صرف',
        'Dispatch Adjustment' => 'تعديل إذن صرف',
        'Dispatch Reversal' => 'حذف إذن صرف',
        'Return' => 'مرتجع صرف',
        'Return (Composite)' => 'مرتجع صرف (مجمع)',
        'Return Reversal' => 'حذف مرتجع صرف',
        'Return Reversal (Composite)' => 'حذف مرتجع صرف (مجمع)',
        'Return Adjustment' => 'تعديل مرتجع صرف',
        'Return Adjustment (Composite)' => 'تعديل مرتجع صرف (مجمع)',
        'Custody' => 'صرف عهدة',
        'CustodyReturn' => 'مرتجع عهدة',
        'Purchase Return' => 'مرتجع شراء',
        'Purchase Order Receipt' => 'إستلام أمر توريد',
        'Project Dispatch' => 'إذن صرف مشروع',
        'Project Multi Dispatch' => 'إذن صرف مجمع',
        'Project Dispatch Return' => 'مرتجع إذن صرف',
    ];
}
}