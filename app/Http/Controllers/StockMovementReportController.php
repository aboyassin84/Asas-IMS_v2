<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Models\User;
use App\Models\ProjectUnit;
use Illuminate\Http\Request;

class StockMovementReportController extends Controller
{
    public function index(Request $request)
    {
        ini_set('memory_limit', '768M');
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $userWarehouses = $user->warehouses;
        $userWarehouseIds = $userWarehouses->pluck('id');

        // تواريخ افتراضية
        $fromDate = $request->from_date ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();

        // بناء الاستعلام — نفس الصفوف والعلاقات، بأعمدة أضيق وفهرس التاريخ
        $query = StockMovement::query()
            ->select([
                'id',
                'product_id',
                'warehouse_id',
                'transfer_id',
                'custody_id',
                'goods_receipt_id',
                'purchase_order_id',
                'project_dispatch_id',
                'project_multi_dispatch_id',
                'project_dispatch_return_id',
                'project_unit_id',
                'quantity',
                'movement_type',
                'movement_date',
                'created_by',
                'updated_at',
            ])
            ->with([
                'product:id,name,unit,barcodes',
                'warehouse:id,name',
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
            ])
            ->whereIn('warehouse_id', $userWarehouseIds)
            ->where('movement_date', '>=', $fromDate)
            ->where('movement_date', '<=', $toDate);

        // فلترة المخزن
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        // فلترة الصنف
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // فلترة نوع الحركة
        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }

        // فلترة وحدة المشروع (تشمل المرتجعات أيضاً)
        if ($request->filled('project_unit_id')) {
            $selectedUnitQuery = ProjectUnit::where('id', $request->project_unit_id)
                ->whereIn('warehouse_id', $userWarehouseIds);
            if ($request->filled('warehouse_id')) {
                $selectedUnitQuery->where('warehouse_id', $request->warehouse_id);
            }
            $selectedUnitId = $selectedUnitQuery->value('id');

            if ($selectedUnitId) {
                $query->where(function ($q) use ($selectedUnitId) {
                    $q->where('project_unit_id', $selectedUnitId)
                        ->orWhereHas('dispatchNote', function ($q) use ($selectedUnitId) {
                            $q->where('project_unit_id', $selectedUnitId);
                        })->orWhereHas('dispatchReturnNote', function ($q) use ($selectedUnitId) {
                            $q->where('project_unit_id', $selectedUnitId);
                        });
                });
            }
        }

        $movements = $query->orderBy('updated_at', 'desc')
            ->limit(10000)
            ->get();

        $inCount = 0;
        $outCount = 0;
        $reportRows = [];
        foreach ($movements as $index => $movement) {
            $quantity = (float) $movement->quantity;
            if ($quantity > 0) {
                $inCount++;
            } elseif ($quantity < 0) {
                $outCount++;
            }
            $reportRows[] = $this->formatReportRow($index + 1, $movement, $quantity);
        }
        $movementsCount = $movements->count();
        unset($movements);

        // جلب البيانات للقوائم المنسدلة
        $products = Product::select('id', 'name', 'barcodes')->orderBy('name')->get();
        $projectUnits = ProjectUnit::select('id', 'unit_name', 'warehouse_id')
            ->whereIn('warehouse_id', $userWarehouseIds)
            ->orderBy('unit_name')
            ->get();

