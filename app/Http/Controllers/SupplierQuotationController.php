<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\SupplierQuotationResponse;
use App\Models\SupplierQuotationItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class SupplierQuotationController extends Controller
{
    /**
     * صفحة واحدة لإدارة جميع عروض الموردين مع دعم طلبات متعددة
     */
    public function index($quotationId)
    {
        $quotation = Quotation::with([
            'purchaseRequests',
            'warehouse',
            'suppliers',
            'items.product',
            'items.purchaseRequestItem.purchaseRequest',
            'supplierResponses.supplier',
            'supplierResponses.items'
        ])->findOrFail($quotationId);
        
        // التحقق من صلاحية الوصول
        $userWarehouses = auth()->user()->warehouses->pluck('id');
        if (!$userWarehouses->contains($quotation->warehouse_id)) {
            return redirect()->route('quotations.index')
                ->with('error', 'ليس لديك صلاحية للوصول إلى هذا العرض.');
        }
        
        // العملات المتاحة
        $currencies = ['LYD', 'USD', 'EUR'];
        
        // تحضير بيانات كل مورد مع أصنافه
        $suppliersData = [];
        
        foreach ($quotation->suppliers as $supplier) {
            $response = $quotation->supplierResponses
                ->where('supplier_id', $supplier->id)
                ->first();
            
            // تحضير أصناف المورد مع الأسعار إذا وجدت
            $items = [];
            foreach ($quotation->items as $item) {
                $supplierItem = $response 
                    ? $response->items->where('quotation_item_id', $item->id)->first()
                    : null;
                
                // الحصول على أصل الصنف (طلب الشراء)
                $purchaseRequestNumber = $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف';
                
                // الحصول على الباركود وسعر الشراء من المنتج
                $product = $item->product;
                $barcodes = $product->barcodes ?? [];
                $purchasePrice = $product->purchase_price ?? 0;
                
                $items[] = [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'purchase_request_number' => $purchaseRequestNumber,
                    'quantity' => $item->quantity,
                    'unit' => $item->product->unit ?? 'قطعة',
                    'barcodes' => $barcodes,
                    'purchase_price' => $purchasePrice,
                    'unit_price' => $supplierItem ? $supplierItem->unit_price : null,
                    'currency' => $supplierItem ? $supplierItem->currency : 'LYD',
                    'notes' => $supplierItem ? $supplierItem->notes : null,
                    'has_price' => !empty($supplierItem?->unit_price),
                    'supplier_item_id' => $supplierItem ? $supplierItem->id : null,
                ];
            }
            
            $suppliersData[] = [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'response_id' => $response ? $response->id : null,
                'status' => $response ? $response->status : 'pending',
                'has_response' => $response ? $response->items()->exists() : false,
                'items' => $items,
                'general_notes' => $response ? $response->notes : null,
                'additional_expenses' => $response ? $response->additional_expenses : 0,        // ✅ أضف هذا
    'expense_description' => $response ? $response->expense_description : '', 
            ];
        }
        
        return view('supplier-quotations.index', compact(
            'quotation',
            'suppliersData',
            'currencies'
        ));
    }
    
    /**
     * حفظ عروض الموردين - دالة ستور كاملة مع دعم طلبات متعددة
     */
    public function store(Request $request, $quotationId)
    {
        try {
            DB::beginTransaction();
            
            $quotation = Quotation::findOrFail($quotationId);
            
            // التحقق من صلاحية الوصول
            $userWarehouses = auth()->user()->warehouses->pluck('id');
            if (!$userWarehouses->contains($quotation->warehouse_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ليس لديك صلاحية الوصول لهذا العرض'
                ], 403);
            }
            
            // التحقق من أن المقارنة مفتوحة
            if (!$quotation->isComparisonOpen()) {
                return response()->json([
                    'success' => false,
                    'message' => 'المقارنة مغلقة، لا يمكن إضافة أو تعديل العروض'
                ], 400);
            }
            
            // الحالة 1: حفظ مورد واحد (من Ajax)
            if ($request->has('supplier_id')) {
                return $this->handleSingleSupplier($request, $quotationId);
            }
            
            // الحالة 2: حفظ جميع الموردين دفعة واحدة (من النموذج الكامل)
            if ($request->has('suppliers') && is_array($request->suppliers)) {
                return $this->handleAllSuppliers($request, $quotationId);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'لم يتم توفير بيانات صالحة للحفظ'
            ], 400);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في حفظ عروض الموردين - Quotation ID: ' . $quotationId, [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ غير متوقع أثناء الحفظ'
            ], 500);
        }
    }
    
    /**
     * معالجة حفظ مورد واحد
     */
    /**
 * معالجة حفظ مورد واحد
 */
