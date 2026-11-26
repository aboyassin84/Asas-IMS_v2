<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    /**
     * عرض قائمة عروض الأسعار
     */
    public function index(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;
        $warehouseIds = $userWarehouses->pluck('id');

        $statusFilter = $request->get('status', 'all');
        $dateFrom = $request->get('date_from', now()->startOfYear()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $warehouseFilter = $request->get('warehouse_id');
        $search = $request->get('search');
        $typeFilter = $request->get('type', 'all');

        $query = Quotation::with(['purchaseRequests', 'warehouse', 'suppliers', 'items.product', 'createdBy'])
            ->whereIn('warehouse_id', $warehouseIds);

        if ($dateFrom && $dateTo) {
            $query->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($typeFilter !== 'all') {
            $query->where('type', $typeFilter);
        }

        if ($warehouseFilter) {
            $query->where('warehouse_id', $warehouseFilter);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhereHas('purchaseRequests', fn($pr) => $pr->where('request_number', 'like', "%{$search}%"))
                  ->orWhereHas('suppliers', fn($s) => $s->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('items.product', fn($p) => $p->where('name', 'like', "%{$search}%")
                      ->orWhereJsonContains('barcodes', $search));
            });
        }

        $quotations = $query->orderBy('created_at', 'desc')->get(); // كل النتائج

        $stats = [
            'partial_count' => Quotation::whereIn('warehouse_id', $warehouseIds)->where('status', 'partial')->count(),
            'complete_count' => Quotation::whereIn('warehouse_id', $warehouseIds)->where('status', 'complete')->count(),
            'single_count' => Quotation::whereIn('warehouse_id', $warehouseIds)->where('type', 'single')->count(),
            'multi_count' => Quotation::whereIn('warehouse_id', $warehouseIds)->where('type', 'multi')->count(),
            'total_count' => Quotation::whereIn('warehouse_id', $warehouseIds)->count(),
        ];

        return view('quotations.index', compact(
            'quotations', 'statusFilter', 'typeFilter', 'dateFrom', 'dateTo',
            'warehouseFilter', 'search', 'stats', 'userWarehouses'
        ));
    }

    /**
     * عرض نموذج إنشاء عرض سعر جديد (يدعم طلبات متعددة)
     */
    public function create(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;
        
        if ($userWarehouses->isEmpty()) {
            return redirect()->route('quotations.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }
        
        $suppliers = Supplier::get();
        $warehouseIds = $userWarehouses->pluck('id');
        
        // جلب طلبات الشراء المتاحة
        $purchaseRequests = PurchaseRequest::with(['warehouse'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->whereNotIn('status', ['completed', 'cancelled', 'rejected', 'closed'])
            ->where(function($q) {
                $q->whereHas('items', function($itemQuery) {
                    $itemQuery->whereRaw('quantity > COALESCE((
                        SELECT SUM(quotation_items.quantity) 
                        FROM quotation_items 
                        WHERE quotation_items.purchase_request_item_id = purchase_request_items.id
                    ), 0)');
                });
            })
            ->get()
            ->map(function ($pr) {
                // حساب الإحصائيات
                $totalItems = $pr->items()->count();
                
                $remainingItems = DB::table('purchase_request_items as pri')
                    ->where('pri.purchase_request_id', $pr->id)
                    ->whereRaw('pri.quantity > COALESCE(
                        (SELECT SUM(quantity) FROM quotation_items 
                         WHERE purchase_request_item_id = pri.id), 
                        0
                    )')
                    ->count();
                
                $quotedItems = DB::table('purchase_request_items as pri')
                    ->join('quotation_items as qi', 'pri.id', '=', 'qi.purchase_request_item_id')
                    ->where('pri.purchase_request_id', $pr->id)
                    ->distinct('pri.id')
                    ->count();
                
                $pr->total_items_count = $totalItems;
                $pr->remaining_items_count = $remainingItems;
                $pr->quoted_items_count = $quotedItems;
                
                return $pr;
            })
            ->values();
    
        $selectedRequests = collect();
        $pendingItems = collect();
        
        if ($request->has('selected_requests')) {
            $selectedRequestIds = explode(',', $request->get('selected_requests'));
            $selectedRequests = PurchaseRequest::with(['warehouse'])
                ->whereIn('id', $selectedRequestIds)
                ->get();
            
            if ($selectedRequests->isNotEmpty()) {
                // جمع جميع الأصناف المتبقية من جميع الطلبات المختارة
                foreach ($selectedRequests as $request) {
                    $items = PurchaseRequestItem::with(['product'])
                        ->where('purchase_request_id', $request->id)
                        ->get()
                        ->map(function ($item) use ($request) {
                            $quotedTotal = QuotationItem::where('purchase_request_item_id', $item->id)->sum('quantity');
                            $remaining = $item->quantity - $quotedTotal;
                            
                            if ($remaining > 0) {
                                $item->original_quantity = $item->quantity;
                                $item->quoted_quantity = $quotedTotal;
                                $item->remaining_quantity = $remaining;
                                $item->purchase_request_number = $request->request_number; // إضافة رقم الطلب
                                return $item;
                            }
                            
                            return null;
                        })
                        ->filter();
                    
                    $pendingItems = $pendingItems->merge($items);
                }
            }
        }
        
        return view('quotations.create', compact(
            'userWarehouses',
            'suppliers',
            'purchaseRequests',
            'selectedRequests',
            'pendingItems'
        ));
    }

    /**
     * إنشاء عرض سعر جديد (يدعم طلبات متعددة)
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'selected_requests' => 'required|array|min:1',
                'selected_requests.*' => 'exists:purchase_requests,id',
                'warehouse_id' => 'required|exists:warehouses,id',
                'suppliers' => 'required|array|min:1',
                'suppliers.*' => 'exists:suppliers,id',
                'selected_items' => 'required|array|min:1',
                'selected_items.*' => 'exists:purchase_request_items,id',
                'quantities' => 'required|array',
                'quantities.*' => 'numeric|min:0.001',
            ]);

            return DB::transaction(function () use ($request) {
                // التحقق من المخزن
                $userWarehouseIds = auth()->user()->warehouses->pluck('id');
                if (!$userWarehouseIds->contains($request->warehouse_id)) {
                    throw ValidationException::withMessages([
                        'warehouse_id' => 'ليس لديك صلاحية لهذا المخزن'
                    ]);
                }

                // التحقق من أن جميع الطلبات تنتمي لنفس المخزن
                $selectedRequests = PurchaseRequest::whereIn('id', $request->selected_requests)->get();
                foreach ($selectedRequests as $pr) {
                    if ($pr->warehouse_id != $request->warehouse_id) {
                        throw ValidationException::withMessages([
                            'selected_requests' => 'جميع طلبات الشراء يجب أن تنتمي لنفس المخزن المختار'
                        ]);
                    }
                }

                // التحقق من الكميات
                foreach ($request->selected_items as $index => $itemId) {
                    $prItem = PurchaseRequestItem::findOrFail($itemId);
                    $quantity = (float) $request->quantities[$index];
                    
                    $quotedTotal = QuotationItem::where('purchase_request_item_id', $itemId)->sum('quantity');
                    $remainingTotal = $prItem->quantity - $quotedTotal;
                    
                    if ($remainingTotal <= 0) {
                        throw ValidationException::withMessages([
                            "quantities.$index" => "لا توجد كمية متبقية لهذا الصنف"
                        ]);
                    }
                    
                    if ($quantity > $remainingTotal + 0.001) {
                        throw ValidationException::withMessages([
                            "quantities.$index" => "الكمية ({$quantity}) تتجاوز الكمية المتبقية ({$remainingTotal})"
                        ]);
                    }
                }

                // تحديد نوع العرض ونشره
                $type = count($request->selected_requests) > 1 ? 'multi' : 'single';
                $allRemainingSelected = $this->areAllRemainingItemsSelected(
                    $request->selected_requests, 
                    $request->selected_items,
                    $request->quantities  // ✅ موجود بالفعل في الـ Request
                );
                $status = $allRemainingSelected ? 'complete' : 'partial';

                // إنشاء عرض السعر
                $quotation = Quotation::create([
                    'quotation_number' => $this->generateQuotationNumber(),
                    'purchase_request_id' => $request->selected_requests[0],
                    'warehouse_id' => $request->warehouse_id,
                    'notes' => $request->notes ? array_filter($request->notes) : null,
                    'status' => $status,
                    'type' => $type,
                    'created_by' => auth()->id(),
                ]);

                // إرفاق طلبات الشراء
                $quotation->purchaseRequests()->attach($request->selected_requests);

                // إرفاق الموردين
                $quotation->suppliers()->attach($request->suppliers, [
                    'sent' => true,
                    'sent_at' => now()
                ]);

                // إنشاء الأصناف
                foreach ($request->selected_items as $index => $itemId) {
                    $prItem = PurchaseRequestItem::with(['product'])->findOrFail($itemId);
                    $quantity = (float) $request->quantities[$index];
                    
                    QuotationItem::create([
                        'quotation_id' => $quotation->id,
                        'product_id' => $prItem->product_id,
                        'purchase_request_item_id' => $itemId,
                        'quantity' => $quantity,
                        'unit' => $prItem->product->unit ?? 'قطعة',
                        'status' => 'available',
                    ]);
                }

                // تحديث حالات طلبات الشراء
                foreach ($request->selected_requests as $prId) {
                    $purchaseRequest = PurchaseRequest::find($prId);
                    $this->updatePurchaseRequestStatus($purchaseRequest);
                    
                    // إذا اكتمل الطلب بالكامل
                    if ($this->isPurchaseRequestFullyQuoted($prId)) {
                        Quotation::whereHas('purchaseRequests', function($q) use ($prId) {
                            $q->where('purchase_requests.id', $prId);
                        })->update(['status' => 'complete']);
                    }
                }

                return redirect()->route('quotations.index')
                    ->with('success', 'تم إنشاء وإرسال عرض السعر بنجاح!');
            });
            
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput();
                
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء عرض السعر: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'حدث خطأ غير متوقع: ' . $e->getMessage())
                ->withInput();
        }
    }

/**
 * عرض نموذج تعديل عرض السعر (يدعم طلبات متعددة)
 */
public function edit($id)
{
    // 1. جلب عرض السعر مع العلاقات المطلوبة
    $quotation = Quotation::with([
        'purchaseRequests', // ✅ جمع وليس مفرد
        'warehouse',
        'suppliers',
        'items.product',
        'items.purchaseRequestItem.purchaseRequest',
        'createdBy',
        'purchaseOrders.supplier'
    ])->findOrFail($id);
    
    // 2. التحقق من صلاحية الوصول للمخزن
    if (!auth()->user()->warehouses->pluck('id')->contains($quotation->warehouse_id)) {
        return redirect()->route('quotations.index')
            ->with('error', '❌ ليس لديك إذن للوصول إلى هذا العرض.');
    }
    
    // 3. التحقق من إمكانية إضافة/إزالة موردين
    $canAddCheck = $this->canAddSuppliers($quotation->id);
    if (!$canAddCheck['can_add']) {
        return redirect()->route('quotations.show', $id)
            ->with('error', $canAddCheck['message']);
    }
    
    // 4. تجميع الأصناف (كما هو في show)
    $groupedItems = collect();
    foreach ($quotation->items as $item) {
        $productId = $item->product_id;
        $purchaseRequestId = $item->purchaseRequestItem->purchase_request_id ?? null;
        $key = $productId . '_' . $purchaseRequestId;
        
        if (!$groupedItems->has($key)) {
            $groupedItems->put($key, [
                'product' => $item->product,
                'product_id' => $productId,
                'purchase_request_id' => $purchaseRequestId,
                'purchase_request_number' => $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف',
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'notes' => $item->notes,
                'purchase_request_items' => [$item->purchaseRequestItem],
                'item_ids' => [$item->id]
            ]);
        } else {
            $existing = $groupedItems->get($key);
            $existing['quantity'] += (float) $item->quantity;
            $existing['purchase_request_items'][] = $item->purchaseRequestItem;
            $existing['item_ids'][] = $item->id;
            $groupedItems->put($key, $existing);
        }
    }
    $groupedItems = $groupedItems->values();
    
    // 5. إحصائيات الأصناف
    $stats = [
        'total_items' => $groupedItems->count(),
        'total_quantity' => $quotation->items->sum('quantity'),
        'total_original_items' => $quotation->items->count(),
        'suppliers_count' => $quotation->suppliers->count(),
        'purchase_orders_count' => $quotation->purchaseOrders->count(),
        'purchase_requests_count' => $quotation->purchaseRequests->count(), // ✅ جديد
    ];
    
    // 6. جلب جميع الموردين للاختيار منهم
    $suppliers = Supplier::orderBy('name')->get();
    
    // 7. جلب معرفات الموردين الموجودين حالياً في العرض
    $currentSupplierIds = $quotation->suppliers->pluck('id')->toArray();
    
    return view('quotations.edit', compact(
        'quotation',
        'suppliers',
        'currentSupplierIds',
        'groupedItems',
        'stats',
        'canAddCheck'
    ));
}

/**
 * تحديث الموردين فقط
 */
public function update(Request $request, $id)
{
    try {
        $request->validate([
            'suppliers' => 'required|array|min:1',
            'suppliers.*' => 'exists:suppliers,id',
        ]);

        $quotation = Quotation::findOrFail($id);
        
        // التحقق من صلاحية الوصول
        if (!auth()->user()->warehouses->pluck('id')->contains($quotation->warehouse_id)) {
            return redirect()->route('quotations.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا العرض.');
        }
        
        // التحقق من إمكانية إضافة موردين
        $canAddCheck = $this->canAddSuppliers($quotation->id);
        if (!$canAddCheck['can_add']) {
            return redirect()->route('quotations.show', $id)
                ->with('error', $canAddCheck['message']);
        }

        // الحصول على الموردين الحاليين والجدد
        $currentSupplierIds = $quotation->suppliers->pluck('id')->toArray();
        $newSupplierIds = $request->suppliers;
        
        // إضافة الموردين الجدد فقط
        $suppliersToAdd = array_diff($newSupplierIds, $currentSupplierIds);
        if (!empty($suppliersToAdd)) {
            foreach ($suppliersToAdd as $supplierId) {
                $quotation->suppliers()->attach($supplierId, [
                    'sent' => true,
                    'sent_at' => now()
                ]);
            }
        }
        
        // حذف الموردين الذين تم إزالتهم فقط
        $suppliersToRemove = array_diff($currentSupplierIds, $newSupplierIds);
        if (!empty($suppliersToRemove)) {
            foreach ($suppliersToRemove as $supplierId) {
                $hasPurchaseOrders = PurchaseOrder::where([
                    'quotation_id' => $quotation->id,
                    'supplier_id' => $supplierId
                ])->exists();
                
                if (!$hasPurchaseOrders) {
                    $quotation->suppliers()->detach($supplierId);
                }
            }
        }
        
        Log::info('تم تحديث موردين عرض السعر', [
            'quotation_id' => $quotation->id,
            'quotation_number' => $quotation->quotation_number,
            'suppliers_added' => $suppliersToAdd,
            'suppliers_removed' => $suppliersToRemove,
            'updated_by' => auth()->id()
        ]);
        
        return redirect()->route('quotations.show', $quotation->id)
            ->with('success', '✅ تم تحديث الموردين بنجاح!');
        
    } catch (\Exception $e) {
        Log::error('خطأ في تحديث موردين عرض السعر: ' . $e->getMessage());
        return redirect()->back()
            ->with('error', '❌ حدث خطأ: ' . $e->getMessage())
            ->withInput();
    }
}

/**
 * التحقق من إمكانية إضافة موردين لعرض السعر
 */
private function canAddSuppliers($quotationId)
{
    $purchaseOrders = PurchaseOrder::where('quotation_id', $quotationId)->get();
    
    foreach ($purchaseOrders as $order) {
        if (in_array($order->status, ['approved', 'fully_received', 'partially_received'])) {
            return [
                'can_add' => false,
                'message' => 'لا يمكن تعديل الموردين لأن هناك أمر توريد معتمد أو مستلم'
            ];
        }
    }
    
    return ['can_add' => true, 'message' => ''];
}
    /**
     * عرض تفاصيل عرض السعر
     */
    public function show($id)
    {
        $quotation = Quotation::with([
            'purchaseRequests',
            'warehouse',
            'suppliers',
            'items.product',
            'items.purchaseRequestItem.purchaseRequest',
            'createdBy',
            'purchaseOrders.supplier',
            'purchaseOrders.items'
        ])->findOrFail($id);
        
        if (!auth()->user()->warehouses->pluck('id')->contains($quotation->warehouse_id)) {
            return redirect()->route('quotations.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا العرض.');
        }
        
        if (!empty($quotation->notes) && is_string($quotation->notes)) {
            $quotation->notes = json_decode($quotation->notes, true) ?? [$quotation->notes];
        }
        
        // تجميع الأصناف حسب المنتج مع إضافة معلومات الطلب
        $groupedItems = collect();
        
        foreach ($quotation->items as $item) {
            $productId = $item->product_id;
            $purchaseRequestId = $item->purchaseRequestItem->purchase_request_id ?? null;
            $key = $productId . '_' . $purchaseRequestId;
            
            if (!$groupedItems->has($key)) {
                $groupedItems->put($key, [
                    'product' => $item->product,
                    'product_id' => $productId,
                    'purchase_request_id' => $purchaseRequestId,
                    'purchase_request_number' => $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف',
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit,
                    'notes' => $item->notes,
                    'purchase_request_items' => [$item->purchaseRequestItem],
                    'item_ids' => [$item->id]
                ]);
            } else {
                $existing = $groupedItems->get($key);
                $existing['quantity'] += (float) $item->quantity;
                $existing['purchase_request_items'][] = $item->purchaseRequestItem;
                $existing['item_ids'][] = $item->id;
                
                if ($item->notes && !in_array($item->notes, (array)$existing['notes'])) {
                    if (is_array($existing['notes'])) {
                        $existing['notes'][] = $item->notes;
                    } else if ($existing['notes']) {
                        $existing['notes'] = [$existing['notes'], $item->notes];
                    } else {
                        $existing['notes'] = $item->notes;
                    }
                }
                
                $groupedItems->put($key, $existing);
            }
        }
        
        $groupedItems = $groupedItems->values();
        
        $stats = [
            'total_items' => $groupedItems->count(),
            'total_quantity' => $quotation->items->sum('quantity'),
            'total_original_items' => $quotation->items->count(),
            'suppliers_count' => $quotation->suppliers->count(),
            'purchase_orders_count' => $quotation->purchaseOrders->count(),
            'purchase_requests_count' => $quotation->purchaseRequests->count(),
        ];
        
        return view('quotations.show', compact('quotation', 'groupedItems', 'stats'));
    }

    /**
     * طباعة عرض السعر
     */
    /**
 * طباعة عرض السعر
 */
public function print($id)
{
    $quotation = Quotation::with([
        'purchaseRequests',
        'warehouse',
        'suppliers',
        'items.product',
        'items.purchaseRequestItem.purchaseRequest',
        'createdBy'
    ])->findOrFail($id);
    
    if (!auth()->user()->warehouses->pluck('id')->contains($quotation->warehouse_id)) {
        abort(403, 'ليس لديك إذن للوصول إلى هذا العرض.');
    }
    
    if (!empty($quotation->notes)) {
        if (is_string($quotation->notes)) {
            $quotation->notes = json_decode($quotation->notes, true) ?? [$quotation->notes];
        }
    }
    
    // ✅ تجميع الأصناف حسب المنتج فقط (بدون النظر لطلب الشراء)
    $groupedItems = collect();
    
    foreach ($quotation->items as $item) {
        $productId = $item->product_id;
        
        if (!$groupedItems->has($productId)) {
            $groupedItems->put($productId, [
                'product' => $item->product,
                'product_id' => $productId,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'notes' => $item->notes,
                'original_items' => [$item], // حفظ العناصر الأصلية
                'purchase_requests' => collect([$item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف'])
            ]);
        } else {
            $existing = $groupedItems->get($productId);
            $existing['quantity'] += (float) $item->quantity;
            $existing['original_items'][] = $item;
            
            // جمع أرقام طلبات الشراء الفريدة
            $prNumber = $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف';
            if (!$existing['purchase_requests']->contains($prNumber)) {
                $existing['purchase_requests']->push($prNumber);
            }
            
            // جمع الملاحظات
            if ($item->notes && !str_contains($existing['notes'] ?? '', $item->notes)) {
                $existing['notes'] = ($existing['notes'] ?? '') . 
                    ($existing['notes'] ? ' | ' : '') . 
                    $item->notes;
            }
            
            $groupedItems->put($productId, $existing);
        }
    }
    
    $groupedItems = $groupedItems->values();
    
    $company = [
        'name' => config('app.company_name', 'شركتنا'),
        'address' => config('app.company_address', 'عنوان الشركة'),
        'phone' => config('app.company_phone', '0123456789'),
        'logo' => config('app.company_logo', null),
    ];
    
    return view('quotations.print', compact('quotation', 'groupedItems', 'company'));
}

    /**
     * وظائف مساعدة خاصة
     */
    private function areAllRemainingItemsSelected($purchaseRequestIds, $selectedItems, $quantities)
{
    foreach ($purchaseRequestIds as $prId) {
        $pr = PurchaseRequest::with('items')->find($prId);
        
        // ✅ حساب إجمالي الكمية المتبقية في طلب الشراء
        $totalRemainingQty = 0;
        foreach ($pr->items as $item) {
            $quoted = QuotationItem::where('purchase_request_item_id', $item->id)->sum('quantity');
            $totalRemainingQty += ($item->quantity - $quoted);
        }
        
        // ✅ حساب إجمالي الكمية المختارة من هذا الطلب
        $totalSelectedQty = 0;
        foreach ($selectedItems as $index => $itemId) {
            $item = PurchaseRequestItem::find($itemId);
            if ($item && $item->purchase_request_id == $pr->id) {
                $totalSelectedQty += (float) $quantities[$index];
            }
        }
        
        // ✅ مقارنة الكميات وليس الأعداد
        if (abs($totalSelectedQty - $totalRemainingQty) > 0.001) {
            return false;
        }
    }
    
    return true;
}

    private function isPurchaseRequestFullyQuoted($purchaseRequestId)
    {
        $items = PurchaseRequestItem::where('purchase_request_id', $purchaseRequestId)->get();
        
        foreach ($items as $item) {
            $totalQuoted = QuotationItem::where('purchase_request_item_id', $item->id)->sum('quantity');
            
            if ($totalQuoted < $item->quantity) {
                return false;
            }
        }
        
        return true;
    }

    private function updatePurchaseRequestStatus(PurchaseRequest $purchaseRequest)
    {
        if ($purchaseRequest->status === 'pending') {
            $purchaseRequest->update(['status' => 'executing']);
        }
    }

    private function generateQuotationNumber()
    {
        $year = date('y');
        $month = date('m');
        $prefix = "QUOT-{$year}-{$month}-";
        
        $lastQuotation = Quotation::where('quotation_number', 'like', "{$prefix}%")
            ->orderBy('quotation_number', 'desc')
            ->first();
        
        $lastSequentialNumber = $lastQuotation
            ? (int) explode('-', $lastQuotation->quotation_number)[3]
            : 0;
        
        $newSequentialNumber = $lastSequentialNumber + 1;
        return $prefix . str_pad($newSequentialNumber, 4, '0', STR_PAD_LEFT);
    }
    
    /**
 * حذف عرض السعر
 * 
 * @param int $id
 * @return \Illuminate\Http\RedirectResponse
 */
public function destroy($id)
{
    try {
        // جلب عرض السعر مع العلاقات المطلوبة
        $quotation = Quotation::with([
            'purchaseOrders',              // للتأكد من عدم وجود أوامر توريد
            'supplierQuotationResponses',  // للردود من الموردين
            'items',
            'purchaseRequests'
        ])->findOrFail($id);

        // ==================== 1. التحقق من الصلاحيات ====================
        $userWarehouses = auth()->user()->warehouses;
        if (!$userWarehouses->pluck('id')->contains($quotation->warehouse_id)) {
            return redirect()->route('quotations.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        // ==================== 2. التحقق من وجود أوامر توريد واستلامات ====================
        $hasOrders = $quotation->purchaseOrders()->exists();
        $hasReceipts = false;
        
        if ($hasOrders) {
            foreach ($quotation->purchaseOrders as $order) {
                if ($order->goodsReceipts()->exists()) {
                    $hasReceipts = true;
                    break;
                }
            }
        }
        
        // ✅ لا يمكن حذف عرض له أوامر توريد (حتى لو كانت مكتملة)
        if ($hasOrders) {
            $ordersCount = $quotation->purchaseOrders()->count();
            if ($hasReceipts) {
                return redirect()->route('quotations.show', $quotation->id)
                    ->with('error', "❌ لا يمكن حذف عرض السعر لوجود أوامر توريد تم استلامها.");
            }
            return redirect()->route('quotations.show', $quotation->id)
                ->with('error', "❌ لا يمكن حذف عرض السعر لوجود {$ordersCount} أمر/أوامر توريد مرتبطة به.");
        }

        // حفظ البيانات للتسجيل
        $quotationNumber = $quotation->quotation_number;
        $quotationId = $quotation->id;
        $purchaseRequestIds = $quotation->purchaseRequests->pluck('id')->toArray();
        $hadResponses = $quotation->supplierQuotationResponses()->exists();

        DB::transaction(function () use ($quotation, $purchaseRequestIds) {
            
            // ==================== 3. تحديث حالة طلبات الشراء المرتبطة ====================
            foreach ($purchaseRequestIds as $prId) {
                $purchaseRequest = PurchaseRequest::find($prId);
                if ($purchaseRequest && in_array($purchaseRequest->status, ['executing', 'receiving'])) {
                    // التحقق من وجود عروض أخرى لهذا الطلب
                    $hasOtherQuotations = DB::table('quotation_purchase_requests')
                        ->where('purchase_request_id', $prId)
                        ->where('quotation_id', '!=', $quotation->id)
                        ->exists();
                    
                    if (!$hasOtherQuotations) {
                        // إذا لم توجد عروض أخرى، نعيد الحالة إلى pending
                        $purchaseRequest->update(['status' => 'pending']);
                        
                        Log::info('تم إعادة حالة طلب الشراء إلى pending', [
                            'purchase_request_id' => $prId,
                            'request_number' => $purchaseRequest->request_number,
                            'reason' => 'حذف عرض السعر الوحيد المرتبط'
                        ]);
                    }
                }
            }
            
            // ==================== 4. حذف ردود الموردين وأصنافها ====================
            foreach ($quotation->supplierQuotationResponses as $response) {
                // حذف أصناف رد المورد
                $response->items()->delete();
                // حذف الرد نفسه
                $response->delete();
            }
            
            // ==================== 5. حذف العلاقات ====================
            // حذف علاقة many-to-many مع طلبات الشراء
            if (!empty($purchaseRequestIds)) {
                $quotation->purchaseRequests()->detach($purchaseRequestIds);
            }
            
            // حذف علاقة many-to-many مع الموردين
            $quotation->suppliers()->detach();
            
            // ==================== 6. حذف أصناف عرض السعر ====================
            $quotation->items()->delete();
            
            // ==================== 7. حذف عرض السعر نفسه ====================
            $quotation->delete();
        });

        $message = "✅ تم حذف عرض السعر رقم {$quotationNumber} بنجاح!";
        if ($hadResponses) {
            $message .= " (تم حذف ردود الموردين المرتبطة)";
        }
        
        return redirect()->route('quotations.index')
            ->with('success', $message);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        Log::error('عرض السعر غير موجود', ['id' => $id]);
        return redirect()->route('quotations.index')
            ->with('error', '❌ عرض السعر غير موجود.');
            
    } catch (\Exception $e) {
        Log::error('خطأ في حذف عرض السعر:', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'user_id' => auth()->id(),
            'quotation_id' => $id
        ]);
        
        return redirect()->back()
            ->with('error', '❌ حدث خطأ أثناء حذف عرض السعر: ' . $e->getMessage());
    }
}

}