        return view('stock_movements_report', compact(
            'reportRows',
            'movementsCount',
            'inCount',
            'outCount',
            'products',
            'userWarehouses',
            'projectUnits'
        ));
    }

    private function formatReportRow(int $rowNumber, StockMovement $movement, float $quantity): array
    {
        $typeMeta = $this->movementTypeMeta($movement->movement_type);
        $barcodes = is_array($movement->product?->barcodes) ? $movement->product->barcodes : [];
        $barcodeText = count($barcodes) ? implode(' - ', $barcodes) : 'غير محدد';
        $qtyClass = $quantity < 0 ? 'bg-danger' : 'bg-success';
        $qtyIcon = $quantity < 0 ? 'fa-arrow-down' : 'fa-arrow-up';
        $dateFull = \Illuminate\Support\Carbon::parse($movement->movement_date)->format('Y-m-d');
        $dateShort = \Illuminate\Support\Carbon::parse($movement->movement_date)->format('d-m');
        $warehouseText = $this->formatWarehouseName($movement->warehouse?->name);
        $productText = $movement->product?->name ?? '—';
        $unitText = $movement->product?->unit ?? 'ــــــ';
        $qtyText = (string) $movement->quantity;
        $noteText = $this->formatNoteText($movement);
        $supplierText = $this->formatSupplierText($movement);
        $poText = $movement->purchaseOrder?->order_number ?: 'ــــــ';
        $projectUnitText = $this->formatProjectUnitText($movement);
        $userText = $movement->user?->name ?? 'نظام';

        $typeHtml = '<span class="badge ' . $typeMeta['class'] . '">' . e($typeMeta['label']) . '</span>';
        $noteHtml = $this->formatNoteHtml($movement);
        $productHtml = '<span class="cell-text"><i class="fas fa-cube text-info me-1"></i>' . e($productText) . '</span>';
        $barcodeHtml = $barcodeText === 'غير محدد'
            ? '<span class="text-muted">غير محدد</span>'
            : '<span class="badge bg-secondary">' . e($barcodeText) . '</span>';
        $qtyHtml = '<span class="badge ' . $qtyClass . ' fs-6"><i class="fas ' . $qtyIcon . ' me-1"></i>'
            . e($qtyText) . '</span>';
        $unitHtml = '<span class="badge bg-light text-dark">' . e($unitText) . '</span>';
        $supplierHtml = $this->formatSupplierHtml($movement);
        $poHtml = $movement->purchaseOrder
            ? '<span class="badge bg-secondary"><i class="fas fa-file-invoice me-1"></i>' . e($poText) . '</span>'
            : '<span class="text-muted">ــــــ</span>';

        return [
            'display' => [
                $rowNumber,
                '<span class="cell-date" title="' . e($dateFull) . '">' . e($dateShort) . '</span>',
                '<span class="cell-text"><i class="fas fa-warehouse text-success me-1"></i>' . e($warehouseText) . '</span>',
                $this->stackCell($typeHtml, $noteHtml),
                $this->stackCell($productHtml, $barcodeHtml),
                $this->stackCell($qtyHtml, $unitHtml),
                $this->stackCell($supplierHtml, $poHtml),
                $this->formatProjectUnitHtml($movement),
                '<span class="cell-user"><i class="fas fa-user me-1"></i>' . e($userText) . '</span>',
            ],
            'excel' => [
                $rowNumber,
                $dateFull,
                $warehouseText,
                $typeMeta['label'],
                $noteText,
                $barcodeText,
                $productText,
                $unitText,
                $qtyText,
                $supplierText,
                $poText,
                $projectUnitText,
                $userText,
            ],
        ];
    }

    private function stackCell(string $topHtml, string $bottomHtml): string
    {
        return '<div class="cell-stack"><div>' . $topHtml . '</div><div class="cell-stack-sub">' . $bottomHtml . '</div></div>';
    }

    private function formatWarehouseName(?string $warehouseName): string
    {
        if (!$warehouseName) {
            return '—';
        }
        if (str_starts_with($warehouseName, 'مخزن ')) {
            $warehouseName = substr($warehouseName, strlen('مخزن '));
        }
        return preg_replace('/\s*\(.*\)/', '', $warehouseName) ?: $warehouseName;
    }

    private function movementTypeMeta(?string $type): array
    {
        $labels = [
            'initial' => 'رصيد أول المدة',
            'adjustment' => 'تصحيح جرد المخزن',
            'incoming' => 'تحويل من مخزن',
            'outgoing' => 'تحويل إلى مخزن',
            'Sales' => 'ف . بيع',
            'Purchases' => 'ف . شراء',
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
            'Project Dispatch Return' => 'مرتجع إذن صرف',
            'Project Dispatch' => 'إذن صرف',
            'Project Multi Dispatch' => 'إذن صرف مجمع',
            'warehouse_transfer_out' => 'تحويل من المخزن',
            'warehouse_transfer_in' => 'تحويل الى المخزن',
        ];

        $class = 'bg-info';
        if (in_array($type, [
            'incoming', 'Purchases', 'CustodyReturn', 'Purchase Return',
            'Return', 'Return (Composite)', 'Return Adjustment', 'Return Adjustment (Composite)',
            'Purchase Order Receipt',
        ], true)) {
            $class = 'bg-success';
        } elseif (in_array($type, [
            'outgoing', 'Sales', 'dispatch', 'Custody', 'Dispatch',
            'Dispatch Reversal', 'Return Reversal', 'Return Reversal (Composite)',
            'Project Dispatch', 'Project Multi Dispatch',
        ], true)) {
            $class = 'bg-danger';
        } elseif (in_array($type, [
            'initial', 'adjustment', 'Dispatch Adjustment', 'Project Dispatch Return',
        ], true)) {
            $class = 'bg-warning';
        }

        return [
            'label' => $labels[$type] ?? ($type ?: ''),
            'class' => $class,
        ];
    }

    private function formatNoteText(StockMovement $movement): string
    {
        return $movement->dispatchNote?->note_number
            ?? $movement->dispatchReturnNote?->return_number
            ?? $movement->custody?->custody_number
            ?? $movement->purchaseInvoice?->invoice_number
            ?? $movement->saleInvoice?->invoice_number
            ?? $movement->transfer?->invoice_number
            ?? $movement->goodsReceipt?->receipt_number
            ?? $movement->purchaseOrder?->order_number
            ?? $movement->projectDispatch?->dispatch_number
            ?? $movement->projectMultiDispatch?->dispatch_number
            ?? $movement->projectDispatchReturn?->return_number
            ?? 'ــــــ';
    }

    private function formatSupplierText(StockMovement $movement): string
    {
        return $movement->purchaseInvoice?->supplier?->name
            ?? $movement->goodsReceipt?->supplier?->name
            ?? $movement->purchaseOrder?->supplier?->name
            ?? 'ــــــ';
    }

    private function formatProjectUnitText(StockMovement $movement): string
    {
        return $movement->dispatchNote?->projectUnit?->unit_name
            ?? $movement->dispatchReturnNote?->projectUnit?->unit_name
            ?? $movement->projectUnit?->unit_name
            ?? 'ــــــ';
    }

    private function formatNoteHtml(StockMovement $movement): string
    {
        if ($movement->dispatchNote?->note_number) {
            return $this->noteBadge('bg-primary', $movement->dispatchNote->note_number);
        }
        if ($movement->dispatchReturnNote?->return_number) {
            return $this->noteBadge('bg-warning text-dark', $movement->dispatchReturnNote->return_number);
        }
        if ($movement->custody?->custody_number) {
            return $this->noteBadge('bg-info', $movement->custody->custody_number);
        }
        if ($movement->purchaseInvoice?->invoice_number) {
            return $this->noteBadge('bg-success', $movement->purchaseInvoice->invoice_number);
        }
        if ($movement->saleInvoice?->invoice_number) {
            return $this->noteBadge('bg-warning text-dark', $movement->saleInvoice->invoice_number);
        }
        if ($movement->transfer?->invoice_number) {
            return $this->noteBadge('bg-secondary', $movement->transfer->invoice_number);
        }
        if ($movement->goodsReceipt?->receipt_number) {
            return $this->noteBadge('bg-info', $movement->goodsReceipt->receipt_number);
        }
        if ($movement->purchaseOrder?->order_number) {
            return $this->noteBadge('bg-secondary', $movement->purchaseOrder->order_number);
        }
        if ($movement->projectDispatch?->dispatch_number) {
            return $this->noteBadge('bg-primary', $movement->projectDispatch->dispatch_number);
        }
        if ($movement->projectMultiDispatch?->dispatch_number) {
            return $this->noteBadge('bg-primary', $movement->projectMultiDispatch->dispatch_number);
        }
        if ($movement->projectDispatchReturn?->return_number) {
            return $this->noteBadge('bg-warning text-dark', $movement->projectDispatchReturn->return_number);
        }
        return '<span class="text-muted">ــــــ</span>';
    }

    private function noteBadge(string $class, string $number): string
    {
        return '<span class="badge cell-note ' . $class . '">' . e($number) . '</span>';
    }

    private function formatSupplierHtml(StockMovement $movement): string
    {
        $name = $movement->purchaseInvoice?->supplier?->name
            ?? $movement->goodsReceipt?->supplier?->name
            ?? $movement->purchaseOrder?->supplier?->name;

        if ($name) {
            return '<span class="cell-text"><i class="fas fa-truck text-info me-1"></i>' . e($name) . '</span>';
        }
        return '<span class="text-muted">ــــــ</span>';
    }

    private function formatProjectUnitHtml(StockMovement $movement): string
    {
        if ($movement->dispatchNote?->projectUnit) {
            return '<span class="cell-text"><i class="fas fa-building text-warning me-1"></i>'
                . e($movement->dispatchNote->projectUnit->unit_name) . '</span>';
        }
        if ($movement->dispatchReturnNote?->projectUnit) {
            return '<span class="cell-text"><i class="fas fa-building text-info me-1"></i>'
                . e($movement->dispatchReturnNote->projectUnit->unit_name) . '</span>';
        }
        if ($movement->projectUnit) {
            return '<span class="cell-text"><i class="fas fa-building text-secondary me-1"></i>'
                . e($movement->projectUnit->unit_name) . '</span>';
        }
        return '<span class="text-muted">ــــــ</span>';
    }
}