private function handleSingleSupplier(Request $request, $quotationId)
{
    $supplierId = $request->supplier_id;
    $currency = $request->currency ?? 'LYD';
    $generalNotes = $request->general_notes;
    
    // ✅ قراءة المصروفات الإضافية
    $additionalExpenses = $request->additional_expenses ?? 0;
    $expenseDescription = $request->expense_description ?? '';
    
    // البحث عن رد المورد أو إنشاء جديد
    $supplierResponse = SupplierQuotationResponse::firstOrCreate(
        [
            'quotation_id' => $quotationId,
            'supplier_id' => $supplierId
        ],
        [
            'status' => 'pending',
            'submitted_by' => auth()->id(),
            'notes' => $generalNotes,
            'currency_used' => $currency,
            'additional_expenses' => $additionalExpenses,      // ✅ إضافة المصروفات
            'expense_description' => $expenseDescription       // ✅ إضافة وصف المصروفات
        ]
    );
    
    // إذا كان موجوداً مسبقاً، تحديث البيانات
    $updateData = [];
    if (!empty($generalNotes)) {
        $updateData['notes'] = $generalNotes;
    }
    if (!empty($currency)) {
        $updateData['currency_used'] = $currency;
    }
    
    // ✅ تحديث المصروفات حتى لو كانت 0
    $updateData['additional_expenses'] = $additionalExpenses;
    $updateData['expense_description'] = $expenseDescription;
    
    if (!empty($updateData)) {
        $supplierResponse->update($updateData);
    }
    
    // تحضير بيانات الأصناف
    $items = $this->prepareItemsData($request);
    
    // حفظ أو تحديث الأصناف
    $this->saveSupplierItems($supplierResponse->id, $items, $currency);
    
    // تحديث حالة الرد
    $this->updateSupplierStatus($supplierResponse);
    
    DB::commit();
    
    return response()->json([
        'success' => true,
        'message' => 'تم حفظ عرض المورد بنجاح',
        'data' => [
            'response_id' => $supplierResponse->id,
            'status' => $supplierResponse->status,
            'currency_used' => $supplierResponse->currency_used,
            'additional_expenses' => $supplierResponse->additional_expenses,    // ✅ إرجاع المصروفات
            'final_total' => $this->calculateFinalTotal($supplierResponse)      // ✅ إرجاع الإجمالي النهائي
        ]
    ]);
}
    
    /**
     * معالجة حفظ جميع الموردين
     */
    /**
 * معالجة حفظ جميع الموردين
 */
