<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\PurchaseRequestItem;
use App\Models\PurchaseOrderItem;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Quotation;
use App\Models\ExchangeRate;
use App\Models\QuotationItem;
use App\Models\SupplierQuotationResponse;
use App\Models\SupplierQuotationItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PurchaseOrderController extends Controller
{
    /**
     * توليد رقم أمر توريد فريد
     */
    private function generateOrderNumber()
    {
        $prefix = 'HPC-P.O.';

        $lastOrder = PurchaseOrder::where('order_number', 'like', $prefix . '%')
            ->orderBy('order_number', 'desc')
            ->first();

        $lastSequentialNumber = $lastOrder
            ? (int) str_replace($prefix, '', $lastOrder->order_number)
            : 0;

        $newSequentialNumber = $lastSequentialNumber + 1;

        return $prefix . str_pad($newSequentialNumber, 5, '0', STR_PAD_LEFT);
    }

/**
 * الحصول على معرفات المخازن المسموح بها للمستخدم
 */
/**
 * الحصول على معرفات المخازن المسموح بها للمستخدم
 */
private function getAllowedWarehouseIds()
{
    $user = auth()->user();
    
    // ✅ استخدام hasPermission (الدالة الموجودة في User model)
    if (\App\Support\Permissions\PermissionRegistry::isSuperAdmin($user)) {
        return Warehouse::pluck('id')->toArray();
    }
    
    // ✅ غير ذلك → فقط المخازن المعينة له
    return $user->warehouses->pluck('id')->toArray();
}
    /**
     * عرض قائمة أوامر التوريد
     */
    /**
 * عرض قائمة أوامر التوريد
 */
public function index(Request $request)
{
    $warehouseIds = $this->getAllowedWarehouseIds();
    $userWarehouses = Warehouse::whereIn('id', $warehouseIds)->get();

    $activeTab = $request->get('tab', 'all');
    $dateFrom = $request->get('date_from', Carbon::now()->startOfMonth()->format('Y-m-d'));
    $dateTo = $request->get('date_to', Carbon::now()->format('Y-m-d'));
    $warehouseFilter = $request->get('warehouse_id');
    $search = $request->get('search');

    $query = PurchaseOrder::with([
        'purchaseRequest', 
        'supplier', 
        'warehouse', 
        'quotation', 
        'items',
        'createdBy',
        // ✅ تحميل إذونات الاستلام مسبقاً مع ترتيبها تنازلياً (الأحدث أولاً)
        'goodsReceipts' => function($q) {
            $q->where('status', 'completed')
              ->orderBy('created_at', 'desc');
        }
    ])
    ->whereIn('warehouse_id', $warehouseIds)
    ->when($dateFrom && $dateTo, function($q) use ($dateFrom, $dateTo) {
        $q->whereDate('order_date', '>=', $dateFrom)
          ->whereDate('order_date', '<=', $dateTo);
    });

    // فلترة حسب التبويب
    if ($activeTab === 'pending') {
        $query->whereIn('status', ['approved', 'partially_received']);
    } elseif ($activeTab === 'completed') {
        $query->whereIn('status', ['fully_received', 'cancelled']);
    }

    // فلترة حسب المخزن
    if ($warehouseFilter) {
        $query->where('warehouse_id', $warehouseFilter);
    }

    // فلترة البحث
    if ($search) {
        $query->where(function($q) use ($search) {
            $q->where('order_number', 'like', "%{$search}%")
              ->orWhereHas('quotation', function($qQuery) use ($search) {
                  $qQuery->where('quotation_number', 'like', "%{$search}%");
              })
              ->orWhereHas('supplier', function($sQuery) use ($search) {
                  $sQuery->where('name', 'like', "%{$search}%");
              })
              ->orWhereHas('purchaseRequest', function($prQuery) use ($search) {
                  $prQuery->where('request_number', 'like', "%{$search}%");
              });
        });
    }

    $orders = $query->latest()->get();

    // إحصائيات
    $stats = [
        'total_count' => PurchaseOrder::whereIn('warehouse_id', $warehouseIds)->count(),
        'pending_count' => PurchaseOrder::whereIn('warehouse_id', $warehouseIds)
            ->whereIn('status', ['approved', 'partially_received'])
            ->count(),
        'completed_count' => PurchaseOrder::whereIn('warehouse_id', $warehouseIds)
            ->whereIn('status', ['fully_received', 'cancelled'])
            ->count(),
    ];

    return view('purchase_orders.index', compact(
        'orders',
        'activeTab',
        'dateFrom',
        'dateTo',
        'warehouseFilter',
        'search',
        'stats',
        'userWarehouses'
    ));
}

    /**
     * عرض نموذج إنشاء أمر توريد جديد
     */
    public function create(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;
        
        if ($userWarehouses->isEmpty()) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $quotationId = $request->get('quotation_id');
        $suppliers = collect();
        
        // جلب العروض التي بها ردود من الموردين
        $quotations = Quotation::with(['purchaseRequests.warehouse', 'supplierQuotationResponses.supplier'])
            ->whereIn('warehouse_id', $userWarehouses->pluck('id'))
            ->whereHas('supplierQuotationResponses', function($q) {
                $q->where('status', 'submitted')
                  ->whereHas('items', function($sq) {
                      $sq->whereNotNull('unit_price');
                  });
            })
            ->whereHas('items', function($q) {
                // فلترة الأصناف التي لم يتم توريدها بالكامل
                $q->whereRaw('quantity > COALESCE((
                    SELECT SUM(ordered_quantity)
                    FROM purchase_order_items
                    WHERE quotation_item_id = quotation_items.id
                ), 0)');
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($quote) {
                // حساب عدد الموردين المستجيبين لكل عرض
                $quote->responded_suppliers_count = $quote->supplierQuotationResponses
                    ->where('status', 'submitted')
                    ->filter(function($response) {
                        return $response->items->whereNotNull('unit_price')->count() > 0;
                    })->count();
                
                return $quote;
            });
            
        $selectedQuotation = null;
        $availableItems = collect();
        $respondedSuppliersCount = 0;
        
        if ($quotationId) {
            $selectedQuotation = Quotation::with([
                'purchaseRequests.warehouse',
                'purchaseOrders',
                'supplierQuotationResponses' => function($q) {
                    $q->where('status', 'submitted')
                      ->with(['supplier', 'items' => function($q) {
                          $q->whereNotNull('unit_price');
                      }]);
                },
                'items.product'
            ])->find($quotationId);

            if ($selectedQuotation) {
                
                $selectedQuotation->purchase_requests_summary = $this->getPurchaseRequestsSummary($selectedQuotation);
        
                // حساب عدد الموردين المستجيبين مع أسعار
                $respondedSuppliersCount = $selectedQuotation->supplierQuotationResponses
                    ->filter(function($response) {
                        return $response->items->whereNotNull('unit_price')->count() > 0;
                    })->count();
                
                $selectedQuotation->responded_suppliers_count = $respondedSuppliersCount;
                
                // جلب الموردين الذين قدموا ردود
                $suppliers = $selectedQuotation->supplierQuotationResponses
                    ->map(function($response) {
                        return $response->supplier;
                    })
                    ->filter()
                    ->unique('id');
                
                // جمع أسعار الموردين لكل صنف
                $supplierPrices = [];
                foreach ($selectedQuotation->supplierQuotationResponses as $response) {
                    foreach ($response->items as $item) {
                        if ($item->unit_price) {
                            $supplierPrices[$item->quotation_item_id][$response->supplier_id] = [
                                'price' => $item->unit_price,
                                'currency' => $item->currency ?? 'LYD',
                                'notes' => $item->notes
                            ];
                        }
                    }
                }

                // جلب الأصناف المتاحة
                $availableItems = $selectedQuotation->items
                    ->map(function($item) use ($supplierPrices, $selectedQuotation) {
                        // حساب الكمية المحجوزة
                        $reservedQty = PurchaseOrderItem::where('quotation_item_id', $item->id)
                            ->sum('ordered_quantity');

                        $item->available_quantity = max(0, $item->quantity - $reservedQty);
                        
                        // التحقق من وجود عروض أسعار لهذا الصنف
                        $item->has_supplier_prices = isset($supplierPrices[$item->id]) && 
                            count($supplierPrices[$item->id]) > 0;
                        
                        // إضافة أسعار الموردين لهذا الصنف
                        $item->supplier_prices = $supplierPrices[$item->id] ?? [];
                        
                        return $item;
                    })
                    ->filter(function($item) {
                        // فلترة محسنة
                        return $item->available_quantity > 0 && $item->has_supplier_prices;
                    });

                // تحذير إذا لم توجد أصناف متاحة
                if ($availableItems->count() === 0) {
                    $message = 'عرض السعر المحدد لا يحتوي على أي أصناف متاحة.';
                    
                    // تحديد سبب عدم توفر الأصناف
                    $hasItemsWithQuantity = $selectedQuotation->items
                        ->filter(fn($item) => $item->quantity > 0)->count() > 0;
                    
                    $hasSupplierResponses = $respondedSuppliersCount > 0;
                    
                    if (!$hasItemsWithQuantity) {
                        $message = 'عرض السعر لا يحتوي على أي أصناف.';
                    } elseif (!$hasSupplierResponses) {
                        $message = 'عرض السعر لا يحتوي على ردود من الموردين.';
                    }
                    
                    session()->flash('warning', $message);
                }
            }
        }

        return view('purchase_orders.create', compact(
            'userWarehouses',
            'suppliers',
            'quotations',
            'selectedQuotation',
            'availableItems',
            'respondedSuppliersCount'
        ));
    }

    /**
     * الحصول على ملخص طلبات الشراء لعرض السعر
     */
    private function getPurchaseRequestsSummary($quotation)
    {
        if (!$quotation) {
            return 'لا توجد بيانات للعرض';
        }
        
        if (!$quotation->relationLoaded('purchaseRequests')) {
            $quotation->load('purchaseRequests');
        }
        
        $requests = $quotation->purchaseRequests;

        if ($requests->count() === 0) {
            return 'لا توجد طلبات شراء';
        }

        if ($requests->count() === 1) {
            return $requests->first()->request_number ?? 'غير معروف';
        }

        $firstTwo = $requests->take(2)->pluck('request_number')->implode(', ');
        $remaining = $requests->count() - 2;

        if ($remaining > 0) {
            return $firstTwo . ' + ' . $remaining . ' طلبات أخرى';
        }

        return $firstTwo;
    }

    /**
     * جلب سعر الصرف الحالي
     */
    public function getExchangeRate($fromCurrency, $toCurrency = 'LYD')
    {
        try {
            if ($fromCurrency === $toCurrency) {
                return response()->json([
                    'success' => true,
                    'rate' => 1.0,
                    'message' => 'نفس العملة'
                ]);
            }
            
            $rate = ExchangeRate::getCurrentRate($fromCurrency, $toCurrency);
            
            if (!$rate || $rate == 1.0) {
                return response()->json([
                    'success' => false,
                    'rate' => 1.0,
                    'message' => 'لم يتم العثور على سعر صرف'
                ]);
            }
            
            return response()->json([
                'success' => true,
                'rate' => (float) $rate,
                'message' => 'تم جلب سعر الصرف بنجاح'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting exchange rate: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'rate' => 1.0,
                'message' => 'حدث خطأ في جلب سعر الصرف'
            ], 500);
        }
    }

    /**
     * جلب سعر صنف محدد من مورد محدد
     */
    public function getItemPrice($quotationId, $supplierId, $itemId)
    {
        try {
            Log::info('جلب سعر صنف', [
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId,
                'item_id' => $itemId
            ]);

            // البحث عن رد المورد
            $response = SupplierQuotationResponse::where([
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId,
                'status' => 'submitted'
            ])->first();

            if (!$response) {
                Log::warning('لم يقدم هذا المورد عرضاً', [
                    'quotation_id' => $quotationId,
                    'supplier_id' => $supplierId
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'لم يقدم هذا المورد عرضاً لهذا السعر'
                ]);
            }

            // البحث عن سعر الصنف
            $item = SupplierQuotationItem::where([
                'supplier_quotation_id' => $response->id,
                'quotation_item_id' => $itemId
            ])->first();

            if (!$item || !$item->unit_price) {
                Log::warning('لم يقدم المورد سعراً للصنف', [
                    'item_id' => $itemId,
                    'supplier_quotation_id' => $response->id
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'لم يقدم المورد سعراً لهذا الصنف'
                ]);
            }

            Log::info('تم العثور على السعر:', [
                'price' => $item->unit_price,
                'currency' => $item->currency
            ]);
            
            return response()->json([
                'success' => true,
                'price' => (float) $item->unit_price,
                'currency' => $item->currency ?? 'LYD',
                'notes' => $item->notes
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching item price: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب السعر: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب جميع أسعار مورد محدد
     */
    public function getSupplierPrices($quotationId, $supplierId)
    {
        try {
            Log::info('جلب أسعار المورد', [
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId
            ]);

            // البحث عن رد المورد
            $response = SupplierQuotationResponse::where([
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId,
                'status' => 'submitted'
            ])->first();

            if (!$response) {
                Log::warning('لم يقدم المورد عرضاً', [
                    'quotation_id' => $quotationId,
                    'supplier_id' => $supplierId
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'لم يقدم هذا المورد عرضاً لهذا السعر'
                ]);
            }

            // جلب جميع أسعار المورد
            $prices = SupplierQuotationItem::where('supplier_quotation_id', $response->id)
                ->whereNotNull('unit_price')
                ->get()
                ->mapWithKeys(function($item) {
                    return [
                        $item->quotation_item_id => [
                            'price' => (float) $item->unit_price,
                            'currency' => $item->currency ?? 'LYD',
                            'notes' => $item->notes
                        ]
                    ];
                });

            Log::info('تم العثور على أسعار', ['count' => $prices->count()]);

            return response()->json([
                'success' => true,
                'data' => [
                    'prices' => $prices
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching supplier prices: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب الأسعار: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب آخر سعر للمنتج من المورد
     */
    public function getLastPrice($productId, $supplierId)
    {
        try {
            $lastPrice = 0;
            $message = 'لا يوجد سعر سابق';

            // البحث عن سعر من نفس المورد
            $lastOrderItem = PurchaseOrderItem::where('product_id', $productId)
                ->where('supplier_id', $supplierId)
                ->whereHas('purchaseOrder', function($query) {
                    $query->where('status', '!=', 'cancelled');
                })
                ->orderBy('created_at', 'desc')
                ->first();

            if ($lastOrderItem) {
                $lastPrice = floatval($lastOrderItem->unit_price);
                $message = "آخر سعر من هذا المورد";
            } else {
                // البحث عن أي سعر للمنتج من أي مورد
                $anyLastPrice = PurchaseOrderItem::where('product_id', $productId)
                    ->whereHas('purchaseOrder', function($query) {
                        $query->where('status', '!=', 'cancelled');
                    })
                    ->orderBy('created_at', 'desc')
                    ->first();

                if ($anyLastPrice) {
                    $lastPrice = floatval($anyLastPrice->unit_price);
                    $message = "سعر من مورد آخر";
                } else {
                    // استخدام السعر الافتراضي للمنتج
                    $product = Product::find($productId);
                    if ($product && $product->purchase_price > 0) {
                        $lastPrice = floatval($product->purchase_price);
                        $message = "سعر المنتج الافتراضي";
                    } else {
                        $message = "لا يوجد سعر شراء افتراضي للمنتج";
                    }
                }
            }

            return response()->json([
                'success' => true,
                'last_price' => $lastPrice,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting last price: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'last_price' => 0,
                'message' => 'خطأ في جلب السعر'
            ], 500);
        }
    }

    /**
     * حفظ أمر توريد جديد مع دعم طلبات متعددة
     */
    public function store(Request $request)
    {
        try {
            // التحقق من البيانات الأساسية
            $validated = $request->validate([
                'quotation_id' => 'required|exists:quotations,id',
                'supplier_id' => 'required|exists:suppliers,id',
                'order_date' => 'required|date',
                'expected_delivery_date' => 'nullable|date|after_or_equal:order_date',
                'priority' => 'required|in:normal,high',
                'site_order_number' => 'nullable|string|unique:purchase_orders,site_order_number',
                'selected_items' => 'required|array|min:1',
                'selected_items.*' => 'exists:quotation_items,id',
                'quantities' => 'required|array',
                'quantities.*' => 'required|numeric|min:0.001',
                'unit_prices' => 'required|array',
                'unit_prices.*' => 'required|numeric|min:0',
                'currencies' => 'required|array',
                'currencies.*' => 'required|string|in:LYD,USD,EUR',
                'item_notes' => 'nullable|array',
                'item_notes.*' => 'nullable|string|max:500',
                'quotation_notes_json' => 'nullable|string',
                'exchange_rate' => 'nullable|numeric|min:0.001',
                
                // التحقق من المصاريف الإضافية
                'additional_costs' => 'nullable|string',
                'discount_type' => 'nullable|in:none,percentage,fixed',
                'discount_value' => 'nullable|numeric|min:0',
            ], [
                'selected_items.min' => 'يجب اختيار صنف واحد على الأقل',
                'quantities.*.min' => 'الكمية يجب أن تكون أكبر من صفر',
                'unit_prices.*.min' => 'السعر يجب أن يكون أكبر من صفر',
                'site_order_number.unique' => 'رقم طلبية الموقع مستخدم مسبقاً',
                'discount_value.min' => 'قيمة الخصم يجب أن تكون أكبر من أو تساوي الصفر',
            ]);

            return DB::transaction(function () use ($request) {
                // جلب عرض السعر والتحقق من الصلاحية
                $quotation = Quotation::with('purchaseRequests')->findOrFail($request->quotation_id);
                
                $userWarehouses = auth()->user()->warehouses->pluck('id');
                if (!$userWarehouses->contains($quotation->warehouse_id)) {
                    throw ValidationException::withMessages([
                        'quotation_id' => 'ليس لديك صلاحية الوصول لهذا المخزن.'
                    ]);
                }
                
                // جمع طلبات الشراء من العرض
                $purchaseRequestIds = $quotation->purchaseRequests->pluck('id')->toArray();
                $mainPurchaseRequestId = $purchaseRequestIds[0] ?? null;
                
                // معالجة الملاحظات
                $processedNotes = null;
                if ($request->filled('quotation_notes_json')) {
                    try {
                        $notes = json_decode($request->quotation_notes_json, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($notes)) {
                            $notes = array_filter(array_map('trim', $notes), function($note) {
                                return $note !== '';
                            });
                            if (!empty($notes)) {
                                $processedNotes = json_encode($notes, JSON_UNESCAPED_UNICODE);
                            }
                        }
                    } catch (\Exception $e) {
                        Log::warning('خطأ في معالجة ملاحظات JSON: ' . $e->getMessage());
                    }
                }

                // معالجة العملة وسعر الصرف
                $exchangeRate = $request->exchange_rate ?? 1.0;
                $baseCurrency = 'LYD';
                
                if (!empty($request->currencies)) {
                    $baseCurrency = $request->currencies[0] ?? 'LYD';
                }
                
                if ($baseCurrency !== 'LYD' && (!$exchangeRate || $exchangeRate == 1.0)) {
                    $exchangeRate = ExchangeRate::getCurrentRate($baseCurrency, 'LYD') ?? 1.0;
                }

                // التحقق من الكميات المتاحة
                $errors = [];
                foreach ($request->selected_items as $index => $itemId) {
                    $quotationItem = QuotationItem::with('product')->findOrFail($itemId);
                    $requestedQty = (float) $request->quantities[$index];

                    $reservedQty = PurchaseOrderItem::where('quotation_item_id', $itemId)
                        ->sum('ordered_quantity');
                    $availableQty = $quotationItem->quantity - $reservedQty;

                    if ($requestedQty > $availableQty + 0.001) {
                        $productName = $quotationItem->product->name ?? 'غير معروف';
                        $errors["quantities.{$index}"] = "الكمية المطلوبة للصنف '{$productName}' ({$requestedQty}) تتجاوز الكمية المتاحة ({$availableQty})";
                    }
                    
                    $unitPrice = (float) $request->unit_prices[$index];
                    if ($unitPrice <= 0) {
                        $productName = $quotationItem->product->name ?? 'غير معروف';
                        $errors["unit_prices.{$index}"] = "السعر يجب أن يكون أكبر من صفر للصنف '{$productName}'";
                    }
                }
                
                if (!empty($errors)) {
                    throw ValidationException::withMessages($errors);
                }

                // حساب إجمالي الأصناف
                $itemsCalculation = $this->calculateItemsTotal($request, $exchangeRate, $baseCurrency);
                $itemsData = $itemsCalculation['items_data'];
                $totalAmountLYD = $itemsCalculation['total_amount_lyd'];

                // معالجة المصاريف الإضافية
                $additionalCostsData = $this->processAdditionalCosts($request);
                $totalAdditionalCostsLYD = $additionalCostsData['total_lyd'];

                // حساب الخصم
                $discountData = $this->calculateDiscount($request, $totalAmountLYD);
                $discountAmount = $discountData['amount'];

                // الإجمالي النهائي
                $finalTotal = ($totalAmountLYD - $discountAmount) + $totalAdditionalCostsLYD;

                // إنشاء أمر التوريد
                $purchaseOrder = PurchaseOrder::create([
                    'order_number' => $this->generateOrderNumber(),
                    'quotation_id' => $request->quotation_id,
                    'purchase_request_id' => $mainPurchaseRequestId,
                    'supplier_id' => $request->supplier_id,
                    'warehouse_id' => $quotation->warehouse_id,
                    'order_date' => $request->order_date,
                    'expected_delivery_date' => $request->expected_delivery_date,
                    'priority' => $request->priority,
                    'site_order_number' => $request->site_order_number,
                    'status' => 'approved',
                    'quotation_notes' => $processedNotes,
                    'original_currency' => $baseCurrency,
                    'exchange_rate' => $exchangeRate,
                    
                    'total_amount' => $itemsCalculation['total_amount'],
                    'total_amount_lyd' => $totalAmountLYD,
                    
                    'additional_costs' => $additionalCostsData['costs'],
                    'discount_type' => $discountData['type'],
                    'discount_value' => $discountData['value'],
                    'discount_amount' => $discountAmount,
                    
                    'final_amount' => $finalTotal,
                    
                    'created_by' => auth()->id(),
                ]);

                // إرفاق جميع طلبات الشراء
                if (!empty($purchaseRequestIds)) {
                    $purchaseOrder->purchaseRequests()->attach($purchaseRequestIds);
                }

                // إنشاء أصناف أمر التوريد
                foreach ($itemsData as $itemData) {
                    $quotationItem = $itemData['quotationItem'];
                    $quantity = $itemData['quantity'];
                    
                    // تحديث حالة الصنف في عرض السعر
                    $totalReservedQty = PurchaseOrderItem::where('quotation_item_id', $quotationItem->id)
                        ->sum('ordered_quantity') + $quantity;
                    
                    if ($totalReservedQty >= $quotationItem->quantity - 0.001) {
                        $quotationItem->update(['status' => 'fully_reserved']);
                    } elseif ($totalReservedQty > 0) {
                        $quotationItem->update(['status' => 'partially_reserved']);
                    }

                    // إنشاء صنف أمر التوريد
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $purchaseOrder->id,
                        'purchase_request_item_id' => $quotationItem->purchase_request_item_id,
                        'quotation_item_id' => $quotationItem->id,
                        'product_id' => $quotationItem->product_id,
                        'supplier_id' => $request->supplier_id,
                        'ordered_quantity' => $quantity,
                        'unit_price' => $itemData['unitPrice'],
                        'currency' => $itemData['currency'],
                        'exchange_rate' => $itemData['itemExchangeRate'],
                        'total_price' => $itemData['totalPriceOriginal'],
                        'total_price_lyd' => $itemData['totalPriceLYD'],
                        'notes' => $itemData['itemNote'],
                        'status' => 'pending',
                    ]);
                }
                
                // تحديث حالة جميع طلبات الشراء
                foreach ($purchaseRequestIds as $prId) {
                    $this->updatePurchaseRequestStatus($prId);
                }
                
                // تسجيل النشاط
                Log::info('تم إنشاء أمر توريد جديد مع دعم طلبات متعددة', [
                    'order_id' => $purchaseOrder->id,
                    'order_number' => $purchaseOrder->order_number,
                    'items_total' => $totalAmountLYD,
                    'additional_costs' => $totalAdditionalCostsLYD,
                    'discount' => $discountAmount,
                    'final_total' => $finalTotal,
                    'purchase_requests_count' => count($purchaseRequestIds),
                    'created_by' => auth()->id()
                ]);

                return redirect()->route('purchase_orders.print', $purchaseOrder->id)
                    ->with('success', '✅ تم إنشاء أمر التوريد بنجاح!');
            });

        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput($request->except('_token', 'quotation_notes_json', 'additional_costs'))
                ->with('error', '❌ يوجد أخطاء في البيانات المدخلة.');
                
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء أمر التوريد:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'quotation_id' => $request->quotation_id ?? 'N/A'
            ]);
            
            return redirect()->back()
                ->with('error', '❌ حدث خطأ غير متوقع: ' . $e->getMessage())
                ->withInput($request->except('_token', 'quotation_notes_json', 'additional_costs'));
        }
    }

    /**
     * تحديث حالة طلب الشراء عند إنشاء أمر التوريد
     */
    private function updatePurchaseRequestStatus($purchaseRequestId)
    {
        try {
            $purchaseRequest = PurchaseRequest::find($purchaseRequestId);
            
            if (!$purchaseRequest) {
                return;
            }
            
            if (in_array($purchaseRequest->status, ['pending', 'executing'])) {
                $purchaseRequest->update(['status' => 'receiving']);
            }
            
        } catch (\Exception $e) {
            Log::error('خطأ في تحديث حالة طلب الشراء: ' . $e->getMessage());
        }
    }

    /**
     * عرض نموذج تعديل أمر توريد
     */
    public function edit($id)
    {
        $order = PurchaseOrder::with([
            'items.product',
            'supplier',
            'warehouse',
            'createdBy',
            'quotation'
        ])->findOrFail($id);

        // التحقق من صلاحية الوصول
        $userWarehouses = auth()->user()->warehouses;
        if (!$userWarehouses->pluck('id')->contains($order->warehouse_id)) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        // التحقق من إمكانية التعديل (فقط قبل الاستلام الكامل)
        if (!in_array($order->status, ['pending', 'approved', 'partially_received'])) {
            return redirect()->route('purchase_orders.show', $order->id)
                ->with('error', 'لا يمكن تعديل أمر التوريد بعد الاستلام الكامل.');
        }

        // ============ جلب الموردين المتاحين لعرض السعر ============
        $availableSuppliers = collect();
        $supplierPrices = [];
        
        if ($order->quotation_id) {
            // جلب عرض السعر مع ردود الموردين
            $quotation = Quotation::with([
                'supplierQuotationResponses' => function($q) {
                    $q->where('status', 'submitted')
                      ->with(['supplier', 'items' => function($q) {
                          $q->whereNotNull('unit_price');
                      }]);
                }
            ])->find($order->quotation_id);
            
            if ($quotation) {
                // الموردين المتاحين (الذين قدموا ردود بأسعار)
                $availableSuppliers = $quotation->supplierQuotationResponses
                    ->filter(function($response) {
                        return $response->items->whereNotNull('unit_price')->count() > 0;
                    })
                    ->map(function($response) {
                        return $response->supplier;
                    })
                    ->filter()
                    ->unique('id')
                    ->values();
                
                // جمع أسعار الموردين لكل صنف
                foreach ($quotation->supplierQuotationResponses as $response) {
                    foreach ($response->items as $item) {
                        if ($item->unit_price && $item->quotation_item_id) {
                            $supplierPrices[$response->supplier_id][$item->quotation_item_id] = [
                                'price' => (float) $item->unit_price,
                                'currency' => $item->currency ?? 'LYD',
                                'notes' => $item->notes
                            ];
                        }
                    }
                }
            }
        }

        // تجميع الأصناف (بنفس طريقة العرض)
        $groupedItems = collect();
        foreach ($order->items as $item) {
            $productId = $item->product_id;
            
            if (!$groupedItems->has($productId)) {
                $groupedItems->put($productId, [
                    'product' => $item->product,
                    'product_id' => $productId,
                    'ordered_quantity' => (float) $item->ordered_quantity,
                    'unit_price' => (float) $item->unit_price,
                    'currency' => $item->currency,
                    'quotation_item_id' => $item->quotation_item_id,
                    'original_items' => [$item]
                ]);
            } else {
                $existing = $groupedItems->get($productId);
                $existing['ordered_quantity'] += (float) $item->ordered_quantity;
                $existing['original_items'][] = $item;
                $groupedItems->put($productId, $existing);
            }
        }

        // حساب الإجماليات
        $itemsTotalLYD = $order->items->sum('total_price_lyd');
        $additionalCosts = $order->additional_costs ?? [];
        $additionalCostsTotalLYD = collect($additionalCosts)->sum('amount_lyd');
        
        // تحويل الملاحظات إلى JSON بشكل صحيح
        $quotationNotes = [];
        if ($order->quotation_notes) {
            try {
                $notes = json_decode($order->quotation_notes, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($notes)) {
                    $quotationNotes = $notes;
                }
            } catch (\Exception $e) {
                if (is_string($order->quotation_notes) && !empty($order->quotation_notes)) {
                    $quotationNotes = [$order->quotation_notes];
                }
            }
        }
        
        if (!is_array($quotationNotes)) {
            $quotationNotes = [];
        }

        // أنواع المصاريف
        $costTypes = $this->getAdditionalCostTypes();

        return view('purchase_orders.edit', compact(
            'order',
            'groupedItems',
            'itemsTotalLYD',
            'additionalCosts',
            'additionalCostsTotalLYD',
            'quotationNotes',
            'costTypes',
            'availableSuppliers',
            'supplierPrices'
        ));
    }

    /**
     * جلب أسعار المورد للأصناف في أمر التوريد (API)
     */
    public function getSupplierPricesForOrder(Request $request)
    {
        try {
            $request->validate([
                'order_id' => 'required|exists:purchase_orders,id',
                'supplier_id' => 'required|exists:suppliers,id',
            ]);
            
            $order = PurchaseOrder::with(['items'])->findOrFail($request->order_id);
            
            if (!$order->quotation_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'أمر التوريد غير مرتبط بعرض سعر'
                ]);
            }
            
            // جلب رد المورد
            $response = SupplierQuotationResponse::where([
                'quotation_id' => $order->quotation_id,
                'supplier_id' => $request->supplier_id,
                'status' => 'submitted'
            ])->first();
            
            if (!$response) {
                return response()->json([
                    'success' => false,
                    'message' => 'المورد ليس لديه عروض أسعار لهذا العرض'
                ]);
            }
            
            // جلب أسعار الأصناف من رد المورد
            $items = SupplierQuotationItem::where('supplier_quotation_id', $response->id)
                ->whereNotNull('unit_price')
                ->get()
                ->mapWithKeys(function($item) {
                    return [
                        $item->quotation_item_id => [
                            'price' => (float) $item->unit_price,
                            'currency' => $item->currency ?? 'LYD',
                            'notes' => $item->notes
                        ]
                    ];
                });
            
            // ربط الأسعار مع الأصناف الموجودة في أمر التوريد
            $orderItems = [];
            foreach ($order->items as $orderItem) {
                $quotationItemId = $orderItem->quotation_item_id;
                if ($quotationItemId && isset($items[$quotationItemId])) {
                    $orderItems[] = [
                        'item_id' => $orderItem->id,
                        'product_name' => $orderItem->product->name ?? 'غير معروف',
                        'unit_price' => $items[$quotationItemId]['price'],
                        'currency' => $items[$quotationItemId]['currency'],
                        'notes' => $items[$quotationItemId]['notes']
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'items' => $orderItems,
                    'currency' => $response->currency ?? 'LYD'
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('خطأ في جلب أسعار المورد لأمر التوريد: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب الأسعار: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * تحديث أمر التوريد
     */
    /**
 * تحديث أمر التوريد
 */
public function update(Request $request, $id)
{
    try {
        $order = PurchaseOrder::with(['items', 'quotation'])->findOrFail($id);

        // التحقق من صلاحية الوصول
        $userWarehouses = auth()->user()->warehouses;
        if (!$userWarehouses->pluck('id')->contains($order->warehouse_id)) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        // التحقق من إمكانية التعديل
        if (!in_array($order->status, ['pending', 'approved', 'partially_received'])) {
            return redirect()->route('purchase_orders.show', $order->id)
                ->with('error', 'لا يمكن تعديل أمر التوريد بعد الاستلام الكامل.');
        }

        // التحقق من صحة البيانات
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'items' => 'required|array',
            'items.*.quantity' => 'required|numeric|min:0.001', // ✅ إضافة التحقق من الكمية
            'items.*.unit_price' => 'required|numeric|min:0.001',
            'items.*.notes' => 'nullable|string|max:500',
            'additional_costs' => 'nullable|string',
            'discount_type' => 'required|in:none,percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'quotation_notes_json' => 'nullable|string',
        ], [
            'items.*.quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
            'items.*.quantity.required' => 'الكمية مطلوبة',
            'items.*.unit_price.min' => 'السعر يجب أن يكون أكبر من صفر',
            'items.*.notes.max' => 'ملاحظات الصنف يجب ألا تتجاوز 500 حرف',
        ]);

        return DB::transaction(function () use ($request, $order) {
            // ==================== معالجة ملاحظات العرض ====================
            $processedNotes = null;
            if ($request->filled('quotation_notes_json')) {
                try {
                    $notes = json_decode($request->quotation_notes_json, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($notes)) {
                        $notes = array_filter(array_map('trim', $notes), function($note) {
                            return $note !== '';
                        });
                        if (!empty($notes)) {
                            $processedNotes = json_encode($notes, JSON_UNESCAPED_UNICODE);
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('خطأ في معالجة ملاحظات JSON: ' . $e->getMessage());
                }
            }
            
            if (!$processedNotes && $order->quotation_notes) {
                $processedNotes = $order->quotation_notes;
            }

            // ==================== تغيير المورد إذا تغير ====================
            $oldSupplierId = $order->supplier_id;
            $newSupplierId = (int) $request->supplier_id;
            $supplierChanged = ($oldSupplierId !== $newSupplierId);

            if ($supplierChanged) {
                if ($order->quotation_id) {
                    $hasPrices = SupplierQuotationResponse::where([
                        'quotation_id' => $order->quotation_id,
                        'supplier_id' => $newSupplierId,
                        'status' => 'submitted'
                    ])->whereHas('items', function($q) {
                        $q->whereNotNull('unit_price');
                    })->exists();
                    
                    if (!$hasPrices) {
                        throw ValidationException::withMessages([
                            'supplier_id' => 'المورد المحدد ليس لديه عروض أسعار لهذا العرض'
                        ]);
                    }
                }
                $order->update(['supplier_id' => $newSupplierId]);
            }

            // ==================== تحديث أسعار وكميات الأصناف ====================
            $itemsTotalLYD = 0;
            $errors = [];
            $exchangeRate = $order->exchange_rate ?? 1.0;
            
            foreach ($request->items as $itemId => $itemData) {
                $orderItem = $order->items->where('id', $itemId)->first();
                if ($orderItem) {
                    // ========== ✅ التحقق من عدم زيادة الكمية ==========
                    $newQuantity = (float) ($itemData['quantity'] ?? $orderItem->ordered_quantity);
                    $originalQuantity = (float) $orderItem->ordered_quantity;
                    
                    if ($newQuantity > $originalQuantity) {
                        $errors[] = "الكمية للصنف '{$orderItem->product->name}' ({$newQuantity}) تتجاوز الكمية الأصلية ({$originalQuantity})";
                        continue;
                    }
                    
                    if ($newQuantity <= 0) {
                        $errors[] = "الكمية للصنف '{$orderItem->product->name}' يجب أن تكون أكبر من صفر";
                        continue;
                    }
                    
                    $oldPrice = $orderItem->unit_price;
                    $newPrice = (float) $itemData['unit_price'];
                    
                    if ($newPrice <= 0) {
                        $errors[] = "سعر الصنف {$orderItem->product->name} يجب أن يكون أكبر من صفر";
                        continue;
                    }
                    
                    $currency = $orderItem->currency;
                    
                    // تحديث الكمية والسعر والملاحظات
                    $updateData = [
                        'ordered_quantity' => $newQuantity,
                        'unit_price' => $newPrice,
                        'notes' => $itemData['notes'] ?? $orderItem->notes,
                    ];
                    
                    if ($supplierChanged) {
                        $updateData['supplier_id'] = $newSupplierId;
                    }
                    
                    $orderItem->update($updateData);
                    
                    // إعادة حساب الإجمالي
                    $totalPriceOriginal = $newQuantity * $newPrice;
                    $totalPriceLYD = $totalPriceOriginal * $exchangeRate;
                    
                    $orderItem->update([
                        'total_price' => $totalPriceOriginal,
                        'total_price_lyd' => $totalPriceLYD,
                    ]);
                    
                    $itemsTotalLYD += $totalPriceLYD;
                    
                    Log::info('تم تحديث الصنف في أمر التوريد', [
                        'order_item_id' => $orderItem->id,
                        'old_quantity' => $originalQuantity,
                        'new_quantity' => $newQuantity,
                        'old_price' => $oldPrice,
                        'new_price' => $newPrice,
                        'updated_by' => auth()->id()
                    ]);
                }
            }
            
            if (!empty($errors)) {
                throw ValidationException::withMessages(['items' => $errors]);
            }

            // ==================== معالجة المصاريف الإضافية ====================
            $additionalCostsData = $this->processAdditionalCosts($request);
            $totalAdditionalCostsLYD = $additionalCostsData['total_lyd'];

            // ==================== حساب الخصم ====================
            $discountData = $this->calculateDiscount($request, $itemsTotalLYD);
            $discountAmount = $discountData['amount'];

            // ==================== الإجمالي النهائي ====================
            $finalTotal = ($itemsTotalLYD - $discountAmount) + $totalAdditionalCostsLYD;

            // ==================== تحديث أمر التوريد ====================
            $updateData = [
                'total_amount' => $order->items->sum('total_price'),
                'total_amount_lyd' => $itemsTotalLYD,
                'final_amount' => $finalTotal,
                'updated_by' => auth()->id(),
                'updated_at' => now(),
            ];
            
            if ($request->filled('additional_costs')) {
                $updateData['additional_costs'] = $additionalCostsData['costs'];
            }
            
            $updateData['discount_type'] = $discountData['type'];
            $updateData['discount_value'] = $discountData['value'];
            $updateData['discount_amount'] = $discountAmount;
            
            if ($processedNotes) {
                $updateData['quotation_notes'] = $processedNotes;
            }
            
            $order->update($updateData);

            Log::info('تم تحديث أمر التوريد', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'items_total' => $itemsTotalLYD,
                'final_total' => $finalTotal,
                'updated_by' => auth()->id()
            ]);

            return redirect()->route('purchase_orders.show', $order->id)
                ->with('success', '✅ تم تحديث أمر التوريد بنجاح!');
        });

    } catch (ValidationException $e) {
        return redirect()->back()
            ->withErrors($e->errors())
            ->withInput($request->except('_token', '_method'))
            ->with('error', '❌ يوجد أخطاء في البيانات المدخلة.');
            
    } catch (\Exception $e) {
        Log::error('خطأ في تحديث أمر التوريد:', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'user_id' => auth()->id(),
            'order_id' => $id
        ]);
        
        return redirect()->back()
            ->with('error', '❌ حدث خطأ غير متوقع: ' . $e->getMessage())
            ->withInput($request->except('_token', '_method'));
    }
}

    /**
     * عرض تفاصيل أمر توريد مع دعم طلبات متعددة
     */
    public function show($id)
    {
        $order = PurchaseOrder::with([
            'purchaseRequests',
            'supplier',
            'warehouse',
            'items.product',
            'items.purchaseRequestItem.purchaseRequest',
            'createdBy',
            'approvedBy'
        ])->findOrFail($id);

        // التحقق من صلاحية الوصول
        if (!auth()->user()->warehouses->pluck('id')->contains($order->warehouse_id)) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        // تجميع الأصناف حسب المنتج وطلب الشراء
        $groupedItems = collect();
        
        foreach ($order->items as $item) {
            $productId = $item->product_id;
            $purchaseRequestId = $item->purchaseRequestItem->purchase_request_id ?? null;
            $purchaseRequestNumber = $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف';
            
            $key = $productId . '_' . $purchaseRequestId;
            
            if (!$groupedItems->has($key)) {
                $groupedItems->put($key, [
                    'product' => $item->product,
                    'product_id' => $productId,
                    'purchase_request_id' => $purchaseRequestId,
                    'purchase_request_number' => $purchaseRequestNumber,
                    'ordered_quantity' => (float) $item->ordered_quantity,
                    'unit_price' => (float) $item->unit_price,
                    'currency' => $item->currency,
                    'exchange_rate' => $item->exchange_rate,
                    'total_price' => (float) $item->total_price,
                    'total_price_lyd' => (float) $item->total_price_lyd,
                    'unit' => $item->product->unit ?? 'قطعة',
                    'notes' => $item->notes,
                    'original_items' => [$item]
                ]);
            } else {
                $existing = $groupedItems->get($key);
                
                if (abs($existing['unit_price'] - (float)$item->unit_price) > 0.001) {
                    $key = $productId . '_' . $purchaseRequestId . '_' . $item->unit_price;
                    if (!$groupedItems->has($key)) {
                        $groupedItems->put($key, [
                            'product' => $item->product,
                            'product_id' => $item->product_id,
                            'purchase_request_id' => $purchaseRequestId,
                            'purchase_request_number' => $purchaseRequestNumber,
                            'ordered_quantity' => (float) $item->ordered_quantity,
                            'unit_price' => (float) $item->unit_price,
                            'currency' => $item->currency,
                            'exchange_rate' => $item->exchange_rate,
                            'total_price' => (float) $item->total_price,
                            'total_price_lyd' => (float) $item->total_price_lyd,
                            'unit' => $item->product->unit ?? 'قطعة',
                            'notes' => $item->notes,
                            'original_items' => [$item],
                            'same_product_different_price' => true
                        ]);
                    } else {
                        $existingDifferentPrice = $groupedItems->get($key);
                        $existingDifferentPrice['ordered_quantity'] += (float) $item->ordered_quantity;
                        $existingDifferentPrice['total_price'] += (float) $item->total_price;
                        $existingDifferentPrice['total_price_lyd'] += (float) $item->total_price_lyd;
                        $existingDifferentPrice['original_items'][] = $item;
                        $groupedItems->put($key, $existingDifferentPrice);
                    }
                } else {
                    $existing['ordered_quantity'] += (float) $item->ordered_quantity;
                    $existing['total_price'] += (float) $item->total_price;
                    $existing['total_price_lyd'] += (float) $item->total_price_lyd;
                    $existing['original_items'][] = $item;
                    $groupedItems->put($key, $existing);
                }
            }
        }
        
        $groupedItems = $groupedItems->values();
        
        // حساب الإجماليات
        $itemsTotalLYD = $order->items->sum('total_price_lyd');
        $additionalCosts = $order->additional_costs ?? [];
        $additionalCostsTotalLYD = collect($additionalCosts)->sum('amount_lyd');
        $subtotal = $itemsTotalLYD + $additionalCostsTotalLYD;
        $discountAmount = $order->discount_amount ?? 0;
        $finalTotal = $subtotal - $discountAmount;

        return view('purchase_orders.show', compact(
            'order', 
            'groupedItems',
            'itemsTotalLYD',
            'additionalCosts',
            'additionalCostsTotalLYD',
            'subtotal',
            'discountAmount',
            'finalTotal'
        ));
    }

    /**
     * تحديث حالة أمر التوريد
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:approved,partially_received,fully_received,cancelled',
                'comment' => 'nullable|string',
            ]);

            DB::transaction(function () use ($request, $id) {
                $purchaseOrder = PurchaseOrder::findOrFail($id);
                $newStatus = $request->status;

                $purchaseOrder->update([
                    'status' => $newStatus,
                    'approved_by' => $newStatus === 'approved' ? auth()->id() : $purchaseOrder->approved_by,
                    'approved_at' => $newStatus === 'approved' ? now() : $purchaseOrder->approved_at,
                ]);
            });

            return redirect()->route('purchase_orders.show', $id)
                ->with('success', 'تم تحديث حالة أمر التوريد بنجاح!');
        } catch (\Exception $e) {
            Log::error('Error updating purchase order status: ' . $e->getMessage());
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث الحالة.');
        }
    }

    /**
     * طباعة أمر التوريد مع دعم طلبات متعددة
     */
    public function print($id)
    {
        $order = PurchaseOrder::with([
            'purchaseRequests',
            'supplier',
            'warehouse',
            'quotation',
            'items.product',
            'items.purchaseRequestItem.purchaseRequest',
            'createdBy',
            'approvedBy'
        ])->findOrFail($id);

        // التحقق من صلاحية الوصول
        if (!auth()->user()->warehouses->pluck('id')->contains($order->warehouse_id)) {
            abort(403, 'ليس لديك إذن للوصول إلى هذا الأمر.');
        }

        // تجميع الأصناف للطباعة فقط
        $groupedItems = collect();
        
        foreach ($order->items as $item) {
            $productId = $item->product_id;
            $unitPrice = round((float) $item->unit_price, 3);
            $currency = $item->currency;
            
            // مفتاح التجميع: المنتج + السعر (3 خانات) + العملة
            $uniqueKey = $productId . '_' . number_format($unitPrice, 3, '.', '') . '_' . $currency;
            
            if (!$groupedItems->has($uniqueKey)) {
                $groupedItems->put($uniqueKey, [
                    'product' => $item->product,
                    'product_id' => $productId,
                    'ordered_quantity' => (float) $item->ordered_quantity,
                    'unit_price' => $unitPrice,
                    'currency' => $currency,
                    'exchange_rate' => $item->exchange_rate,
                    'total_price' => (float) $item->total_price,
                    'total_price_lyd' => (float) $item->total_price_lyd,
                    'unit' => $item->product->unit ?? 'قطعة',
                    'notes' => $item->notes,
                    'original_items_count' => 1
                ]);
            } else {
                $existing = $groupedItems->get($uniqueKey);
                $existing['ordered_quantity'] += (float) $item->ordered_quantity;
                $existing['total_price'] += (float) $item->total_price;
                $existing['total_price_lyd'] += (float) $item->total_price_lyd;
                $existing['original_items_count']++;
                
                // جمع الملاحظات
                if ($item->notes && !str_contains($existing['notes'] ?? '', $item->notes)) {
                    $existing['notes'] = ($existing['notes'] ?? '') . 
                                       ($existing['notes'] ? ' | ' : '') . 
                                       $item->notes;
                }
                
                $groupedItems->put($uniqueKey, $existing);
            }
        }
        
        $groupedItems = $groupedItems->values();
        
        // حساب الإجماليات
        $itemsTotalLYD = $groupedItems->sum('total_price_lyd');
        $additionalCosts = $order->additional_costs ?? [];
        $additionalCostsTotalLYD = collect($additionalCosts)->sum('amount_lyd');
        $subtotal = $itemsTotalLYD + $additionalCostsTotalLYD;
        $discountAmount = $order->discount_amount ?? 0;
        $finalTotal = $subtotal - $discountAmount;

        return view('purchase_orders.print', compact(
            'order', 
            'groupedItems',
            'itemsTotalLYD',
            'additionalCosts',
            'additionalCostsTotalLYD',
            'subtotal',
            'discountAmount',
            'finalTotal'
        ));
    }

    /**
     * جلب الأصناف المعلقة
     */
    public function getPendingItems($purchaseRequestId)
    {
        try {
            $items = PurchaseRequestItem::with(['product'])
                ->where('purchase_request_id', $purchaseRequestId)
                ->where('status', 'pending')
                ->get();

            return response()->json([
                'success' => true,
                'items' => $items
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting pending items: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب البيانات'
            ], 500);
        }
    }

    /**
     * دالة للتحقق من البيانات
     */
    public function debugSupplierPrices($quotationId, $supplierId)
    {
        try {
            $responses = SupplierQuotationResponse::where([
                'quotation_id' => $quotationId,
                'supplier_id' => $supplierId,
                'status' => 'submitted'
            ])->get();
            
            Log::info('الردود الموجودة:', [
                'count' => $responses->count(),
                'responses' => $responses->toArray()
            ]);

            $items = SupplierQuotationItem::whereHas('supplierResponse', function($q) use ($quotationId, $supplierId) {
                    $q->where('quotation_id', $quotationId)
                      ->where('supplier_id', $supplierId)
                      ->where('status', 'submitted');
                })
                ->whereNotNull('unit_price')
                ->get();

            Log::info('الأصناف الموجودة:', [
                'count' => $items->count(),
                'items' => $items->map(function($item) {
                    return [
                        'id' => $item->id,
                        'quotation_item_id' => $item->quotation_item_id,
                        'unit_price' => $item->unit_price,
                        'currency' => $item->currency,
                        'notes' => $item->notes
                    ];
                })->toArray()
            ]);

            return response()->json([
                'responses_count' => $responses->count(),
                'items_count' => $items->count(),
                'items' => $items->toArray()
            ]);

        } catch (\Exception $e) {
            Log::error('Debug error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    /**
     * أنواع المصاريف الإضافية الثابتة
     */
    private function getAdditionalCostTypes()
    {
        return [
            'shipping' => 'مصروفات نقل',
            'installation' => 'مصروفات تركيب',
            'manufacturing' => 'مصروفات مصنعية',
            'insurance' => 'مصروفات تأمين',
            'other' => 'مصاريف أخرى'
        ];
    }

    /**
     * معالجة المصاريف الإضافية
     */
    private function processAdditionalCosts(Request $request)
    {
        $costs = [];
        $totalLYD = 0;
        
        if ($request->filled('additional_costs')) {
            try {
                $additionalCosts = json_decode($request->additional_costs, true);
                
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($additionalCosts)) {
                    $additionalCosts = [];
                    Log::warning('بيانات المصاريف الإضافية غير صالحة');
                }
                
                foreach ($additionalCosts as $index => $cost) {
                    if (empty($cost['type']) || !isset($cost['amount']) || $cost['amount'] <= 0) {
                        continue;
                    }
                    
                    $costTypes = $this->getAdditionalCostTypes();
                    $name = $cost['name'] ?? ($costTypes[$cost['type']] ?? 'مصروف إضافي');
                    
                    if ($cost['type'] === 'other' && !empty($cost['custom_name'])) {
                        $name = $cost['custom_name'];
                    }
                    
                    $currency = $cost['currency'] ?? 'LYD';
                    $exchangeRate = 1.0;
                    
                    if ($currency !== 'LYD') {
                        $exchangeRate = ExchangeRate::getCurrentRate($currency, 'LYD') ?? 1.0;
                    }
                    
                    $amountLYD = (float) $cost['amount'] * $exchangeRate;
                    $totalLYD += $amountLYD;
                    
                    $costs[] = [
                        'id' => $index + 1,
                        'type' => $cost['type'],
                        'name' => $name,
                        'custom_name' => $cost['custom_name'] ?? null,
                        'amount' => (float) $cost['amount'],
                        'currency' => $currency,
                        'exchange_rate' => $exchangeRate,
                        'amount_lyd' => $amountLYD,
                        'notes' => $cost['notes'] ?? null,
                        'created_at' => now()->toDateTimeString()
                    ];
                }
            } catch (\Exception $e) {
                Log::warning('خطأ في معالجة المصاريف الإضافية: ' . $e->getMessage());
            }
        }
        
        return [
            'costs' => $costs,
            'total_lyd' => $totalLYD
        ];
    }

    /**
     * حساب الخصم
     */
    private function calculateDiscount(Request $request, $subtotal)
    {
        $type = $request->input('discount_type', 'none');
        $value = (float) $request->input('discount_value', 0);
        $amount = 0;
        
        if ($type === 'percentage' && $value > 0 && $value <= 100) {
            $amount = $subtotal * ($value / 100);
        } elseif ($type === 'fixed' && $value > 0) {
            $amount = min($value, $subtotal);
        }
        
        return [
            'type' => $type,
            'value' => $value,
            'amount' => $amount
        ];
    }

    /**
     * حساب إجمالي الأصناف
     */
    private function calculateItemsTotal($request, $exchangeRate, $baseCurrency)
    {
        $totalAmount = 0;
        $totalAmountLYD = 0;
        $itemsData = [];

        foreach ($request->selected_items as $index => $itemId) {
            $quotationItem = QuotationItem::with(['product'])->findOrFail($itemId);
            $quantity = (float) $request->quantities[$index];
            $unitPrice = (float) $request->unit_prices[$index];
            $currency = $request->currencies[$index] ?? 'LYD';
            $itemNote = $request->item_notes[$index] ?? null;
            
            $itemExchangeRate = 1.0;
            if ($currency !== 'LYD') {
                if ($currency !== $baseCurrency) {
                    $itemExchangeRate = ExchangeRate::getCurrentRate($currency, 'LYD') ?? $exchangeRate;
                } else {
                    $itemExchangeRate = $exchangeRate;
                }
            }
            
            $totalPriceOriginal = $quantity * $unitPrice;
            $totalPriceLYD = $totalPriceOriginal * $itemExchangeRate;

            $totalAmount += $totalPriceOriginal;
            $totalAmountLYD += $totalPriceLYD;
            
            $itemsData[] = [
                'quotationItem' => $quotationItem,
                'quantity' => $quantity,
                'unitPrice' => $unitPrice,
                'currency' => $currency,
                'itemExchangeRate' => $itemExchangeRate,
                'totalPriceOriginal' => $totalPriceOriginal,
                'totalPriceLYD' => $totalPriceLYD,
                'itemNote' => $itemNote,
            ];
        }
        
        return [
            'items_data' => $itemsData,
            'total_amount' => $totalAmount,
            'total_amount_lyd' => $totalAmountLYD
        ];
    }

    /**
     * عرض صفحة متابعة الاستلام لأمر توريد
     */
    public function trackReceipt($id)
    {
        $order = PurchaseOrder::with([
            'items.product',
            'goodsReceipts.items' => function($query) {
                $query->where('is_cancelled', false);
            },
            'warehouse',
            'supplier'
        ])->findOrFail($id);
        
        // التحقق من صلاحية الوصول
        $userWarehouses = auth()->user()->warehouses;
        if (!$userWarehouses->pluck('id')->contains($order->warehouse_id)) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }
        
        // تجميع الأصناف المتكررة حسب المنتج
        $groupedItems = [];
        $totalOrdered = 0;
        $totalReceived = 0;
        $totalRemaining = 0;
        
        foreach ($order->items as $item) {
            $productId = $item->product_id;
            
            if (isset($groupedItems[$productId])) {
                $groupedItems[$productId]['ordered_quantity'] += (float) $item->ordered_quantity;
                $groupedItems[$productId]['original_items_count'] += 1;
            } else {
                $groupedItems[$productId] = [
                    'product' => $item->product,
                    'ordered_quantity' => (float) $item->ordered_quantity,
                    'received_quantity' => 0,
                    'unit' => $item->product->unit ?? 'قطعة',
                    'original_items_count' => 1
                ];
            }
        }
        
        // حساب الكميات المستلمة لكل منتج
        foreach ($order->goodsReceipts as $receipt) {
            foreach ($receipt->items as $receiptItem) {
                if (!$receiptItem->is_cancelled) {
                    $purchaseOrderItem = $receiptItem->purchaseOrderItem;
                    if ($purchaseOrderItem) {
                        $productId = $purchaseOrderItem->product_id;
                        if (isset($groupedItems[$productId])) {
                            $groupedItems[$productId]['received_quantity'] += (float) $receiptItem->quantity_received;
                        }
                    }
                }
            }
        }
        
        // تحويل المصفوفة و حساب القيم النهائية
        $trackingItems = [];
        foreach ($groupedItems as $productId => $data) {
            $remainingQty = max(0, $data['ordered_quantity'] - $data['received_quantity']);
            $percentage = $data['ordered_quantity'] > 0 ? 
                round(($data['received_quantity'] / $data['ordered_quantity']) * 100, 2) : 0;
            
            $trackingItems[] = [
                'product' => $data['product'],
                'ordered_quantity' => $data['ordered_quantity'],
                'received_quantity' => $data['received_quantity'],
                'remaining_quantity' => $remainingQty,
                'unit' => $data['unit'],
                'percentage' => $percentage,
                'original_items_count' => $data['original_items_count']
            ];
            
            $totalOrdered += $data['ordered_quantity'];
            $totalReceived += $data['received_quantity'];
            $totalRemaining += $remainingQty;
        }
        
        $stats = [
            'total_items' => count($trackingItems),
            'total_original_items' => $order->items->count(),
            'total_ordered' => $totalOrdered,
            'total_received' => $totalReceived,
            'total_remaining' => $totalRemaining,
            'completion_rate' => $totalOrdered > 0 ? 
                round(($totalReceived / $totalOrdered) * 100, 2) : 0,
            'receipts_count' => $order->goodsReceipts->count(),
        ];
        
        return view('purchase_orders.track_receipt', compact(
            'order',
            'trackingItems',
            'stats'
        ));
    }

 public function destroy($id)
{
    try {
        $order = PurchaseOrder::with([
            'items.quotationItem',
            'goodsReceipts',  // هذه تجلب الكل بما فيه المحذوف
            'purchaseRequests'
        ])->findOrFail($id);

        // ==================== 1. التحقق من الصلاحية ====================
        $userWarehouses = auth()->user()->warehouses;
        if (!$userWarehouses->pluck('id')->contains($order->warehouse_id)) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        // ==================== 2. التحقق من الحالة المسموح بها ====================
        $allowedStatuses = ['pending', 'approved', 'partially_received'];
        if (!in_array($order->status, $allowedStatuses)) {
            return redirect()->route('purchase_orders.show', $order->id)
                ->with('error', '❌ لا يمكن حذف أمر التوريد بعد بدء عملية الاستلام أو اكتمالها.');
        }

        // ==================== 3. ✅ التحقق من وجود استلامات غير محذوفة ====================
        // استخدام withoutTrashed() لتجاهل السجلات المحذوفة
        $activeReceipts = $order->goodsReceipts()->withoutTrashed()->count();
        
        if ($activeReceipts > 0) {
            return redirect()->route('purchase_orders.show', $order->id)
                ->with('error', "❌ لا يمكن حذف أمر التوريد لوجود {$activeReceipts} سند/سندات استلام نشطة مرتبطة به.");
        }

        // ✅ تنبيه بوجود سندات استلام محذوفة
        $deletedReceipts = $order->goodsReceipts()->onlyTrashed()->count();
        if ($deletedReceipts > 0) {
            Log::warning('محاولة حذف أمر توريد مع سندات استلام محذوفة', [
                'order_id' => $order->id,
                'deleted_receipts_count' => $deletedReceipts,
                'user_id' => auth()->id()
            ]);
            
            session()->flash('warning', "⚠️ يوجد {$deletedReceipts} سند/سندات استلام محذوفة مرتبطة بهذا الأمر. سيتم حذفها نهائياً مع الأمر.");
        }

        $orderNumber = $order->order_number;
        $orderId = $order->id;
        $purchaseRequestIds = $order->purchaseRequests->pluck('id')->toArray();
        
        $hasOtherOrdersForRequests = [];
        foreach ($purchaseRequestIds as $prId) {
            $hasOtherOrders = DB::table('purchase_order_purchase_requests')
                ->where('purchase_request_id', $prId)
                ->where('purchase_order_id', '!=', $orderId)
                ->exists();
            $hasOtherOrdersForRequests[$prId] = $hasOtherOrders;
        }

        DB::transaction(function () use ($order, $purchaseRequestIds, $hasOtherOrdersForRequests) {
            // ==================== 4. ✅ حذف سندات الاستلام المحذوفة نهائياً ====================
            // حذف نهائي لكل سندات الاستلام المرتبطة (بما فيها المحذوفة)
            $order->goodsReceipts()->withTrashed()->forceDelete();

            // ==================== 5. تحديث حالة أصناف عرض السعر ====================
            foreach ($order->items as $orderItem) {
                $quotationItem = $orderItem->quotationItem;
                
                if (!$quotationItem) {
                    continue;
                }
                
                $remainingReservedQty = PurchaseOrderItem::where('quotation_item_id', $quotationItem->id)
                    ->where('purchase_order_id', '!=', $order->id)
                    ->sum('ordered_quantity');
                
                $totalQuantity = $quotationItem->quantity;
                
                if ($remainingReservedQty <= 0) {
                    $newStatus = 'available';
                } elseif ($remainingReservedQty >= $totalQuantity - 0.001) {
                    $newStatus = 'fully_reserved';
                } else {
                    $newStatus = 'partially_reserved';
                }
                
                if ($quotationItem->status !== $newStatus) {
                    $quotationItem->update(['status' => $newStatus]);
                }
            }
            
            // ==================== 6. فصل العلاقات وحذف الأصناف ====================
            if (!empty($purchaseRequestIds)) {
                $order->purchaseRequests()->detach($purchaseRequestIds);
            }
            
            $order->items()->delete();
            
            // ==================== 7. ✅ حذف أمر التوريد نهائياً ====================
            $order->forceDelete(); // استخدام forceDelete بدلاً من delete
            
            Log::info('تم حذف أمر التوريد', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'deleted_by' => auth()->id()
            ]);
        });

        // ==================== 8. تحديث حالة طلبات الشراء ====================
        $this->updatePurchaseRequestsAfterDeletion($purchaseRequestIds, $hasOtherOrdersForRequests);

        return redirect()->route('purchase_orders.index')
            ->with('success', "✅ تم حذف أمر التوريد رقم {$orderNumber} بنجاح!");

    } catch (\Exception $e) {
        Log::error('خطأ في حذف أمر التوريد:', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'order_id' => $id
        ]);
        
        // ==================== 9. ✅ تحويل أخطاء MySQL لرسائل عربية ====================
        if (str_contains($e->getMessage(), 'foreign key constraint fails')) {
            return redirect()->back()
                ->with('error', '❌ لا يمكن حذف أمر التوريد لوجود بيانات مرتبطة به في النظام. يرجى حذف البيانات المرتبطة أولاً.');
        }
        
        return redirect()->back()
            ->with('error', '❌ حدث خطأ: ' . $e->getMessage());
    }
}

/**
 * تحديث حالة طلبات الشراء بعد حذف أمر التوريد
 */
private function updatePurchaseRequestsAfterDeletion($purchaseRequestIds, $hasOtherOrdersForRequests)
{
    try {
        foreach ($purchaseRequestIds as $prId) {
            $purchaseRequest = PurchaseRequest::find($prId);
            if (!$purchaseRequest) {
                continue;
            }
            
            $hasOtherOrders = $hasOtherOrdersForRequests[$prId] ?? false;
            $currentStatus = $purchaseRequest->status;
            
            if (!$hasOtherOrders) {
                // إذا لم توجد أوامر أخرى، نعيد الحالة إلى pending
                if ($currentStatus === 'receiving') {
                    $purchaseRequest->update(['status' => 'pending']);
                    
                    Log::info('تم إعادة حالة طلب الشراء إلى pending', [
                        'purchase_request_id' => $prId,
                        'request_number' => $purchaseRequest->request_number
                    ]);
                }
            } else {
                // إذا كانت هناك أوامر أخرى، نتأكد من الحالة الصحيحة
                if ($currentStatus === 'pending') {
                    $hasApprovedOrders = DB::table('purchase_order_purchase_requests as popr')
                        ->join('purchase_orders as po', 'popr.purchase_order_id', '=', 'po.id')
                        ->where('popr.purchase_request_id', $prId)
                        ->whereIn('po.status', ['approved', 'partially_received'])
                        ->exists();
                    
                    if ($hasApprovedOrders) {
                        $purchaseRequest->update(['status' => 'receiving']);
                        
                        Log::info('تم تحديث حالة طلب الشراء إلى receiving', [
                            'purchase_request_id' => $prId,
                            'request_number' => $purchaseRequest->request_number
                        ]);
                    }
                }
            }
        }
    } catch (\Exception $e) {
        Log::warning('خطأ في تحديث حالة طلب الشراء: ' . $e->getMessage());
    }
}}

   