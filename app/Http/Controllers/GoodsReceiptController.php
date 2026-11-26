<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\GoodsReceiptItem;
use App\Models\GoodsReceiptAllocation;
use App\Models\WarehouseProductStock;
use App\Models\StockMovement;
use App\Models\Product;
use App\Models\User;
use App\Models\PurchaseRequestItemAllocation;
use App\Models\ReceiptAdditionalCost;
use App\Models\ReceiptDiscount;
use App\Models\PurchaseRequest;
use App\Helpers\DecimalHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class GoodsReceiptController extends Controller
{
    // ============================================
    // ثوابت للتحكم في أقفال التطبيق
    // ============================================
    const LOCK_TIMEOUT_SECONDS = 60;
    const CACHE_LOCK_PREFIX = 'receipt_lock_';

    /**
     * عرض قائمة أوامر التوريد الجاهزة للاستلام
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $userWarehouses = $user->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('dashboard')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $warehouseIds = $userWarehouses->pluck('id');
        $search = $request->get('search');
        $warehouseFilter = $request->get('warehouse_id');

        $ordersQuery = PurchaseOrder::with([
            'supplier',
            'warehouse',
            'items.product',
            'goodsReceipts.items' => function($query) {
                $query->where('is_cancelled', false);
            }
        ])
        ->whereIn('warehouse_id', $warehouseIds)
        ->whereIn('status', ['approved', 'partially_received'])
        ->whereHas('items', function($itemQuery) {
            $itemQuery->whereRaw('ordered_quantity > COALESCE((
                SELECT SUM(goods_receipt_items.quantity_received)
                FROM goods_receipt_items
                INNER JOIN goods_receipts ON goods_receipt_items.goods_receipt_id = goods_receipts.id
                WHERE goods_receipt_items.purchase_order_item_id = purchase_order_items.id
                AND goods_receipts.status = "completed"
                AND goods_receipt_items.is_cancelled = 0
            ), 0)');
        });

        if ($search) {
            $ordersQuery->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function($s) use ($search) {
                      $s->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('items.product', function($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%")
                        ->orWhere('barcodes', 'like', "%{$search}%");
                  });
            });
        }

        if ($warehouseFilter && in_array($warehouseFilter, $warehouseIds->toArray())) {
            $ordersQuery->where('warehouse_id', $warehouseFilter);
        }

        $orders = $ordersQuery->latest()->paginate(2000);

        $stats = [
            'pending_orders' => $orders->total(),
            'total_receipts' => GoodsReceipt::whereIn('warehouse_id', $warehouseIds)
                ->where('status', 'completed')->count(),
            'today_receipts' => GoodsReceipt::whereIn('warehouse_id', $warehouseIds)
                ->whereDate('created_at', today())
                ->where('status', 'completed')->count(),
        ];

        return view('goods_receipts.index', compact(
            'orders',
            'userWarehouses',
            'search',
            'warehouseFilter',
            'stats'
        ));
    }

    /**
     * صفحة إنشاء إذن استلام جديدة حسب طلبات الشراء
     */
    public function create($orderId)
    {
        try {
            $order = PurchaseOrder::with([
                'items.product',
                'items.purchaseRequestItem.allocations.projectUnit',
                'items.purchaseRequestItem.purchaseRequest',
                'supplier',
                'warehouse',
                'goodsReceipts' => function($query) {
                    $query->where('status', 'completed')
                          ->with(['items' => function($itemQuery) {
                              $itemQuery->where('is_cancelled', false)
                                        ->with('allocations');
                          }]);
                }
            ])->findOrFail($orderId);

            Log::info('Creating receipt for order', [
                'order_id' => $orderId,
                'order_number' => $order->order_number,
                'items_count' => $order->items->count(),
                'receipts_count' => $order->goodsReceipts->count()
            ]);

            // ============================================
            // **التعديل الرئيسي: تجميع حسب طلب الشراء**
            // ============================================
            $groupedByPurchaseRequest = [];
            $allocationIndex = 0;

            foreach ($order->items as $orderItem) {
                $prItem = $orderItem->purchaseRequestItem;
                
                if (!$prItem) {
                    Log::warning('Purchase request item not found', ['order_item_id' => $orderItem->id]);
                    continue;
                }
                
                $purchaseRequestId = $prItem->purchase_request_id;
                $purchaseRequest = $prItem->purchaseRequest;
                $purchaseRequestNumber = $purchaseRequest->request_number ?? 'غير معروف';
                
                // حساب الكمية المستلمة سابقاً لهذا العنصر
                $previouslyReceived = GoodsReceiptItem::where('purchase_order_item_id', $orderItem->id)
                    ->where('is_cancelled', false)
                    ->sum('quantity_received');
                
                $remaining = max(0.0, $orderItem->ordered_quantity - $previouslyReceived);
                
                if ($remaining <= 0) {
                    continue;
                }
                
                // معالجة التوزيعات الأصلية
                $originalAllocations = [];
                if ($prItem && $prItem->allocations->isNotEmpty()) {
                    foreach ($prItem->allocations as $alloc) {
                        $receivedForAllocation = $this->calculateReceivedForAllocation($alloc->id, $orderItem);
                        $remainingAfterPrevious = max(0.0, $alloc->quantity - $receivedForAllocation);
                        $maxForThisReceipt = min($remainingAfterPrevious, $remaining);
                        
                        $originalAllocations[] = [
                            'allocation_id' => $alloc->id,
                            'allocation' => $alloc,
                            'project_unit' => $alloc->projectUnit,
                            'original_quantity' => (float) $alloc->quantity,
                            'received' => (float) $receivedForAllocation,
                            'remaining' => $remainingAfterPrevious,
                            'max_this_receipt' => $maxForThisReceipt,
                            'notes' => $alloc->notes ?? null,
                        ];
                    }
                }
                
                // إنشاء المجموعة إذا لم تكن موجودة
                if (!isset($groupedByPurchaseRequest[$purchaseRequestId])) {
                    $groupedByPurchaseRequest[$purchaseRequestId] = [
                        'purchase_request_id' => $purchaseRequestId,
                        'purchase_request_number' => $purchaseRequestNumber,
                        'purchase_request_date' => $purchaseRequest->request_date ?? null,
                        'purchasing_officer' => $purchaseRequest->purchasing_officer ?? null,
                        'items' => []
                    ];
                }
                
                // حساب العجز الكلي لهذا الطلب
                $totalDeficitThisReceipt = 0.0;
                foreach ($originalAllocations as $alloc) {
                    $totalDeficitThisReceipt += $alloc['max_this_receipt'];
                }
                
                // تحديد السيناريو
                $scenario = $this->determineAllocationScenario(
                    $prItem->quantity ?? 0,
                    $orderItem->ordered_quantity,
                    $totalDeficitThisReceipt,
                    $remaining
                );
                
                // إضافة العنصر للمجموعة
                $groupedByPurchaseRequest[$purchaseRequestId]['items'][] = [
                    'global_index' => $allocationIndex++,
                    'order_item' => $orderItem,
                    'product' => $orderItem->product,
                    'ordered_quantity' => (float) $orderItem->ordered_quantity,
                    'previously_received' => (float) $previouslyReceived,
                    'remaining' => $remaining,
                    'original_allocations' => $originalAllocations,
                    'has_allocations' => !empty($originalAllocations),
                    'allocation_scenario' => $scenario,
                    'total_deficit' => $totalDeficitThisReceipt,
                    'unit' => $orderItem->product->unit ?? 'قطعة',
                    'is_quantity_changed' => abs(($prItem->quantity ?? 0) - $orderItem->ordered_quantity) > 0.0001,
                    'purchase_request_quantity' => $prItem ? (float) $prItem->quantity : 0,
                ];
            }
            
            // ============================================
            // **التحقق من وجود أصناف للاستلام**
            // ============================================
            $hasItemsForReceipt = false;
            foreach ($groupedByPurchaseRequest as $group) {
                if (!empty($group['items'])) {
                    $hasItemsForReceipt = true;
                    break;
                }
            }
            
            if (!$hasItemsForReceipt) {
                return redirect()->route('purchase_orders.show', $orderId)
                    ->with('info', 'تم استلام جميع الأصناف في هذا الأمر بالفعل.');
            }

            $users = User::where('status', 'active')->get(['id', 'name', 'email']);
            $availableWarehouses = auth()->user()->warehouses ?? collect();

            Log::info('Final grouped data for view', [
                'order_id' => $orderId,
                'groups_count' => count($groupedByPurchaseRequest),
                'total_items' => array_sum(array_map(fn($group) => count($group['items']), $groupedByPurchaseRequest))
            ]);

            return view('goods_receipts.create', [
                'order' => $order,
                'groupedItems' => $groupedByPurchaseRequest,
                'users' => $users,
                'availableWarehouses' => $availableWarehouses,
                'isFirstReceipt' => $order->goodsReceipts->count() === 0,
                'today' => now()->format('Y-m-d'),
            ]);

        } catch (\Exception $e) {
            Log::error('Error in GoodsReceiptController@create: ' . $e->getMessage(), [
                'order_id' => $orderId,
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->route('purchase_orders.show', $orderId)
                ->with('error', 'حدث خطأ في تحضير نموذج الاستلام: ' . $e->getMessage());
        }
    }

    /**
     * حفظ إذن الاستلام الجديد - مع دعم كامل للاستلام المتزامن
     */
    public function store(Request $request, $orderId)
    {
        // ============================================
        // **قفل على مستوى التطبيق لمنع التنفيذ المتزامن لنفس الأمر**
        // ============================================
        $lockKey = self::CACHE_LOCK_PREFIX . $orderId;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            Log::warning('Concurrent receipt attempt detected', ['order_id' => $orderId]);
            return back()->with('error', 'يتم معالجة استلام لهذا الأمر حالياً، حاول مرة أخرى بعد لحظات.');
        }

        try {
            // ============================================
            // **بدء المعاملة مع قفل قاعدة البيانات**
            // ============================================
            DB::beginTransaction();

            // ✅ قفل أمر الشراء لمنع التعديل المتزامن
            $order = PurchaseOrder::where('id', $orderId)
                ->lockForUpdate()
                ->with([
                    'items.product',
                    'items.purchaseRequestItem.allocations.projectUnit',
                    'supplier'
                ])
                ->firstOrFail();

            // ✅ التحقق من صحة البيانات
            $validator = Validator::make($request->all(), [
                'warehouse_id' => 'required|integer|exists:warehouses,id',
                'receipt_date' => 'required|date|date_format:Y-m-d|before_or_equal:today',
                'items' => 'required|array|min:1',
                'items.*.item_id' => 'required|integer|exists:purchase_order_items,id',
                'items.*.quantity_received' => 'nullable|numeric|min:0|max:999999.999',
                'items.*.expiry_date' => 'nullable|date|after_or_equal:today',
                'items.*.notes' => 'nullable|string|max:500',
                'items.*.is_cancelled' => 'nullable|in:0,1',
                'inventory_protocol_number' => 'nullable|string|max:100',
                'receiving_protocol_number' => 'nullable|string|max:100',
                'project_name' => 'nullable|string|max:200',
                'delivered_by' => 'nullable|exists:users,id',
                'vehicle_number' => 'nullable|string|max:50',
                'driver_name' => 'nullable|string|max:100',
                'delivery_notes' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                $lock->release();
                return back()->withErrors($validator)->withInput();
            }

            // ============================================
            // **التحقق من التوزيعات قبل الحفظ**
            // ============================================
            $allocationValidation = $this->validateAllocations($request, $order);
            if (!$allocationValidation['valid']) {
                DB::rollBack();
                $lock->release();
                return back()->with('error', $allocationValidation['message'])->withInput();
            }

            // ============================================
            // **إنشاء إذن الاستلام (مع قفل فريد للرقم)**
            // ============================================
            $receiptNumber = $this->generateReceiptNumberWithLock($request->warehouse_id);
            
            $receipt = GoodsReceipt::create([
                'receipt_number' => $receiptNumber,
                'inventory_protocol_number' => $request->inventory_protocol_number,
                'receiving_protocol_number' => $request->receiving_protocol_number,
                'project_name' => $request->project_name,
                'purchase_order_id' => $orderId,
                'supplier_id' => $order->supplier_id,
                'warehouse_id' => $request->warehouse_id,
                'receipt_date' => $request->receipt_date,
                'received_by' => auth()->id(),
                'delivered_by' => $request->delivered_by,
                'vehicle_number' => $request->vehicle_number,
                'driver_name' => $request->driver_name,
                'delivery_notes' => $request->delivery_notes,
                'notes' => $request->notes,
                'status' => 'completed',
                'is_first_receipt' => GoodsReceipt::where('purchase_order_id', $orderId)
                    ->where('status', 'completed')
                    ->count() == 0,
            ]);

            $itemsTotalLyd = 0.0;
            $allocationErrors = [];

            // ============================================
            // **معالجة كل عنصر من عناصر الاستلام**
            // ============================================
            foreach ($request->items as $globalIndex => $itemData) {
                $itemId = $itemData['item_id'] ?? null;
                $qtyReceived = floatval($itemData['quantity_received'] ?? 0);
                $isCancelled = ($itemData['is_cancelled'] ?? false) == true;

                $orderItem = $order->items->firstWhere('id', $itemId);
                if (!$orderItem) {
                    Log::warning('Order item not found', ['item_id' => $itemId, 'global_index' => $globalIndex]);
                    continue;
                }

                if ($isCancelled || $qtyReceived <= 0) {
                    $this->createCancelledItem($receipt, $orderItem, $itemData);
                    continue;
                }

                // ✅ التحقق من عدم تجاوز المتبقي مع قفل إضافي
                $prev = GoodsReceiptItem::where('purchase_order_item_id', $orderItem->id)
                    ->where('is_cancelled', false)
                    ->lockForUpdate() // ⭐ قفل إضافي للصفوف
                    ->sum('quantity_received');

                $maxAllowed = $orderItem->ordered_quantity - $prev;
                if ($qtyReceived > $maxAllowed + 0.0001) {
                    throw new \Exception("كمية {$orderItem->product->name} ({$qtyReceived}) تتجاوز المتبقي ({$maxAllowed})");
                }

                // حساب السعر بالدينار الليبي
                $unitPriceLyd = $orderItem->unit_price_lyd ?? 0;
                if ($unitPriceLyd == 0 && isset($orderItem->unit_price) && $orderItem->unit_price > 0) {
                    $unitPriceLyd = $orderItem->unit_price * ($order->exchange_rate ?? 1.0);
                }
                
                $totalPriceLyd = $qtyReceived * $unitPriceLyd;

                // إنشاء بند الاستلام
                $receiptItem = GoodsReceiptItem::create([
                    'goods_receipt_id'        => $receipt->id,
                    'purchase_order_item_id'  => $orderItem->id,
                    'product_id'              => $orderItem->product_id,
                    'quantity_ordered'        => $orderItem->ordered_quantity,
                    'quantity_received'       => $qtyReceived,
                    'quantity_rejected'       => 0,
                    'unit_price'              => $orderItem->unit_price ?? 0,
                    'unit_price_lyd'          => $unitPriceLyd,
                    'total_price'             => $qtyReceived * ($orderItem->unit_price ?? 0),
                    'total_price_lyd'         => $totalPriceLyd,
                    'expiry_date'             => $itemData['expiry_date'] ?? null,
                    'notes'                   => $itemData['notes'] ?? null,
                    'is_cancelled'            => false,
                ]);

                $itemsTotalLyd += $receiptItem->total_price_lyd;

                // معالجة التوزيعات إذا كانت موجودة
                $allocJson = $request->input("allocation_data.{$globalIndex}");
                $prItem = $orderItem->purchaseRequestItem;

                if ($prItem && $prItem->allocations->isNotEmpty() && $allocJson && $allocJson !== '') {
                    $result = $this->processManualAllocation($receiptItem, $allocJson, $orderItem, $qtyReceived);
                    if (!$result['success']) {
                        $allocationErrors[] = $result['message'];
                    }
                }

                // ✅ تحديث المخزون بطريقة آمنة للاستلام المتزامن
                $this->updateStockSafely(
                    $receiptItem->product_id,
                    $request->warehouse_id,
                    $qtyReceived,
                    'add',
                    $receiptItem,
                    $receipt
                );
            }

            if (!empty($allocationErrors)) {
                throw new \Exception(implode("\n", $allocationErrors));
            }

            // ============================================
            // **تحديث إجمالي الأصناف**
            // ============================================
            $receipt->update(['total_amount_lyd' => $itemsTotalLyd]);

            // ============================================
            // **تطبيق الخصومات والمصاريف**
            // ============================================
            if ($receipt->is_first_receipt) {
                Log::info('First receipt - applying full costs and proportional discounts', [
                    'receipt_id' => $receipt->id,
                    'items_total' => $itemsTotalLyd,
                ]);
                $this->applyFirstReceiptFinancials($receipt, $order, $itemsTotalLyd);
            } else {
                Log::info('Subsequent receipt - applying only proportional discounts', [
                    'receipt_id' => $receipt->id,
                    'items_total' => $itemsTotalLyd,
                ]);
                $this->applySubsequentReceiptFinancials($receipt, $order, $itemsTotalLyd);
            }

            // ============================================
            // **تحديث الحالات (مع أقفال)**
            // ============================================
            $this->updatePurchaseOrderStatusWithLock($order);
            $this->updateProductPricesWithLock($receipt);
            $this->updatePurchaseRequestStatusAfterReceipt($order);

            DB::commit();

            $pairs = DB::table('goods_receipt_allocations as gra')
                ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                ->join('purchase_request_item_allocations as pria', 'gra.purchase_request_item_allocation_id', '=', 'pria.id')
                ->where('gri.goods_receipt_id', $receipt->id)
                ->select('gri.product_id', 'pria.project_unit_id')
                ->get()
                ->map(fn ($row) => [(int) $row->product_id, (int) $row->project_unit_id])
                ->all();
            app(\App\Services\StockCalculationService::class)->refreshUnitBalances($pairs);

            // ============================================
            // **تحرير القفل**
            // ============================================
            $lock->release();

            return redirect()->route('goods-receipts.print', $receipt->id)
                ->with('success', 'تم حفظ إذن الاستلام بنجاح');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('خطأ في حفظ إذن الاستلام', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'حدث خطأ أثناء الحفظ: ' . $e->getMessage())->withInput();
        }
    }

    // ============================================
    // **الدوال الأساسية المحسّنة للاستلام المتزامن**
    // ============================================

    /**
     * توليد رقم إذن الاستلام مع قفل مضمون ضد التكرار
     */
    private function generateReceiptNumberWithLock($warehouseId)
    {
        $year = date('y');
        $month = date('m');
        $prefix = "GR-W{$warehouseId}-{$year}{$month}-";
        
        return DB::transaction(function () use ($prefix, $warehouseId) {
            // ✅ قفل الصفوف لمنع التكرار في الاستلام المتزامن
            $lastReceipt = GoodsReceipt::withTrashed()
                ->where('receipt_number', 'like', $prefix . '%')
                ->orderBy('receipt_number', 'desc')
                ->lockForUpdate()
                ->first();
            
            $lastNumber = $lastReceipt ? 
                (int) substr($lastReceipt->receipt_number, strlen($prefix)) : 0;
            
            $newNumber = $lastNumber + 1;
            $newReceiptNumber = $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
            
            // ✅ التحقق الإضافي من عدم وجود الرقم (للسلامة القصوى)
            $exists = GoodsReceipt::withTrashed()
                ->where('receipt_number', $newReceiptNumber)
                ->exists();
            
            if ($exists) {
                // في حالة نادرة جداً، نعيد المحاولة برقم آخر
                throw new \Exception('تعارض في توليد رقم الإذن، حاول مرة أخرى');
            }
            
            return $newReceiptNumber;
        });
    }

    /**
     * تحديث المخزون بشكل آمن للاستلام المتزامن
     */
    private function updateStockSafely($productId, $warehouseId, $quantity, $operation, $receiptItem = null, $receipt = null)
    {
        try {
            DB::transaction(function () use ($productId, $warehouseId, $quantity, $operation, $receiptItem, $receipt) {
                // ✅ قفل الصف لمنع التحديث المتزامن
                $stock = WarehouseProductStock::where('product_id', $productId)
                    ->where('warehouse_id', $warehouseId)
                    ->lockForUpdate()
                    ->first();
                
                if (!$stock) {
                    if ($operation === 'add') {
                        $stock = WarehouseProductStock::create([
                            'product_id' => $productId,
                            'warehouse_id' => $warehouseId,
                            'stock' => 0,
                        ]);
                    } else {
                        throw new \Exception("لا يوجد رصيد للمنتج {$productId} في المخزن {$warehouseId}");
                    }
                }
                
                // ✅ التحقق من كفاية الرصيد قبل الطرح
                if ($operation === 'subtract' && $stock->stock < $quantity - 0.0001) {
                    throw new \Exception("رصيد غير كافٍ للمنتج {$productId}");
                }
                
                // ✅ تحديث الرصيد
                $newStock = $operation === 'add' 
                    ? $stock->stock + $quantity 
                    : $stock->stock - $quantity;
                
                $stock->stock = $newStock;
                $stock->last_stock_update = now();
                $stock->save();
                
                // ✅ إنشاء حركة المخزون إذا كان هناك بيانات
                if ($receiptItem && $receipt) {
                    StockMovement::create([
                        'product_id' => $receiptItem->product_id,
                        'goods_receipt_id' => $receipt->id,
                        'purchase_order_id' => $receiptItem->purchaseOrderItem->purchase_order_id ?? null,
                        'quantity' => $operation === 'add' ? $quantity : -$quantity,
                        'movement_type' => $operation === 'add' ? 'Purchase Order Receipt' : 'Receipt Cancellation',
                        'movement_date' => $receipt->receipt_date ?? now(),
                        'warehouse_id' => $warehouseId,
                        'created_by' => auth()->id(),
                    ]);
                }
                
                return $stock;
            });
        } catch (\Exception $e) {
            Log::error('Error in updateStockSafely', [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'operation' => $operation,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

   
    /**
 * تحديث حالة أمر التوريد مع قفل للاستلام المتزامن
 */
private function updatePurchaseOrderStatusWithLock(PurchaseOrder $order)
{
    DB::transaction(function () use ($order) {
        // ✅ قفل الأمر لمنع التحديث المتزامن
        $lockedOrder = PurchaseOrder::where('id', $order->id)
            ->lockForUpdate()
            ->first();
        
        $lockedOrder->load(['items']);
        
        // ============================================
        // حساب الكميات المستلمة بشكل صحيح
        // ============================================
        $hasAnyReceived = false;
        $isFullyReceived = true;
        $totalReceived = 0;
        $totalOrdered = 0;
        
        foreach ($lockedOrder->items as $item) {
            // حساب الكمية المستلمة من جميع الإذونات (غير الملغية)
            $received = GoodsReceiptItem::where('purchase_order_item_id', $item->id)
                ->where('is_cancelled', false)
                ->sum('quantity_received');
            
            $totalOrdered += $item->ordered_quantity;
            $totalReceived += $received;
            
            if ($received > 0) {
                $hasAnyReceived = true;
            }
            
            // التحقق من اكتمال الاستلام لهذا الصنف
            if ($received < $item->ordered_quantity - 0.001) {
                $isFullyReceived = false;
            }
        }
        
        // ============================================
        // ✅ تحديد الحالة الصحيحة (الجزء المعدل)
        // ============================================
        if (!$hasAnyReceived || $totalReceived == 0) {
            // ✅ لم يتم استلام أي شيء → حالة معتمد
            $newStatus = 'approved';
        } elseif ($isFullyReceived) {
            // ✅ تم استلام الكل → حالة مستلم بالكامل
            $newStatus = 'fully_received';
        } else {
            // ✅ تم استلام جزء → حالة مستلم جزئياً
            $newStatus = 'partially_received';
        }
        
        // ============================================
        // تحديث الحالة إذا تغيرت
        // ============================================
        if ($lockedOrder->status !== $newStatus) {
            $lockedOrder->update(['status' => $newStatus]);
            
            Log::info('Purchase order status updated', [
                'order_id' => $lockedOrder->id,
                'old_status' => $order->status,
                'new_status' => $newStatus,
                'total_received' => $totalReceived,
                'total_ordered' => $totalOrdered,
            ]);
        }
    });
}

/**
 * تحديث أسعار المنتجات مع قفل للاستلام المتزامن
 * يتم حساب المتوسط من goods_receipts فقط
 * يتم تجاهل الحركات التي سعرها 0
 */
private function updateProductPricesWithLock(GoodsReceipt $receipt)
{
    try {
        Log::info('بدء تحديث أسعار المنتجات مع قفل', [
            'receipt_id' => $receipt->id,
            'receipt_number' => $receipt->receipt_number,
        ]);

        foreach ($receipt->items()->where('is_cancelled', false)->get() as $item) {
            if ($item->quantity_received <= 0) {
                continue;
            }

            // ✅ تجاهل الحركات التي سعرها صفر
            if ($item->unit_price_lyd == 0 || $item->unit_price == 0) {
                Log::warning('⚠️ تجاهل حركة بسعر صفر', [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity_received,
                    'unit_price' => $item->unit_price,
                    'unit_price_lyd' => $item->unit_price_lyd,
                ]);
                continue;
            }

            DB::transaction(function () use ($item, $receipt) {
                // ✅ قفل المنتج لمنع التحديث المتزامن
                $product = Product::where('id', $item->product_id)
                    ->lockForUpdate()
                    ->first();
                
                if (!$product) {
                    Log::warning('المنتج غير موجود', ['product_id' => $item->product_id]);
                    return;
                }

                // ========== حساب المتوسط المرجح ==========
                
                // ✅ الرصيد الحالي من كل المخازن
                $currentStock = WarehouseProductStock::where('product_id', $item->product_id)
                    ->sum('stock') - $item->quantity_received;
                
                // ✅ السعر الحالي للمنتج
                $currentPrice = $product->purchase_price ?: 0;
                
                // ✅ القيمة الحالية
                $currentValue = $currentStock * $currentPrice;
                
                // ✅ الاستلام الجديد
                $newQuantity = (float) $item->quantity_received;
                $newPrice = (float) $item->unit_price_lyd;
                $newValue = $newQuantity * $newPrice;
                
                // ✅ الرصيد الجديد
                $newStock = $currentStock + $newQuantity;
                
                // ✅ إجمالي القيمة
                $totalValue = $currentValue + $newValue;
                
                // ✅ المتوسط المرجح
                $averagePrice = $newStock > 0 ? $totalValue / $newStock : $newPrice;
                
                // ✅ تحديث المنتج
                $product->purchase_price = $averagePrice;
                $product->price = $averagePrice;
                $product->save();
                
                Log::info('✅ تم تحديث سعر المنتج', [
                    'product_id' => $product->id,
                    'old_price' => $currentPrice,
                    'new_price' => $averagePrice,
                    'stock_before' => $currentStock,
                    'new_quantity' => $newQuantity,
                    'stock_after' => $newStock,
                ]);
            });
        }

        Log::info('انتهى تحديث أسعار المنتجات', [
            'receipt_id' => $receipt->id,
            'status' => 'success'
        ]);

    } catch (\Exception $e) {
        Log::error('فشل تحديث أسعار المنتجات', [
            'receipt_id' => $receipt->id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        throw $e;
    }
}

    // ============================================
    // **الدوال المساعدة (مع تحسينات الأمان)**
    // ============================================

    /**
     * حساب المستلم سابقاً لتوزيع معين
     */
    private function calculateReceivedForAllocation($allocationId, PurchaseOrderItem $orderItem)
    {
        try {
            $result = DB::table('goods_receipt_allocations as gra')
                ->join('goods_receipt_items as gri', 'gra.goods_receipt_item_id', '=', 'gri.id')
                ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
                ->join('purchase_order_items as poi', 'gri.purchase_order_item_id', '=', 'poi.id')
                ->where('gra.purchase_request_item_allocation_id', $allocationId)
                ->where('poi.purchase_request_item_id', $orderItem->purchase_request_item_id)
                ->where('gr.status', 'completed')
                ->where('gri.is_cancelled', false)
                ->sum('gra.quantity');
            
            return $result ? (float) $result : 0.0;
            
        } catch (\Exception $e) {
            Log::error('Error in calculateReceivedForAllocation', [
                'allocation_id' => $allocationId,
                'order_item_id' => $orderItem->id,
                'error' => $e->getMessage()
            ]);
            return 0.0;
        }
    }

    /**
     * حساب المتبقي لتوزيع معين
     */
    private function getRemainingForAllocation($allocationId, PurchaseOrderItem $orderItem): float
    {
        $alloc = PurchaseRequestItemAllocation::find($allocationId);
        if (!$alloc) return 0.0;

        $received = $this->calculateReceivedForAllocation($allocationId, $orderItem);
        return max(0.0, $alloc->quantity - $received);
    }

    /**
     * التحقق من التوزيعات قبل الحفظ
     */
    private function validateAllocations(Request $request, PurchaseOrder $order)
    {
        $errors = [];

        foreach ($request->items as $globalIndex => $itemData) {
            $itemId = $itemData['item_id'] ?? null;
            $quantityReceived = floatval($itemData['quantity_received'] ?? 0);
            $isCancelled = ($itemData['is_cancelled'] ?? false) == true;

            if ($isCancelled || $quantityReceived <= 0) {
                continue;
            }

            $orderItem = $order->items->firstWhere('id', $itemId);
            if (!$orderItem) continue;

            $prItem = $orderItem->purchaseRequestItem;
            
            if (!$prItem || !$prItem->allocations->count()) {
                continue;
            }

            $allocationData = $request->input("allocation_data.{$globalIndex}");
            
            // حساب العجز الكلي المتبقي
            $totalRemainingDeficit = 0;
            foreach ($prItem->allocations as $alloc) {
                $receivedForAllocation = $this->calculateReceivedForAllocation($alloc->id, $orderItem);
                $remainingAfterPrevious = max(0.0, $alloc->quantity - $receivedForAllocation);
                $totalRemainingDeficit += min($remainingAfterPrevious, $quantityReceived);
            }
            
            // تحديد السيناريو
            $scenario = $this->determineAllocationScenario(
                $prItem->quantity ?? 0,
                $orderItem->ordered_quantity,
                $totalRemainingDeficit,
                $quantityReceived
            );
            
            // التحقق من الحاجة للإدخال اليدوي
            if ($scenario['needs_manual_input']) {
                if (!$allocationData || $allocationData === '') {
                    $productName = $orderItem->product->name ?? 'صنف غير معروف';
                    $errors[] = "{$productName}: {$scenario['reason']}";
                }
            }
            
            // التحقق من صحة بيانات التوزيع
            if ($allocationData && $allocationData !== '') {
                $validation = $this->validateAllocationData($allocationData, $quantityReceived, $orderItem);
                if (!$validation['valid']) {
                    $errors[] = "{$orderItem->product->name}: {$validation['message']}";
                }
            }
        }

        return [
            'valid' => empty($errors),
            'message' => implode('<br>', $errors)
        ];
    }

    /**
     * تحديد سيناريو التوزيع
     */
    private function determineAllocationScenario($prQty, $poQty, $totalRemainingDeficit, $quantityToReceiveThisReceipt)
    {
        $prQty = floatval($prQty);
        $poQty = floatval($poQty);
        $totalRemainingDeficit = floatval($totalRemainingDeficit);
        $quantityToReceiveThisReceipt = floatval($quantityToReceiveThisReceipt);

        // 1. إذا كانت الكمية المستلمة صفر
        if ($quantityToReceiveThisReceipt <= 0) {
            return [
                'type'               => 'no_action',
                'reason'             => 'لا كمية للاستلام',
                'needs_manual_input' => false,
                'allow_auto'         => false,
                'css_class'          => 'secondary',
                'icon'               => 'dash-circle'
            ];
        }

        // 2. إذا كان هناك تغيير في الكمية
        if (abs($prQty - $poQty) > 0.0001) {
            return [
                'type'               => 'forced_manual',
                'reason'             => 'تغيير الكمية بين طلب الشراء وأمر التوريد → توزيع يدوي إجباري',
                'needs_manual_input' => true,
                'allow_auto'         => false,
                'css_class'          => 'danger',
                'icon'               => 'exclamation-triangle-fill'
            ];
        }

        // 3. إكمال كامل المتبقي
        if (abs($quantityToReceiveThisReceipt - $totalRemainingDeficit) < 0.0001 && $totalRemainingDeficit > 0) {
            return [
                'type'               => 'auto_complete',
                'reason'             => 'إكمال كامل المتبقي → توزيع تلقائي',
                'needs_manual_input' => false,
                'allow_auto'         => true,
                'css_class'          => 'success',
                'icon'               => 'check-circle-fill'
            ];
        }

        // 4. استلام جزئي
        if ($quantityToReceiveThisReceipt < $totalRemainingDeficit - 0.0001) {
            return [
                'type'               => 'forced_partial',
                'reason'             => 'استلام جزئي → توزيع يدوي إجباري',
                'needs_manual_input' => true,
                'allow_auto'         => false,
                'css_class'          => 'warning',
                'icon'               => 'hand-index-thumb-fill'
            ];
        }

        // 5. كمية أكبر من العجز
        if ($quantityToReceiveThisReceipt > $totalRemainingDeficit + 0.0001) {
            return [
                'type'               => 'forced_excess',
                'reason'             => 'الكمية أكبر من العجز → توزيع يدوي إجباري',
                'needs_manual_input' => true,
                'allow_auto'         => false,
                'css_class'          => 'danger',
                'icon'               => 'exclamation-triangle-fill'
            ];
        }

        // 6. الحالة الافتراضية
        return [
            'type'               => 'manual_default',
            'reason'             => 'يُفضل التوزيع يدوياً للتأكد',
            'needs_manual_input' => true,
            'allow_auto'         => false,
            'css_class'          => 'info',
            'icon'               => 'info-circle-fill'
        ];
    }

    /**
     * التحقق من صحة بيانات التوزيع
     */
    private function validateAllocationData($allocationData, $quantityReceived, $orderItem)
    {
        try {
            $allocations = json_decode($allocationData, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['valid' => false, 'message' => 'بيانات توزيع غير صالحة'];
            }

            $totalAllocated = 0;

            foreach ($allocations as $alloc) {
                $allocQty = floatval($alloc['quantity'] ?? 0);
                $originalId = $alloc['original_allocation_id'] ?? null;

                if ($allocQty > 0 && $originalId) {
                    $totalAllocated += $allocQty;

                    $maxAllowed = $this->getRemainingForAllocation($originalId, $orderItem);
                    if ($allocQty > $maxAllowed + 0.001) {
                        return [
                            'valid' => false,
                            'message' => "الكمية ({$allocQty}) تتجاوز المتبقي ({$maxAllowed}) للتوزيع"
                        ];
                    }
                }
            }

            if (abs($totalAllocated - $quantityReceived) > 0.001) {
                return [
                    'valid' => false,
                    'message' => "مجموع التوزيعات ({$totalAllocated}) ≠ الكمية ({$quantityReceived})"
                ];
            }

            return ['valid' => true, 'message' => ''];

        } catch (\Exception $e) {
            return ['valid' => false, 'message' => 'خطأ في معالجة بيانات التوزيع'];
        }
    }

    /**
     * معالجة التوزيع اليدوي
     */
    private function processManualAllocation($receiptItem, $allocationJson, $orderItem, $quantityReceived)
    {
        $allocations = json_decode($allocationJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['success' => false, 'message' => 'بيانات التوزيع غير صالحة (JSON)'];
        }

        $totalAllocated = 0.0;

        foreach ($allocations as $alloc) {
            $qty = floatval($alloc['quantity'] ?? 0);
            if ($qty <= 0) continue;

            $allocId = $alloc['original_allocation_id'] ?? null;
            if (!$allocId) continue;

            $maxAllowed = $this->getRemainingForAllocation($allocId, $orderItem);
            if ($qty > $maxAllowed + 0.0001) {
                return ['success' => false, 'message' => "تجاوز الكمية المسموح بها لتخصيص #{$allocId}"];
            }

            GoodsReceiptAllocation::create([
                'goods_receipt_item_id' => $receiptItem->id,
                'purchase_request_item_allocation_id' => $allocId,
                'quantity' => $qty,
                'notes' => $alloc['notes'] ?? 'توزيع يدوي',
            ]);

            $totalAllocated += $qty;
        }

        if (abs($totalAllocated - $quantityReceived) > 0.0001) {
            return ['success' => false, 'message' => "مجموع التوزيعات ({$totalAllocated}) لا يساوي الكمية المستلمة ({$quantityReceived})"];
        }

        return ['success' => true, 'message' => ''];
    }

    /**
     * تطبيق المصاريف والخصومات لأول استلام
     */
    private function applyFirstReceiptFinancials(GoodsReceipt $receipt, PurchaseOrder $order, float $itemsTotalLyd)
    {
        Log::info('===== APPLYING FIRST RECEIPT FINANCIALS =====', [
            'receipt_id' => $receipt->id,
            'receipt_number' => $receipt->receipt_number,
            'items_total' => $itemsTotalLyd,
        ]);

        $existingDiscounts = ReceiptDiscount::where('goods_receipt_id', $receipt->id)->count();
        if ($existingDiscounts > 0) {
            Log::warning('Receipt already has discounts, skipping...');
            $this->updateAllReceiptTotals($receipt);
            return;
        }

        // المصاريف الإضافية
        $additionalCosts = $this->parseAdditionalCosts($order->additional_costs);
        foreach ($additionalCosts as $cost) {
            ReceiptAdditionalCost::create([
                'goods_receipt_id' => $receipt->id,
                'type' => $cost['type'],
                'name' => $cost['name'],
                'amount_lyd' => $cost['amount_lyd'],
                'notes' => $cost['notes'] ?? 'تطبيق كامل المصاريف في أول استلام',
            ]);
        }

        // الخصومات
        if ($order->discount_value > 0) {
            $discountAmount = $itemsTotalLyd * ($order->discount_value / 100);
            
            ReceiptDiscount::create([
                'goods_receipt_id' => $receipt->id,
                'type' => 'percentage',
                'value' => $order->discount_value,
                'amount_lyd' => $discountAmount,
                'reason' => "خصم نسبة {$order->discount_value}% على قيمة الأصناف",
            ]);
        }

        $this->updateAllReceiptTotals($receipt);
    }

    /**
     * تطبيق الخصومات للاستلامات اللاحقة
     */
    private function applySubsequentReceiptFinancials(GoodsReceipt $receipt, PurchaseOrder $order, float $itemsTotalLyd)
    {
        Log::info('===== APPLYING SUBSEQUENT RECEIPT FINANCIALS =====', [
            'receipt_id' => $receipt->id,
            'receipt_number' => $receipt->receipt_number,
            'items_total' => $itemsTotalLyd,
        ]);

        $existingDiscounts = ReceiptDiscount::where('goods_receipt_id', $receipt->id)->count();
        if ($existingDiscounts > 0) {
            Log::warning('Receipt already has discounts, skipping...');
            $this->updateAllReceiptTotals($receipt);
            return;
        }
        
        if ($order->discount_value > 0 && $itemsTotalLyd > 0) {
            $discountAmount = $itemsTotalLyd * ($order->discount_value / 100);
            
            ReceiptDiscount::create([
                'goods_receipt_id' => $receipt->id,
                'type' => 'percentage',
                'value' => $order->discount_value,
                'amount_lyd' => $discountAmount,
                'reason' => "خصم نسبة {$order->discount_value}% على قيمة هذا الاستلام",
            ]);
        }

        $this->updateAllReceiptTotals($receipt);
    }

    /**
     * تحديث جميع مجاميع إذن الاستلام
     */
    private function updateAllReceiptTotals(GoodsReceipt $receipt)
    {
        try {
            $receipt->refresh();
            $receipt->load(['items' => function($query) {
                $query->where('is_cancelled', false);
            }, 'additionalCosts', 'discounts']);
            
            $totalItemsAmount = $receipt->items->sum('total_price_lyd');
            $totalAdditionalCosts = $receipt->additionalCosts->sum('amount_lyd');
            $totalDiscounts = $receipt->discounts->sum('amount_lyd');
            $netAmount = $totalItemsAmount + $totalAdditionalCosts - $totalDiscounts;
            
            $receipt->update([
                'total_amount_lyd' => $totalItemsAmount,
                'total_additional_costs' => $totalAdditionalCosts,
                'total_discounts' => $totalDiscounts,
                'net_amount_lyd' => $netAmount,
            ]);
            
        } catch (\Exception $e) {
            Log::error('ERROR updating receipt totals', [
                'receipt_id' => $receipt->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * تحليل بيانات المصاريف الإضافية
     */
    private function parseAdditionalCosts($additionalCosts)
    {
        if (empty($additionalCosts)) {
            return [];
        }

        $costsArray = [];

        if (is_string($additionalCosts)) {
            $trimmed = trim($additionalCosts);
            if (empty($trimmed) || $trimmed === 'null' || $trimmed === '[]') {
                return [];
            }

            try {
                $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    $costsArray = $decoded;
                }
            } catch (\Exception $e) {
                Log::warning('Failed to decode additional costs JSON', [
                    'additional_costs' => $additionalCosts,
                    'error' => $e->getMessage()
                ]);
                return [];
            }
        } elseif (is_array($additionalCosts)) {
            $costsArray = $additionalCosts;
        } else {
            return [];
        }

        $validDetails = [];
        foreach ($costsArray as $detail) {
            if (!is_array($detail)) {
                continue;
            }

            $amount = $detail['amount_lyd'] ?? $detail['amount'] ?? 0;
            if (!is_numeric($amount) || $amount < 0) {
                continue;
            }

            $validDetails[] = [
                'type' => $detail['type'] ?? 'other',
                'name' => $detail['name'] ?? 'مصروف إضافي',
                'amount_lyd' => (float) $amount,
                'notes' => $detail['notes'] ?? null,
            ];
        }

        return $validDetails;
    }

    /**
     * إنشاء بند ملغي
     */
    private function createCancelledItem($receipt, $orderItem, $itemData)
    {
        GoodsReceiptItem::create([
            'goods_receipt_id' => $receipt->id,
            'purchase_order_item_id' => $orderItem->id,
            'product_id' => $orderItem->product_id,
            'quantity_ordered' => $orderItem->ordered_quantity,
            'quantity_received' => 0,
            'quantity_rejected' => 0,
            'unit_price' => 0,
            'unit_price_lyd' => 0,
            'total_price' => 0,
            'total_price_lyd' => 0,
            'expiry_date' => null,
            'is_cancelled' => true,
            'cancellation_reason' => $itemData['notes'] ?? 'لم يأتي من المورد',
            'notes' => 'ملغى من الاستلام',
        ]);
    }

    /**
     * تحديث حالة طلب الشراء بعد الاستلام
     */
    private function updatePurchaseRequestStatusAfterReceipt($purchaseOrder)
    {
        try {
            $purchaseOrder->load('purchaseRequests');
            
            foreach ($purchaseOrder->purchaseRequests as $purchaseRequest) {
                $oldStatus = $purchaseRequest->status;
                
                if ($oldStatus === 'receiving') {
                    $allItemsReceived = $this->checkAllItemsReceived($purchaseRequest, $purchaseOrder);
                    
                    $newStatus = $allItemsReceived ? 'fully_received' : 'partially_received';
                    
                    $purchaseRequest->update(['status' => $newStatus]);
                    
                    Log::info('تم تحديث حالة طلب الشراء', [
                        'purchase_request_id' => $purchaseRequest->id,
                        'old_status' => $oldStatus,
                        'new_status' => $newStatus,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('خطأ في تحديث حالة طلب الشراء بعد الاستلام: ' . $e->getMessage(), [
                'purchase_order_id' => $purchaseOrder->id,
            ]);
        }
    }

    /**
     * التحقق من استلام جميع أصناف طلب الشراء
     */
    private function checkAllItemsReceived($purchaseRequest, $purchaseOrder)
    {
        try {
            $purchaseRequest->load('items');
            
            foreach ($purchaseRequest->items as $prItem) {
                $orderItem = $purchaseOrder->items->firstWhere('purchase_request_item_id', $prItem->id);
                
                if (!$orderItem) {
                    continue;
                }
                
                $receivedQty = GoodsReceiptItem::where('purchase_order_item_id', $orderItem->id)
                    ->where('is_cancelled', false)
                    ->sum('quantity_received');
                
                if ($receivedQty < $orderItem->ordered_quantity - 0.001) {
                    return false;
                }
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('خطأ في التحقق من استلام أصناف طلب الشراء: ' . $e->getMessage());
            return false;
        }
    }

    // ============================================
    // **الدوال العامة (العرض، الطباعة، إلخ)**
    // ============================================

    /**
     * عرض قائمة إذونات الاستلام
     */
    public function list(Request $request)
    {
        $user = auth()->user();
        $userWarehouses = $user->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('dashboard')
                ->with('warning', 'لم يتم تعيين أي مخازن لك.');
        }

        $warehouseIds = $userWarehouses->pluck('id')->toArray();

        $query = GoodsReceipt::with([
            'purchaseOrder:id,order_number',
            'supplier:id,name',
            'warehouse:id,name',
            'receivedBy:id,name'
        ])->whereIn('warehouse_id', $warehouseIds);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                  ->orWhere('inventory_protocol_number', 'like', "%{$search}%")
                  ->orWhere('receiving_protocol_number', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%")
                  ->orWhereHas('purchaseOrder', function ($po) use ($search) {
                      $po->where('order_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('supplier', function ($s) use ($search) {
                      $s->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('receipt_date', '<=', $request->date_to);
        }

        if ($request->filled('warehouse_id') && in_array($request->warehouse_id, $warehouseIds)) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', (int) $request->supplier_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $receipts = $query->latest()->get();

        $stats = [
            'total_receipts' => GoodsReceipt::whereIn('warehouse_id', $warehouseIds)->count(),
            'today_receipts' => GoodsReceipt::whereIn('warehouse_id', $warehouseIds)
                ->whereDate('created_at', today())->count(),
            'total_value_lyd' => GoodsReceipt::whereIn('warehouse_id', $warehouseIds)
                ->where('status', 'completed')->sum('total_amount_lyd'),
        ];

        return view('goods_receipts.list', compact('receipts', 'userWarehouses', 'stats'));
    }

    /**
     * عرض إذن استلام
     */
    /**
 * عرض إذن استلام
 */
public function show($id)
{
    $receipt = GoodsReceipt::with([
        'purchaseOrder',
        'supplier',
        'warehouse',
        'receivedBy',
        'deliveredBy',
        'items.product',
        'items.purchaseOrderItem',
        'items.allocations.purchaseRequestAllocation.projectUnit',
        'additionalCosts',
        'discounts',
    ])->findOrFail($id);

    if (!auth()->user()->warehouses->contains($receipt->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية في هذا المخزن');
    }

    // تجميع الأصناف للعرض
    $groupedItems = collect();
    
    foreach ($receipt->items->where('is_cancelled', false) as $item) {
        $productId = $item->product_id;
        $unitPriceLyd = $item->unit_price_lyd;
        $uniqueKey = "{$productId}_{$unitPriceLyd}";
        
        if (!$groupedItems->has($uniqueKey)) {
            $groupedItems->put($uniqueKey, [
                'product' => $item->product,
                'product_id' => $productId,
                'quantity_received' => (float) $item->quantity_received,
                'unit_price_lyd' => $unitPriceLyd,
                'total_price_lyd' => (float) $item->total_price_lyd,
                'unit' => $item->product->unit ?? 'قطعة',
                'notes' => $item->notes,
                'original_items' => [$item],
                'original_items_count' => 1,
                'is_cancelled' => false,
                'quantity_ordered' => (float) $item->quantity_ordered,
                'cancellation_reason' => null,
            ]);
        } else {
            $existing = $groupedItems->get($uniqueKey);
            $existing['quantity_received'] += (float) $item->quantity_received;
            $existing['total_price_lyd'] += (float) $item->total_price_lyd;
            $existing['original_items_count']++;
            $existing['original_items'][] = $item;
            
            if ($item->notes && !str_contains($existing['notes'] ?? '', $item->notes)) {
                $existing['notes'] = ($existing['notes'] ?? '') . 
                                   ($existing['notes'] ? ' | ' : '') . 
                                   $item->notes;
            }
            
            $groupedItems->put($uniqueKey, $existing);
        }
    }
    
    // إضافة الأصناف الملغية
    foreach ($receipt->items->where('is_cancelled', true) as $item) {
        $productId = $item->product_id;
        $uniqueKey = "cancelled_{$productId}";
        
        if (!$groupedItems->has($uniqueKey)) {
            $groupedItems->put($uniqueKey, [
                'product' => $item->product,
                'product_id' => $productId,
                'quantity_received' => 0,
                'unit_price_lyd' => 0,
                'total_price_lyd' => 0,
                'unit' => $item->product->unit ?? 'قطعة',
                'notes' => $item->notes,
                'original_items' => [$item],
                'original_items_count' => 1,
                'is_cancelled' => true,
                'quantity_ordered' => (float) $item->quantity_ordered,
                'cancellation_reason' => $item->cancellation_reason ?? 'لم يذكر سبب',
            ]);
        }
    }
    
    $groupedItems = $groupedItems->values();

    // حساب الإحصائيات
    $itemsTotalLYD = $groupedItems->where('is_cancelled', false)->sum('total_price_lyd');
    $totalAdditionalCosts = $receipt->additionalCosts->sum('amount_lyd') ?? 0;
    $totalDiscounts = $receipt->discounts->sum('amount_lyd') ?? 0;
    $netAmount = $receipt->net_amount_lyd ?? ($itemsTotalLYD + $totalAdditionalCosts - $totalDiscounts);
    
    // ✅ معلومات الخصومات من أمر الشراء
    $order = $receipt->purchaseOrder;
    $orderDiscountType = $order->discount_type ?? 'percentage';
    $orderDiscountValue = $order->discount_value ?? 0;
    $orderDiscountFixed = $order->discount_amount ?? 0;
    
    // تفاصيل المصاريف الإضافية
    $additionalCostsDetails = [];
    foreach ($receipt->additionalCosts as $cost) {
        $additionalCostsDetails[] = [
            'name' => $cost->name ?? 'مصروف إضافي',
            'amount_lyd' => $cost->amount_lyd ?? 0,
            'type' => $cost->type ?? 'other',
        ];
    }
    
    // تفاصيل الخصومات
    $discountsDetails = [];
    foreach ($receipt->discounts as $discount) {
        $discountsDetails[] = [
            'type' => $discount->type ?? 'percentage',
            'value' => $discount->value ?? 0,
            'amount_lyd' => $discount->amount_lyd ?? 0,
            'reason' => $discount->reason ?? 'خصم',
        ];
    }
    
    $stats = [
        'total_items' => $groupedItems->where('is_cancelled', false)->count(),
        'total_original_items' => $receipt->items->where('is_cancelled', false)->count(),
        'total_quantity' => $groupedItems->where('is_cancelled', false)->sum('quantity_received'),
        'total_amount_lyd' => $itemsTotalLYD,
        'cancelled_items' => $receipt->items->where('is_cancelled', true)->count(),
        'additional_costs' => $totalAdditionalCosts,
        'additional_costs_details' => $additionalCostsDetails,
        'total_discounts' => $totalDiscounts,
        'discounts_details' => $discountsDetails,
        'net_amount' => $netAmount,
        'is_first_receipt' => $receipt->is_first_receipt,
        // ✅ المفاتيح المطلوبة لعرض الخصومات
        'order_discount_type' => $orderDiscountType,
        'order_discount_value' => $orderDiscountValue,
        'order_discount_fixed' => $orderDiscountFixed,
    ];

    return view('goods_receipts.show', compact('receipt', 'groupedItems', 'stats'));
}

    /**
     * طباعة إذن استلام
     */
    public function print($id)
    {
        $receipt = GoodsReceipt::with([
            'purchaseOrder',
            'supplier',
            'warehouse',
            'receivedBy',
            'deliveredBy',
            'items.product',
            'items.allocations.purchaseRequestAllocation.projectUnit',
            'discounts',
        ])->findOrFail($id);

        if (!auth()->user()->warehouses->contains($receipt->warehouse_id)) {
            abort(403, 'ليس لديك صلاحية في هذا المخزن');
        }

        $printStats = [
            'total_quantity' => $receipt->items->where('is_cancelled', false)->sum('quantity_received'),
            'total_amount_lyd' => $receipt->total_amount_lyd,
            'additional_costs' => $receipt->additionalCosts->sum('amount_lyd'),
            'total_discounts' => $receipt->discounts->sum('amount_lyd'),
            'net_amount' => $receipt->net_amount_lyd,
        ];

        return view('goods_receipts.print', compact('receipt', 'printStats'));
    }

    /**
     * حذف/إلغاء إذن استلام
     */
    public function destroy($id)
    {
        $lockKey = self::CACHE_LOCK_PREFIX . 'delete_' . $id;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            return back()->with('error', 'يتم معالجة هذا الإذن حالياً، حاول مرة أخرى بعد لحظات.');
        }

        DB::beginTransaction();

        try {
            $receipt = GoodsReceipt::with([
                'items.product',
                'items.allocations',
                'purchaseOrder',
                'warehouse',
                'discounts',
                'additionalCosts'
            ])->lockForUpdate()->findOrFail($id);

            if (!auth()->user()->warehouses->contains($receipt->warehouse_id)) {
                $lock->release();
                return redirect()->back()->with('error', 'ليس لديك صلاحية لحذف هذا الإذن.');
            }

            Log::info('بدء عملية إلغاء إذن الاستلام', [
                'receipt_id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
            ]);

            // تجميع بيانات الأصناف
            $itemsData = [];
            foreach ($receipt->items as $item) {
                if (!$item->is_cancelled && $item->quantity_received > 0) {
                    $itemsData[] = [
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity_received,
                        'unit_price_lyd' => $item->unit_price_lyd,
                        'warehouse_id' => $receipt->warehouse_id,
                    ];
                }
            }

            // التحقق من كفاية الرصيد
            foreach ($itemsData as $itemData) {
                $stock = WarehouseProductStock::where('product_id', $itemData['product_id'])
                    ->where('warehouse_id', $itemData['warehouse_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    throw new \Exception("المنتج ID: {$itemData['product_id']} ليس له رصيد في المخزن");
                }
                if ($stock->stock < $itemData['quantity'] - 0.0001) {
                    throw new \Exception("لا يمكن حذف الاستلام: رصيد غير كافٍ للمنتج ID: {$itemData['product_id']}");
                }
            }

            // حذف التوزيعات
            GoodsReceiptAllocation::whereHas('goodsReceiptItem', function ($q) use ($receipt) {
                $q->where('goods_receipt_id', $receipt->id);
            })->delete();

            // تسجيل حركة عكسية وتحديث المخزون
            foreach ($itemsData as $itemData) {
                $this->updateStockSafely(
                    $itemData['product_id'],
                    $itemData['warehouse_id'],
                    $itemData['quantity'],
                    'subtract',
                    null,
                    $receipt
                );
            }

            // حذف الخصومات والمصاريف
            $receipt->additionalCosts()->delete();
            $receipt->discounts()->delete();

            // حذف بنود الاستلام
            $receipt->items()->delete();

            // عكس المتوسط المرجّح مرة واحدة لكل صنف (تجميع الأسطر المتكررة)
            $removedByProduct = [];
            foreach ($itemsData as $itemData) {
                $productId = $itemData['product_id'];
                if (!isset($removedByProduct[$productId])) {
                    $removedByProduct[$productId] = [
                        'quantity' => 0.0,
                        'value' => 0.0,
                    ];
                }
                $qty = (float) $itemData['quantity'];
                $removedByProduct[$productId]['quantity'] += $qty;
                $removedByProduct[$productId]['value'] += $qty * (float) $itemData['unit_price_lyd'];
            }

            foreach ($removedByProduct as $productId => $removed) {
                $removedQty = $removed['quantity'];
                $removedPrice = $removedQty > 0 ? $removed['value'] / $removedQty : 0;
                $this->recalculateProductPriceAfterDeletion($productId, $removedQty, $removedPrice);
            }

            // حذف الإذن
            $receiptNumber = $receipt->receipt_number;
            $receipt->delete();

            // تحديث الحالات
            if (isset($receipt->purchaseOrder)) {
                $this->updatePurchaseOrderStatusWithLock($receipt->purchaseOrder);
                $this->updatePurchaseRequestStatusAfterDeletion($receipt->purchaseOrder);
            }

            DB::commit();
            $lock->release();

            Log::info('تم إلغاء إذن الاستلام بنجاح', [
                'receipt_number' => $receiptNumber,
                'items_restored' => count($itemsData)
            ]);

            return redirect()->route('goods_receipts.list')
                ->with('success', 'تم إلغاء إذن الاستلام بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('فشل إلغاء إذن الاستلام', [
                'receipt_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->with('error', 'حدث خطأ أثناء إلغاء الاستلام: ' . $e->getMessage());
        }
    }

    /**
     * عكس المتوسط المرجّح بعد إلغاء استلام.
     * المخزون يكون قد نُقص مسبقاً، فيُعاد بناء القيمة قبل الإلغاء ثم تُنزع طبقة الإذن.
     */
    private function recalculateProductPriceAfterDeletion($productId, $removedQuantity, $removedUnitPriceLYD)
    {
        try {
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();

            $remainingStock = (float) WarehouseProductStock::where('product_id', $productId)->sum('stock');
            $currentPrice = (float) ($product->purchase_price ?: 0);
            $removedQuantity = (float) $removedQuantity;
            $removedUnitPriceLYD = (float) $removedUnitPriceLYD;

            if ($remainingStock <= 0.0001) {
                Log::info('إبقاء سعر المنتج بعد إلغاء استلام برصيد صفري', [
                    'product_id' => $productId,
                    'purchase_price' => $currentPrice,
                ]);
                return $currentPrice;
            }

            $stockBeforeRemoval = $remainingStock + $removedQuantity;
            $valueBeforeRemoval = $stockBeforeRemoval * $currentPrice;
            $remainingValue = $valueBeforeRemoval - ($removedQuantity * $removedUnitPriceLYD);

            if ($remainingValue < 0 && abs($remainingValue) < 0.01) {
                $remainingValue = 0;
            }

            $newPrice = $remainingStock > 0 ? $remainingValue / $remainingStock : $currentPrice;
            if ($newPrice < 0) {
                $newPrice = 0;
            }

            $product->purchase_price = $newPrice;
            $product->price = $newPrice;
            $product->save();

            Log::info('تم عكس متوسط سعر المنتج بعد إلغاء الاستلام', [
                'product_id' => $productId,
                'old_price' => $currentPrice,
                'new_price' => $newPrice,
                'remaining_stock' => $remainingStock,
                'removed_quantity' => $removedQuantity,
                'removed_unit_price_lyd' => $removedUnitPriceLYD,
            ]);

            return $newPrice;

        } catch (\Exception $e) {
            Log::error('فشل إعادة حساب سعر المنتج بعد الحذف', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * تحديث حالة طلب الشراء بعد الحذف
     */
    private function updatePurchaseRequestStatusAfterDeletion($purchaseOrder)
    {
        try {
            $purchaseOrder->load('purchaseRequests');
            
            foreach ($purchaseOrder->purchaseRequests as $purchaseRequest) {
                $oldStatus = $purchaseRequest->status;
                
                $totalRequired = 0;
                $totalReceived = 0;
                
                foreach ($purchaseRequest->items as $prItem) {
                    $orderItem = $purchaseOrder->items->firstWhere('purchase_request_item_id', $prItem->id);
                    if ($orderItem) {
                        $totalRequired += $orderItem->ordered_quantity;
                        
                        $receivedQty = GoodsReceiptItem::where('purchase_order_item_id', $orderItem->id)
                            ->where('is_cancelled', false)
                            ->sum('quantity_received');
                        
                        $totalReceived += $receivedQty;
                    }
                }
                
                $newStatus = 'receiving';
                
                if ($totalReceived >= $totalRequired - 0.001) {
                    $newStatus = 'fully_received';
                } elseif ($totalReceived > 0) {
                    $newStatus = 'partially_received';
                }
                
                if ($oldStatus !== $newStatus) {
                    $purchaseRequest->update(['status' => $newStatus]);
                }
            }
        } catch (\Exception $e) {
            Log::error('خطأ في تحديث حالة طلب الشراء بعد الحذف', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * تحديث حالة إذن الاستلام
     */
    public function updateStatus(Request $request, $id)
    {
        $lockKey = self::CACHE_LOCK_PREFIX . 'status_' . $id;
        $lock = Cache::lock($lockKey, self::LOCK_TIMEOUT_SECONDS);
        $lockAcquired = $lock->get();

        if (!$lockAcquired) {
            return back()->with('error', 'يتم معالجة هذا الإذن حالياً، حاول مرة أخرى بعد لحظات.');
        }

        try {
            $request->validate([
                'status' => 'required|in:completed,cancelled',
                'notes' => 'nullable|string',
            ]);

            DB::beginTransaction();

            $receipt = GoodsReceipt::where('id', $id)
                ->lockForUpdate()
                ->with(['items.product'])
                ->firstOrFail();

            if (!auth()->user()->warehouses->contains($receipt->warehouse_id)) {
                $lock->release();
                return redirect()->back()
                    ->with('error', 'ليس لديك صلاحية لتحديث حالة هذا الإذن.');
            }

            $oldStatus = $receipt->status;

            $receipt->update([
                'status' => $request->status,
                'notes' => ($receipt->notes ? $receipt->notes . "\n" : '') .
                          "تحديث الحالة: " . $request->notes,
            ]);

            if ($request->status === 'cancelled' && $oldStatus === 'completed') {
                foreach ($receipt->items as $item) {
                    if (!$item->is_cancelled && $item->quantity_received > 0) {
                        $this->updateStockSafely(
                            $item->product_id,
                            $receipt->warehouse_id,
                            $item->quantity_received,
                            'subtract',
                            null,
                            $receipt
                        );
                    }
                }
            }
            elseif ($request->status === 'completed' && $oldStatus === 'cancelled') {
                foreach ($receipt->items as $item) {
                    if (!$item->is_cancelled && $item->quantity_received > 0) {
                        $this->updateStockSafely(
                            $item->product_id,
                            $receipt->warehouse_id,
                            $item->quantity_received,
                            'add',
                            $item,
                            $receipt
                        );
                    }
                }
                $this->updateProductPricesWithLock($receipt);
                $this->updatePurchaseRequestStatusAfterReceipt($receipt->purchaseOrder);
            }

            DB::commit();
            $lock->release();

            return redirect()->route('goods_receipts.show', $id)
                ->with('success', 'تم تحديث حالة إذن الاستلام بنجاح!');

        } catch (\Exception $e) {
            DB::rollBack();
            $lock->release();
            
            Log::error('Error updating goods receipt status', [
                'message' => $e->getMessage(),
                'receipt_id' => $id
            ]);
            return redirect()->back()
                ->with('error', 'حدث خطأ أثناء تحديث الحالة: ' . $e->getMessage());
        }
    }

    /**
     * تقرير الاستلامات
     */
    public function report(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;
        $warehouseIds = $userWarehouses->pluck('id');

        $query = GoodsReceipt::with(['purchaseOrder', 'supplier', 'warehouse'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->where('status', 'completed');

        if ($request->filled('date_from')) {
            $query->whereDate('receipt_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('receipt_date', '<=', $request->date_to);
        }

        if ($request->filled('warehouse_id') && in_array($request->warehouse_id, $warehouseIds->toArray())) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $receipts = $query->latest()->get();

        $reportStats = [
            'total_receipts' => $receipts->count(),
            'total_items' => $receipts->sum(function($receipt) {
                return $receipt->items()->where('is_cancelled', false)->sum('quantity_received');
            }),
            'total_amount_lyd' => $receipts->sum('total_amount_lyd'),
            'total_additional_costs' => $receipts->sum(function($receipt) {
                return $receipt->additionalCosts->sum('amount_lyd');
            }),
            'total_discounts' => $receipts->sum(function($receipt) {
                return $receipt->discounts->sum('amount_lyd');
            }),
            'net_amount' => $receipts->sum('net_amount_lyd'),
            'unique_products' => DB::table('goods_receipt_items')
                ->whereIn('goods_receipt_id', $receipts->pluck('id'))
                ->where('is_cancelled', false)
                ->distinct('product_id')
                ->count('product_id'),
        ];

        return view('goods_receipts.report', compact(
            'receipts',
            'userWarehouses',
            'reportStats'
        ));
    }

    /**
     * توليد رقم إذن الاستلام (النسخة القديمة - تُستخدم للتوافق)
     */
    private function generateReceiptNumber($warehouseId)
    {
        return $this->generateReceiptNumberWithLock($warehouseId);
    }

    /**
     * إنشاء حركة مخزون (النسخة القديمة - للتوافق)
     */
    private function createStockMovement($receiptItem, $warehouseId)
    {
        return $this->updateStockSafely(
            $receiptItem->product_id,
            $warehouseId,
            $receiptItem->quantity_received,
            'add',
            $receiptItem,
            $receiptItem->goodsReceipt
        );
    }

    /**
     * تحديث حالة أمر التوريد (النسخة القديمة - للتوافق)
     */
    private function updatePurchaseOrderStatus(PurchaseOrder $order)
    {
        return $this->updatePurchaseOrderStatusWithLock($order);
    }

    /**
     * تحديث أسعار المنتجات (النسخة القديمة - للتوافق)
     */
    private function updateProductPrices(GoodsReceipt $receipt)
    {
        return $this->updateProductPricesWithLock($receipt);
    }

    /**
     * عكس تحديث سعر المنتج (للتوافق مع الكود القديم)
     */
    private function reverseProductPriceUpdateCorrected($productId, $removedQuantity, $removedUnitPriceLYD, $excludeReceiptId)
    {
        return $this->recalculateProductPriceAfterDeletion($productId, $removedQuantity, $removedUnitPriceLYD);
    }

    /**
     * تحديث حالة طلب الشراء بعد الحذف (النسخة المصححة)
     */
    private function updatePurchaseRequestStatusAfterDeletionCorrected($purchaseOrder)
    {
        return $this->updatePurchaseRequestStatusAfterDeletion($purchaseOrder);
    }

    /**
     * دوال مساعدة إضافية للتوافق
     */
    private function applyAutoAllocation($receiptItem, $orderItem, $quantityReceived)
    {
        // هذه الدالة تُستخدم في حالات التوزيع التلقائي
        $prItem = $orderItem->purchaseRequestItem;
        if (!$prItem) return;

        $totalAllocated = 0;
        
        foreach ($prItem->allocations as $alloc) {
            $remaining = $this->getRemainingForAllocation($alloc->id, $orderItem);
            if ($remaining > 0) {
                GoodsReceiptAllocation::create([
                    'goods_receipt_item_id' => $receiptItem->id,
                    'purchase_request_item_allocation_id' => $alloc->id,
                    'quantity' => $remaining,
                    'notes' => 'توزيع تلقائي – إكمال العجز',
                ]);
                $totalAllocated += $remaining;
            }
        }

        if (abs($totalAllocated - $quantityReceived) > 0.0001) {
            throw new \Exception("الكمية الموزعة تلقائياً ({$totalAllocated}) لا تساوي الكمية المستلمة ({$quantityReceived})");
        }
    }

    private function debugAndFixReceiptData($orderItem, $orderId)
    {
        Log::info('DEBUG ALLOCATION DATA FOR ITEM:', [
            'item_id' => $orderItem->id,
            'product_name' => $orderItem->product->name,
            'purchase_order_id' => $orderItem->purchase_order_id
        ]);
        
        $previousReceipts = DB::table('goods_receipt_items as gri')
            ->join('goods_receipts as gr', 'gri.goods_receipt_id', '=', 'gr.id')
            ->where('gri.purchase_order_item_id', $orderItem->id)
            ->where('gri.is_cancelled', false)
            ->where('gr.status', 'completed')
            ->select('gr.id', 'gr.receipt_number', 'gri.quantity_received')
            ->get();
        
        Log::info('Previous receipts for item:', [
            'receipts' => $previousReceipts->toArray(),
            'total_received' => $previousReceipts->sum('quantity_received')
        ]);
    }
    
    /**
 * تقرير الاستلامات حسب المخزن
 */
public function reportByWarehouse(Request $request)
{
    $user = auth()->user();
    $userWarehouses = $user->warehouses;

    if ($userWarehouses->isEmpty()) {
        return redirect()->route('dashboard')
            ->with('warning', 'لم يتم تعيين أي مخازن لك.');
    }

    $warehouseIds = $userWarehouses->pluck('id')->toArray();

    // ===== تعيين التواريخ الافتراضية =====
    $dateFrom = $request->filled('date_from') ? $request->date_from : now()->subMonth()->startOfMonth()->format('Y-m-d');
    $dateTo = $request->filled('date_to') ? $request->date_to : now()->format('Y-m-d');

    $query = GoodsReceipt::with([
        'purchaseOrder',
        'supplier',
        'warehouse',
        'items' => function($q) {
            $q->where('is_cancelled', false);
        },
        'receivedBy'
    ])->whereIn('warehouse_id', $warehouseIds)
      ->where('status', 'completed');

    // فلتر المخزن
    if ($request->filled('warehouse_id')) {
        $query->where('warehouse_id', $request->warehouse_id);
    }

    // فلتر التاريخ من
    $query->whereDate('receipt_date', '>=', $dateFrom);

    // فلتر التاريخ إلى
    $query->whereDate('receipt_date', '<=', $dateTo);

    $receipts = $query->latest('receipt_date')->get();

    // حساب الإحصائيات
    $stats = [
        'total_receipts' => $receipts->count(),
        'total_items' => $receipts->sum(function($receipt) {
            return $receipt->items->sum('quantity_received');
        }),
        'total_amount' => $receipts->sum('total_amount_lyd'),
        'total_discounts' => $receipts->sum(function($receipt) {
            return $receipt->discounts->sum('amount_lyd');
        }),
        'net_amount' => $receipts->sum('net_amount_lyd'),
    ];

    // حفظ الفلاتر في الجلسة للطباعة
    session([
        'report_filters' => [
            'warehouse_id' => $request->warehouse_id,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'type' => 'warehouse'
        ]
    ]);

    return view('goods_receipts.report_by_project', compact(
        'receipts',
        'stats',
        'userWarehouses',
        'dateFrom',
        'dateTo'
    ));
}

/**
 * تقرير الاستلامات حسب الصنف
 */
public function reportByProduct(Request $request)
{
    $user = auth()->user();
    $userWarehouses = $user->warehouses;

    if ($userWarehouses->isEmpty()) {
        return redirect()->route('dashboard')
            ->with('warning', 'لم يتم تعيين أي مخازن لك.');
    }

    $warehouseIds = $userWarehouses->pluck('id')->toArray();

    // ===== تعيين التواريخ الافتراضية =====
    $dateFrom = $request->filled('date_from') ? $request->date_from : now()->subMonth()->startOfMonth()->format('Y-m-d');
    $dateTo = $request->filled('date_to') ? $request->date_to : now()->format('Y-m-d');

    // جلب المنتجات
    $products = \App\Models\Product::where('is_active', true)
        ->orderBy('name')
        ->get(['id', 'name', 'barcodes', 'unit']);

    $query = GoodsReceiptItem::with([
        'product',
        'goodsReceipt.purchaseOrder',
        'goodsReceipt.supplier',
        'goodsReceipt.warehouse',
        'goodsReceipt.receivedBy'
    ])->whereHas('goodsReceipt', function($q) use ($warehouseIds, $dateFrom, $dateTo) {
        $q->whereIn('warehouse_id', $warehouseIds)
          ->where('status', 'completed')
          ->whereDate('receipt_date', '>=', $dateFrom)
          ->whereDate('receipt_date', '<=', $dateTo);
    })->where('is_cancelled', false);

    // ===== فلتر المنتج =====
    if ($request->filled('product_id')) {
        $query->where('product_id', $request->product_id);
    }

    // ===== فلتر المخزن (الإضافة الجديدة) =====
    if ($request->filled('warehouse_id')) {
        $query->whereHas('goodsReceipt', function($q) use ($request) {
            $q->where('warehouse_id', $request->warehouse_id);
        });
    }

    $items = $query->get();

    // تجميع البيانات حسب المنتج
    $groupedItems = [];
    foreach ($items as $item) {
        $productId = $item->product_id;
        if (!isset($groupedItems[$productId])) {
            $groupedItems[$productId] = [
                'product' => $item->product,
                'total_quantity' => 0,
                'total_amount' => 0,
                'receipts_count' => 0,
            ];
        }
        $groupedItems[$productId]['total_quantity'] += $item->quantity_received;
        $groupedItems[$productId]['total_amount'] += $item->total_price_lyd;
        $groupedItems[$productId]['receipts_count']++;
    }

    $stats = [
        'total_products' => count($groupedItems),
        'total_quantity' => array_sum(array_column($groupedItems, 'total_quantity')),
        'total_amount' => array_sum(array_column($groupedItems, 'total_amount')),
        'total_receipts' => $items->pluck('goods_receipt_id')->unique()->count(),
    ];

    // حفظ الفلاتر في الجلسة للطباعة
    session([
        'report_filters' => [
            'product_id' => $request->product_id,
            'warehouse_id' => $request->warehouse_id,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'type' => 'product'
        ]
    ]);

    return view('goods_receipts.report_by_product', compact(
        'groupedItems',
        'stats',
        'products',
        'userWarehouses',
        'dateFrom',
        'dateTo'
    ));
}

/**
 * تقرير ميكس: الأصناف حسب أوامر التوريد والإذونات
 */
public function reportByOrderAndReceipt(Request $request)
{
    $user = auth()->user();
    $userWarehouses = $user->warehouses;

    if ($userWarehouses->isEmpty()) {
        return redirect()->route('dashboard')
            ->with('warning', 'لم يتم تعيين أي مخازن لك.');
    }

    $warehouseIds = $userWarehouses->pluck('id')->toArray();

    // ===== التواريخ الافتراضية =====
    
    $dateFrom = $request->filled('date_from') ? $request->date_from : now()->startOfMonth()->format('Y-m-d');
    $dateTo = $request->filled('date_to') ? $request->date_to : now()->format('Y-m-d');

    $userProjects = $userWarehouses->sortBy('name')->values();

    // ===== بناء الاستعلام =====
    $ordersQuery = PurchaseOrder::with([
        'items.product',
        'items.purchaseRequestItem.purchaseRequest',
        'purchaseRequests',
        'supplier',
        'warehouse',
        'goodsReceipts.items' => function($q) {
            $q->where('is_cancelled', false);
        }
    ])
    ->whereIn('warehouse_id', $warehouseIds)
    ->whereIn('status', ['approved', 'partially_received', 'fully_received'])
    ->whereDate('order_date', '>=', $dateFrom)
    ->whereDate('order_date', '<=', $dateTo);

    // فلتر المشروع (المخزن)
    if ($request->filled('warehouse_id')) {
        $ordersQuery->where('warehouse_id', $request->warehouse_id);
    }

    // فلتر المورد
    if ($request->filled('supplier_id')) {
        $ordersQuery->where('supplier_id', $request->supplier_id);
    }

    // فلتر البحث
    if ($request->filled('search')) {
        $search = trim($request->search);
        $ordersQuery->where(function($q) use ($search) {
            $q->where('order_number', 'like', "%{$search}%")
              ->orWhereHas('supplier', function($s) use ($search) {
                  $s->where('name', 'like', "%{$search}%");
              })
              ->orWhereHas('items.product', function($p) use ($search) {
                  $p->where('name', 'like', "%{$search}%")
                    ->orWhere('barcodes', 'like', "%{$search}%");
              });
        });
    }

    // ===== ترتيب أوامر التوريد حسب التاريخ ثم رقم الأمر =====
    $orders = $ordersQuery->orderBy('order_date', 'asc')
        ->orderBy('order_number', 'asc')
        ->get();

    // ===== تجميع البيانات لكل صنف =====
    $groupedData = [];
    
    foreach ($orders as $order) {
        $purchaseRequestNumbers = $order->purchaseRequests->pluck('request_number')->toArray();
        $purchaseRequestNumbersDisplay = !empty($purchaseRequestNumbers) 
            ? implode(', ', $purchaseRequestNumbers) 
            : '—';
        
        foreach ($order->items as $item) {
            $productId = $item->product_id;
            $product = $item->product;
            
            if (!$product) continue;
            
            // حساب الكمية المستلمة الحقيقية
            $receivedQty = 0;
            foreach ($order->goodsReceipts as $receipt) {
                if ($receipt->status === 'completed') {
                    $receivedQty += $receipt->items
                        ->where('purchase_order_item_id', $item->id)
                        ->where('is_cancelled', false)
                        ->sum('quantity_received');
                }
            }
            
            $orderedQty = (float) $item->ordered_quantity;
            $remaining = max(0, $orderedQty - $receivedQty);
            
            $uniqueKey = "{$productId}_{$order->id}_{$item->unit_price}";
            
            if (!isset($groupedData[$uniqueKey])) {
                $groupedData[$uniqueKey] = [
                    'product' => $product,
                    'product_id' => $productId,
                    'order' => $order,
                    'order_number' => $order->order_number,
                    'order_date' => $order->order_date,
                    'purchase_request_numbers' => $purchaseRequestNumbersDisplay,
                    'supplier' => $order->supplier,
                    'warehouse' => $order->warehouse,
                    'unit' => $product->unit ?? 'قطعة',
                    'unit_price_lyd' => (float) ($item->unit_price_lyd ?? $item->unit_price ?? 0),
                    'ordered_quantity' => 0,
                    'received_quantity' => 0,
                    'remaining_quantity' => 0,
                    'receipts_count' => 0,
                    'receipt_numbers' => [],
                    'total_value' => 0,
                    'sort_order_date' => $order->order_date ? $order->order_date->format('Y-m-d') : '9999-12-31',
                    'sort_order_number' => $order->order_number,
                ];
            }
            
            $groupedData[$uniqueKey]['ordered_quantity'] += $orderedQty;
            $groupedData[$uniqueKey]['received_quantity'] += $receivedQty;
            $groupedData[$uniqueKey]['remaining_quantity'] += $remaining;
            $groupedData[$uniqueKey]['total_value'] += $receivedQty * $groupedData[$uniqueKey]['unit_price_lyd'];
            
            foreach ($order->goodsReceipts as $receipt) {
                if ($receipt->status === 'completed' &&
                    $receipt->items->where('purchase_order_item_id', $item->id)->where('is_cancelled', false)->count() > 0) {
                    if (!in_array($receipt->receipt_number, $groupedData[$uniqueKey]['receipt_numbers'])) {
                        $groupedData[$uniqueKey]['receipt_numbers'][] = $receipt->receipt_number;
                        $groupedData[$uniqueKey]['receipts_count']++;
                    }
                }
            }
        }
    }
    
    // ===== الترتيب النهائي =====
    $groupedItems = collect(array_values($groupedData))
        ->sortBy([
            ['sort_order_date', 'asc'],
            ['sort_order_number', 'asc'],
            ['product', function($a, $b) {
                return strcmp($a->name ?? '', $b->name ?? '');
            }]
        ])
        ->values();

    // ===== فلتر حالة الاستلام =====
    if ($request->filled('receipt_status')) {
        $receiptStatus = $request->receipt_status;
        
        $groupedItems = $groupedItems->filter(function($item) use ($receiptStatus) {
            $ordered = $item['ordered_quantity'];
            $received = $item['received_quantity'];
            
            switch ($receiptStatus) {
                case 'none':
                    return $received <= 0.001;
                case 'partial':
                    return $received > 0.001 && $received < ($ordered - 0.001);
                case 'full':
                    return $received >= ($ordered - 0.001);
                default:
                    return true;
            }
        })->values();
    }

    // ===== ✅ الإحصائيات الجديدة =====
    
    // 1. حساب عدد أوامر التوريد الفريدة
    $uniqueOrderIds = $groupedItems->pluck('order.id')->unique()->values();
    $totalOrders = $uniqueOrderIds->count();
    
    // 2 & 3 & 4. تصنيف الأوامر: كامل / جزئي / بدون
    $receivedOrders = 0;       // مستلمة بالكامل
    $partialOrders = 0;        // مستلمة جزئياً
    $notReceivedOrders = 0;    // بدون استلام
    
    foreach ($uniqueOrderIds as $orderId) {
        $orderItems = $groupedItems->filter(function($item) use ($orderId) {
            return $item['order']->id == $orderId;
        });
        
        if ($orderItems->count() === 0) {
            continue;
        }
        
        // التحقق من حالة كل صنف
        $allFullyReceived = true;
        $anyReceived = false;
        
        foreach ($orderItems as $item) {
            $ordered = $item['ordered_quantity'];
            $received = $item['received_quantity'];
            
            if ($received > 0.001) {
                $anyReceived = true;
            }
            
            if ($received < ($ordered - 0.001)) {
                $allFullyReceived = false;
            }
        }
        
        if ($allFullyReceived) {
            $receivedOrders++;
        } elseif ($anyReceived) {
            $partialOrders++;
        } else {
            $notReceivedOrders++;
        }
    }
    
    $stats = [
        'total_orders' => $totalOrders,
        'received_orders' => $receivedOrders,
        'partial_orders' => $partialOrders,
        'not_received_orders' => $notReceivedOrders,
        'total_products' => $groupedItems->count(),
        'total_value' => $groupedItems->sum('total_value'),
        
        'total_ordered_quantity' => $groupedItems->sum('ordered_quantity'),
        'total_received_quantity' => $groupedItems->sum('received_quantity'),
        'total_remaining_quantity' => $groupedItems->sum('remaining_quantity'),
        'total_receipts' => $orders->sum(function($order) {
            return $order->goodsReceipts->where('status', 'completed')->count();
        }),
    ];

    $suppliers = \App\Models\Supplier::whereHas('purchaseOrders', function($q) use ($warehouseIds) {
        $q->whereIn('warehouse_id', $warehouseIds);
    })->orderBy('name')->get(['id', 'name']);

    session([
        'report_filters' => [
            'warehouse_id' => $request->warehouse_id,
            'supplier_id' => $request->supplier_id,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'receipt_status' => $request->receipt_status,
            'search' => $request->search,
            'type' => 'order_receipt_mix'
        ]
    ]);

    return view('goods_receipts.report_order_receipt_mix', compact(
        'groupedItems',
        'stats',
        'userWarehouses',
        'userProjects',
        'suppliers',
        'dateFrom',
        'dateTo'
    ));
}

/**
 * تصدير إذن الاستلام إلى Excel
 */
public function exportExcel($id)
{
    $receipt = GoodsReceipt::with([
        'warehouse',
        'supplier',
        'purchaseOrder',
        'deliveredBy',
        'items.product.category',
        'items.allocations',
    ])->findOrFail($id);

    // التحقق من الصلاحية
    if (!auth()->user()->warehouses->pluck('id')->contains($receipt->warehouse_id)) {
        abort(403, 'ليس لديك صلاحية الوصول لهذا الإذن.');
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // دعم العربية
    $sheet->setRightToLeft(true);

    // ===== الرأس =====
    $sheet->setCellValue('A1', 'إذن إستلام خامات');
    $sheet->mergeCells('A1:H1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A1')->getFont()->getColor()->setRGB('1a4971');

    // ===== معلومات الإذن =====
    $infoData = [
        ['رقم الإذن:', $receipt->receipt_number],
        ['التاريخ:', $receipt->receipt_date->format('Y-m-d')],
        ['المخزن:', $receipt->warehouse->name ?? 'غير محدد'],
        ['المورد:', $receipt->supplier->name ?? 'غير محدد'],
        ['أمر التوريد:', $receipt->purchaseOrder->order_number ?? 'غير محدد'],
        ['المشروع:', $receipt->project_name ?? '—'],
        ['رقم فاتورة المورد:', $receipt->receiving_protocol_number ?? '—'],
        ['رقم محضر الفحص:', $receipt->inventory_protocol_number ?? '—'],
        ['المستلم بواسطة:', $receipt->deliveredBy->name ?? '—'],
    ];

    $row = 2;
    foreach ($infoData as $info) {
        $sheet->setCellValue('A' . $row, $info[0]);
        $sheet->setCellValue('B' . $row, $info[1]);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
    }

    // ===== عناوين الجدول =====
    $row += 2;
    $headers = ['#', 'الكود', 'اسم الصنف', 'الوحدة', 'الكمية المطلوبة', 'الكمية المستلمة', 'التوزيع على الوحدات', 'ملاحظات'];

    $headerRow = $row;
    foreach ($headers as $key => $header) {
        $column = chr(65 + $key);
        $sheet->setCellValue($column . $headerRow, $header);
    }

    // تنسيق رأس الجدول
    $headerStyle = $sheet->getStyle("A{$headerRow}:H{$headerRow}");
    $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $headerStyle->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setRGB('d4af37'); // اللون الذهبي (نفس لون صفحة الاستلام)
    $headerStyle->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    // ===== بيانات الجدول =====
    $row = $headerRow + 1;
    $index = 1;
    $totalReceived = 0;

    foreach ($receipt->items as $item) {
        // تخطي الأصناف الملغية أو غير المستلمة
        if ($item->is_cancelled || $item->quantity_received <= 0) {
            continue;
        }

        $totalReceived += $item->quantity_received;

        // بناء نص التوزيع
        $allocText = '';
        if ($item->allocations && $item->allocations->count() > 0) {
            $allocParts = [];
            foreach ($item->allocations as $alloc) {
                $unitName = 'وحدة';
                if ($alloc->allocation && $alloc->allocation->projectUnit) {
                    $unitName = $alloc->allocation->projectUnit->unit_name ?? $unitName;
                } elseif ($alloc->purchaseRequestAllocation && $alloc->purchaseRequestAllocation->projectUnit) {
                    $unitName = $alloc->purchaseRequestAllocation->projectUnit->unit_name ?? $unitName;
                }
                $allocParts[] = $unitName . ': ' . number_format($alloc->quantity, 3);
            }
            $allocText = implode("\n", $allocParts);
        } else {
            $allocText = 'بدون توزيع';
        }

        // الباركود
        $barcode = is_array($item->product->barcodes ?? null)
            ? ($item->product->barcodes[0] ?? '—')
            : ($item->product->barcodes ?? '—');

        $sheet->setCellValue('A' . $row, $index++);
        $sheet->setCellValue('B' . $row, $barcode);
        $sheet->setCellValue('C' . $row, $item->product->name ?? '—');
        $sheet->setCellValue('D' . $row, $item->product->unit ?? '—');
        $sheet->setCellValue('E' . $row, number_format($item->quantity_ordered, 3));
        $sheet->setCellValue('F' . $row, number_format($item->quantity_received, 3));
        $sheet->setCellValue('G' . $row, $allocText);
        $sheet->setCellValue('H' . $row, $item->notes ?? '—');

        // محاذاة
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        
        // تفعيل wrap text للعمود G (التوزيعات)
        $sheet->getStyle('G' . $row)->getAlignment()->setWrapText(true);

        // تلوين الكمية المستلمة
        $sheet->getStyle('F' . $row)->getFont()->setBold(true)->getColor()->setRGB('E74C3C');

        // تلوين الصفوف بالتناوب
        if ($row % 2 == 0) {
            $sheet->getStyle("A{$row}:H{$row}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('f8f9fa');
        }

        $row++;
    }

    // ===== صف الإجمالي =====
    $sheet->setCellValue('E' . $row, 'إجمالي الكمية المستلمة:');
    $sheet->mergeCells('A' . $row . ':D' . $row);
    $sheet->setCellValue('F' . $row, number_format($totalReceived, 3));
    $sheet->getStyle("A{$row}:H{$row}")->getFont()->setBold(true);
    $sheet->getStyle("A{$row}:H{$row}")->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setRGB('e8f5e8');
    $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

    $tableEndRow = $row;

    // ===== الملاحظات =====
    if ($receipt->notes) {
        $row += 2;
        $sheet->setCellValue('A' . $row, 'ملاحظات:');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, $receipt->notes);
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
    }

    // ===== التوقيعات =====
    $row += 3;
    $sheet->setCellValue('A' . $row, 'التوقيعات');
    $sheet->mergeCells('A' . $row . ':H' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $row += 2;
    $sheet->setCellValue('A' . $row, 'أمين المخزن');
    $sheet->setCellValue('E' . $row, 'رئيس قسم المخازن');
    $sheet->getStyle("A{$row}")->getFont()->setBold(true);
    $sheet->getStyle("E{$row}")->getFont()->setBold(true);

    $row += 2;
    $sheet->setCellValue('A' . $row, '________________');
    $sheet->setCellValue('E' . $row, '________________');

    $row++;
    $sheet->setCellValue('A' . $row, 'الاسم: ________________');
    $sheet->setCellValue('E' . $row, 'الاسم: ________________');

    $row++;
    $sheet->setCellValue('A' . $row, 'التوقيع: ________________');
    $sheet->setCellValue('E' . $row, 'التوقيع: ________________');

    // ===== تنسيق الأعمدة =====
    foreach (range('A', 'H') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // ===== إضافة حدود للجدول =====
    $sheet->getStyle("A{$headerRow}:H{$tableEndRow}")
        ->getBorders()->getAllBorders()
        ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

    // ===== إخراج الملف =====
    $filename = 'إذن_استلام_' . $receipt->receipt_number . '_' . date('Y-m-d') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
}
}