private function handleAllSuppliers(Request $request, $quotationId)
{
    foreach ($request->suppliers as $supplierData) {
        $supplierId = $supplierData['supplier_id'];
        $currency = $supplierData['currency'] ?? 'LYD';
        $generalNotes = $supplierData['general_notes'] ?? null;
        
        // ✅ قراءة المصروفات الإضافية
        $additionalExpenses = $supplierData['additional_expenses'] ?? 0;
        $expenseDescription = $supplierData['expense_description'] ?? '';
        
        // البحث عن رد المورد أو إنشاء جديد
        $supplierResponse = SupplierQuotationResponse::firstOrCreate(
            [
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId
            ],
            [
                'status' => 'pending',
                'submitted_by' => auth()->id(),
                'notes' => $generalNotes,
                'currency_used' => $currency,
                'additional_expenses' => $additionalExpenses,      // ✅ إضافة
                'expense_description' => $expenseDescription       // ✅ إضافة
            ]
        );
        
        // تحديث الملاحظات والعملة والمصروفات
        $updateData = [];
        if (!empty($generalNotes)) {
            $updateData['notes'] = $generalNotes;
        }
        if (!empty($currency)) {
            $updateData['currency_used'] = $currency;
        }
        $updateData['additional_expenses'] = $additionalExpenses;      // ✅ إضافة
        $updateData['expense_description'] = $expenseDescription;      // ✅ إضافة
        
        if (!empty($updateData)) {
            $supplierResponse->update($updateData);
        }
        
        // حفظ الأصناف إذا وجدت
        if (isset($supplierData['items']) && is_array($supplierData['items'])) {
            $items = $supplierData['items'];
            $this->saveSupplierItems($supplierResponse->id, $items, $currency);
        }
        
        // تحديث الحالة
        $this->updateSupplierStatus($supplierResponse);
    }
    
    DB::commit();
    
    return response()->json([
        'success' => true,
        'message' => 'تم حفظ جميع عروض الموردين بنجاح'
    ]);
}
    
    /**
     * تحضير بيانات الأصناف من الطلب
     */
    private function prepareItemsData(Request $request)
    {
        $items = [];
        
        if ($request->has('items')) {
            if (is_string($request->items)) {
                $items = json_decode($request->items, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new \Exception('بيانات الأصناف غير صالحة: ' . json_last_error_msg());
                }
            } elseif (is_array($request->items)) {
                $items = $request->items;
            }
        }
        
        return $items;
    }
    
    /**
     * حفظ أو تحديث أصناف المورد
     */
    private function saveSupplierItems($supplierResponseId, $items, $defaultCurrency = 'LYD')
    {
        foreach ($items as $itemData) {
        // التحقق من وجود البيانات الأساسية
        if (!isset($itemData['quotation_item_id']) || !isset($itemData['unit_price'])) {
            continue;
        }
        
        $quotationItemId = $itemData['quotation_item_id'];
        $unitPrice = $itemData['unit_price'];
        $quantity = $itemData['quantity'] ?? 1;  // ✅ الكمية
        $supplierItemId = $itemData['supplier_item_id'] ?? null;
        
        // إذا كان السعر فارغاً أو صفراً، نحذف السجل إذا كان موجوداً
        if (empty($unitPrice) || $unitPrice == 0 || $unitPrice === null) {
                if ($supplierItemId) {
                    SupplierQuotationItem::where('id', $supplierItemId)->delete();
                } else {
                    SupplierQuotationItem::where([
                        'supplier_quotation_id' => $supplierResponseId,
                        'quotation_item_id' => $quotationItemId
                    ])->delete();
                }
                continue;
            }
        
        // التحقق من صحة السعر
        if (!is_numeric($unitPrice) || $unitPrice < 0) {
            throw new \Exception('سعر غير صالح للصنف: ' . $quotationItemId);
        }
        
        // استخدام العملة المحددة أو الافتراضية
        $currency = $itemData['currency'] ?? $defaultCurrency;
        
        // بيانات الحفظ
        $itemDataToSave = [
            'unit_price' => $unitPrice,
            'quantity' => $quantity,  // ✅ حفظ الكمية
            'currency' => $currency,
            'notes' => $itemData['notes'] ?? null
        ];
            
            // إذا كان هناك معرف للصنف المورد، نستخدمه للتحديث
            if ($supplierItemId) {
                $item = SupplierQuotationItem::find($supplierItemId);
                if ($item) {
                    $item->update($itemDataToSave);
                    continue;
                }
            }
            
            // إنشاء أو تحديث السجل
            SupplierQuotationItem::updateOrCreate(
                [
                    'supplier_quotation_id' => $supplierResponseId,
                    'quotation_item_id' => $quotationItemId
                ],
                $itemDataToSave
            );
        }
    }
    
    /**
     * تحديث حالة رد المورد
     */
    private function updateSupplierStatus($supplierResponse)
    {
        // التحقق مما إذا كان للمورد أي أسعار مسجلة
        $hasPrices = $supplierResponse->items()
            ->whereNotNull('unit_price')
            ->where('unit_price', '>', 0)
            ->exists();
        
        if ($hasPrices && $supplierResponse->status === 'pending') {
            // إذا كان به أسعار ومعلّق، نجعله مقدم
            $supplierResponse->update([
                'status' => 'submitted',
                'submitted_by' => auth()->id(),
                'submitted_at' => now()
            ]);
        } elseif (!$hasPrices && $supplierResponse->status === 'submitted') {
            // إذا كان مقدم وليس به أسعار، نرجعه لمعلّق
            $supplierResponse->update([
                'status' => 'pending',
                'submitted_by' => null,
                'submitted_at' => null
            ]);
        }
        // إذا كان reviewed نتركه كما هو
    }
    
    /**
     * حذف عرض مورد محدد
     */
    public function destroy($quotationId, $supplierId)
    {
        try {
            $response = SupplierQuotationResponse::where([
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId
            ])->firstOrFail();
            
            $response->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'تم حذف عرض المورد بنجاح'
            ]);
            
        } catch (\Exception $e) {
            Log::error('خطأ في حذف عرض المورد: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * مقارنة العروض - محدثة لدعم طلبات متعددة
     */
    public function compare($quotationId)
    {
        $quotation = Quotation::with([
            'purchaseRequests',
            'items.product',
            'items.purchaseRequestItem.purchaseRequest',
            'supplierResponses' => function ($query) {
                $query->where('status', 'submitted')
                      ->with(['supplier', 'items']);
            }
        ])->findOrFail($quotationId);
        
        // التحقق من صلاحية الوصول
        $userWarehouses = auth()->user()->warehouses->pluck('id');
        if (!$userWarehouses->contains($quotation->warehouse_id)) {
            return redirect()->route('quotations.index')
                ->with('error', 'ليس لديك صلاحية للوصول إلى هذا العرض.');
        }
        
        // تحضير بيانات المقارنة
        $comparisonData = $this->prepareComparisonData($quotation);
        
        return view('supplier-quotations.compare', compact(
            'quotation',
            'comparisonData'
        ));
    }
    
    /**
     * تحضير بيانات المقارنة - محدثة لدعم طلبات متعددة
     */
    /**
 * تحضير بيانات المقارنة - محدثة لدعم المصروفات الإضافية
 */
private function prepareComparisonData($quotation)
{
     $items = $quotation->items;
    $supplierResponses = $quotation->supplierResponses;
    
    $data = [
        'items' => [],
        'suppliers' => [],
        'totals' => [],
        'purchase_requests' => []
    ];
    
    // إعداد الموردين
    foreach ($supplierResponses as $response) {
        $itemsTotal = 0; // إجمالي الأصناف (سعر × كمية)
        
        // حساب إجمالي الأصناف بشكل صحيح
        foreach ($response->items as $item) {
            // البحث عن الصنف الأصلي لمعرفة الكمية
            $originalItem = $items->where('id', $item->quotation_item_id)->first();
            if ($originalItem) {
                $itemsTotal += ($item->unit_price * $originalItem->quantity);
            }
        }
        
        $additionalExpenses = $response->additional_expenses ?? 0;
        $finalTotal = $itemsTotal + $additionalExpenses;
        
        $data['suppliers'][$response->supplier_id] = [
            'id' => $response->supplier_id,
            'name' => $response->supplier->name,
            'response_id' => $response->id,
            'total' => $itemsTotal,  // ✅ إجمالي الأصناف (سعر × كمية)
            'final_total' => $finalTotal,
            'additional_expenses' => $additionalExpenses,
            'expense_description' => $response->expense_description,
            'currency_summary' => [],
            'currency_used' => $response->currency_used ?? 'LYD',
            'notes' => $response->notes,
            'submitted_at' => $response->submitted_at
        ];
    
        
        // تجميع العملات
        foreach ($response->items as $item) {
            if ($item->currency && $item->unit_price) {
                $currency = $item->currency;
                if (!isset($data['suppliers'][$response->supplier_id]['currency_summary'][$currency])) {
                    $data['suppliers'][$response->supplier_id]['currency_summary'][$currency] = 0;
                }
                $data['suppliers'][$response->supplier_id]['currency_summary'][$currency] += $item->unit_price;
            }
        }
    }
    
    // إعداد الأصناف والمقارنة
    foreach ($items as $item) {
        // الحصول على أصل الصنف (طلب الشراء)
        $purchaseRequestId = $item->purchaseRequestItem->purchase_request_id ?? null;
        $purchaseRequestNumber = $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف';
        
        // الحصول على الباركود وسعر الشراء من المنتج
        $product = $item->product;
        $barcodes = $product->barcodes ?? [];
        $purchasePrice = $product->purchase_price ?? 0;
        
        $itemData = [
            'id' => $item->id,
            'product_name' => $item->product->name,
            'barcodes' => $barcodes,
            'purchase_price' => $purchasePrice,
            'quantity' => $item->quantity,
            'unit' => $item->product->unit ?? 'قطعة',
            'purchase_request_id' => $purchaseRequestId,
            'purchase_request_number' => $purchaseRequestNumber,
            'suppliers' => []
        ];
        
        foreach ($supplierResponses as $response) {
            $supplierItem = $response->items
                ->where('quotation_item_id', $item->id)
                ->first();
            
            $price = $supplierItem ? $supplierItem->unit_price : null;
            $currency = $supplierItem ? $supplierItem->currency : null;
            $notes = $supplierItem ? $supplierItem->notes : null;
            
            // حساب الإجمالي لكل مورد (بضرب السعر في الكمية)
            if ($price && is_numeric($price) && is_numeric($item->quantity)) {
                $itemTotal = $price * $item->quantity;
                // ✅ ملاحظة: إجمالي الأصناف فقط، المصروفات بتتحسب في مستوى الـ response
            }
            
            $itemData['suppliers'][$response->supplier_id] = [
                'price' => $price,
                'currency' => $currency,
                'notes' => $notes,
            ];
        }
        
        $data['items'][] = $itemData;
    }
    
    // حساب الإجماليات العامة
    $data['totals'] = [
        'total_items' => $items->count(),
        'total_suppliers' => $supplierResponses->count(),
        'total_purchase_requests' => count($data['purchase_requests']),
        'total_value' => 0
    ];
    
    return $data;
}
    
    /**
     * إغلاق مقارنة عرض السعر
     */
    public function closeComparison(Request $request, $id)
    {
        try {
            $quotation = Quotation::findOrFail($id);
            
            // التحقق من صلاحية الوصول
            $userWarehouses = auth()->user()->warehouses->pluck('id');
            if (!$userWarehouses->contains($quotation->warehouse_id)) {
                return redirect()->back()
                    ->with('error', 'ليس لديك صلاحية لإغلاق هذه المقارنة.');
            }
            
            // التحقق من عدم وجود أوامر توريد
            if ($quotation->purchaseOrders()->exists()) {
                return redirect()->back()
                    ->with('error', 'لا يمكن إغلاق المقارنة لأن هناك أوامر توريد مرتبطة بهذا العرض.');
            }
            
            // التحقق من وجود عروض على الأقل
            if ($quotation->submittedSupplierResponses()->count() == 0) {
                return redirect()->back()
                    ->with('error', 'لا يمكن إغلاق المقارنة لأنه لم يتم إدخال أي عروض من الموردين.');
            }
            
            // إغلاق المقارنة
            $quotation->update([
                'comparison_status' => 'closed',
            ]);
            
            Log::info('تم إغلاق مقارنة العرض', [
                'quotation_id' => $quotation->id,
                'quotation_number' => $quotation->quotation_number,
                'closed_by' => auth()->id()
            ]);
            
            return redirect()->back()
                ->with('success', 'تم إغلاق المقارنة بنجاح. يمكنك الآن إنشاء أوامر التوريد.');
                
        } catch (\Exception $e) {
            Log::error('خطأ في إغلاق المقارنة: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'حدث خطأ أثناء إغلاق المقارنة: ' . $e->getMessage());
        }
    }
    
    /**
     * فتح مقارنة عرض السعر مرة أخرى
     */
    public function openComparison(Request $request, $id)
    {
        try {
            $quotation = Quotation::findOrFail($id);
            
            // التحقق من صلاحية الوصول
            $userWarehouses = auth()->user()->warehouses->pluck('id');
            if (!$userWarehouses->contains($quotation->warehouse_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ليس لديك صلاحية لفتح هذه المقارنة.'
                ], 403);
            }
            
            // فتح المقارنة
            $quotation->update([
                'comparison_status' => 'open',
            ]);
            
            Log::info('تم فتح مقارنة العرض مرة أخرى', [
                'quotation_id' => $quotation->id,
                'quotation_number' => $quotation->quotation_number,
                'opened_by' => auth()->id()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'تم فتح المقارنة بنجاح. يمكنك الآن إضافة أو تعديل عروض الموردين.'
            ]);
                
        } catch (\Exception $e) {
            Log::error('خطأ في فتح المقارنة: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء فتح المقارنة: ' . $e->getMessage()
            ], 500);
        }
    }
    
/**
 * صفحة سجل جميع المقارنات - محدثة
 */
public function comparisonsReport(Request $request)
{
    try {
        $user = auth()->user();
        $warehouseIds = $user->warehouses->pluck('id');
        
        // ✅ تعريف المتغيرات من الطلب مع قيم افتراضية
        $fromDate = $request->from_date;
        $toDate = $request->to_date;
        
        // استعلام للمقارنات
        $query = Quotation::with([
            'warehouse',
            'suppliers',
            'items',
            'supplierResponses',
            'purchaseRequests'
        ])
        ->whereHas('supplierResponses')
        ->whereIn('warehouse_id', $warehouseIds)
        ->orderBy('created_at', 'desc');
        
        // تطبيق الفلترات
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        
        if ($request->filled('quotation_number')) {
            $query->where('quotation_number', 'like', '%' . $request->quotation_number . '%');
        }
        
        if ($request->filled('comparison_status')) {
            $query->where('comparison_status', $request->comparison_status);
        }
        
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        
        if ($request->filled('supplier_id')) {
            $query->whereHas('supplierResponses', function($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
            });
        }
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhereHas('purchaseRequests', function($pr) use ($search) {
                      $pr->where('request_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('suppliers', function($s) use ($search) {
                      $s->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('items.product', function($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $comparisons = $query->paginate(2000);
        
        // حساب الإحصائيات
        $stats = [
            'total' => $comparisons->total(),
            'open' => Quotation::where('comparison_status', 'open')
                ->whereHas('supplierResponses')
                ->whereIn('warehouse_id', $warehouseIds)
                ->count(),
            'closed' => Quotation::where('comparison_status', 'closed')
                ->whereHas('supplierResponses')
                ->whereIn('warehouse_id', $warehouseIds)
                ->count(),
            'with_purchase_orders' => Quotation::whereHas('purchaseOrders')
                ->whereHas('supplierResponses')
                ->whereIn('warehouse_id', $warehouseIds)
                ->count(),
        ];
        
        $warehouses = Warehouse::whereIn('id', $warehouseIds)->get();
        $suppliers = Supplier::orderBy('name')->get();
        
        // بيانات الرسوم البيانية (إذا لزم الأمر)
        $monthlyStats = $this->getMonthlyStats($warehouseIds);
        
        return view('supplier-quotations.comparisons-report', compact(
            'comparisons',
            'stats',
            'warehouses',
            'suppliers',
            'monthlyStats',
            'request',
            'fromDate',  // ✅ تمرير fromDate
            'toDate'     // ✅ تمرير toDate
        ));
        
    } catch (\Exception $e) {
        Log::error('Error in comparisonsReport: ' . $e->getMessage());
        return redirect()->back()->with('error', 'حدث خطأ: ' . $e->getMessage());
    }
}
    
    /**
     * الحصول على إحصائيات شهرية
     */
    private function getMonthlyStats($warehouseIds)
    {
        $currentYear = date('Y');
        $stats = [];
        
        for ($month = 1; $month <= 12; $month++) {
            $count = Quotation::whereHas('supplierResponses')
                ->whereIn('warehouse_id', $warehouseIds)
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $month)
                ->count();
            
            $stats[] = [
                'month' => $this->getArabicMonth($month),
                'count' => $count
            ];
        }
        
        return [
            'labels' => array_column($stats, 'month'),
            'data' => array_column($stats, 'count')
        ];
    }
    
    /**
     * تحويل رقم الشهر إلى اسم عربي
     */
    private function getArabicMonth($month)
    {
        $months = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
        ];
        
        return $months[$month] ?? $month;
    }
    
    /**
     * الحصول على أفضل عروض الموردين
     */
    public function getBestOffers($quotationId)
    {
        try {
            $quotation = Quotation::with([
                'items',
                'supplierResponses.items'
            ])->findOrFail($quotationId);
            
            $bestOffers = [];
            
            foreach ($quotation->items as $item) {
                $bestPrice = null;
                $bestSupplier = null;
                $bestCurrency = null;
                
                foreach ($quotation->supplierResponses as $response) {
                    $supplierItem = $response->items
                        ->where('quotation_item_id', $item->id)
                        ->first();
                    
                    if ($supplierItem && $supplierItem->unit_price) {
                        if ($bestPrice === null || $supplierItem->unit_price < $bestPrice) {
                            $bestPrice = $supplierItem->unit_price;
                            $bestSupplier = $response->supplier;
                            $bestCurrency = $supplierItem->currency;
                        }
                    }
                }
                
                if ($bestPrice && $bestSupplier) {
                    $bestOffers[] = [
                        'item_id' => $item->id,
                        'product_name' => $item->product->name ?? 'غير معروف',
                        'best_price' => $bestPrice,
                        'currency' => $bestCurrency,
                        'supplier_id' => $bestSupplier->id,
                        'supplier_name' => $bestSupplier->name,
                        'quantity' => $item->quantity,
                        'total' => $bestPrice * $item->quantity
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => $bestOffers,
                'total_best_value' => array_sum(array_column($bestOffers, 'total'))
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
 * حساب الإجمالي النهائي (الأصناف + المصروفات)
 */
private function calculateFinalTotal($supplierResponse)
{
    $itemsTotal = $supplierResponse->items()->sum('unit_price');
    return $itemsTotal + ($supplierResponse->additional_expenses ?? 0);
}
}