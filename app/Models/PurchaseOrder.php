<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Collection;

class PurchaseOrder extends Model
{
    protected $guarded = [];

    /**
     * الحالات الممكنة
     */
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    const STATUS_FULLY_RECEIVED = 'fully_received';
    const STATUS_CANCELLED = 'cancelled';

    protected $casts = [
        'order_date' => 'date',
        'expected_delivery_date' => 'date',
        'approved_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'total_amount_lyd' => 'decimal:3',
        
        // الأعمدة الجديدة
        'additional_costs' => 'array',      // JSON تتحول لمصفوفة PHP تلقائيًا
        'discount_value' => 'decimal:2',    // قيمة الخصم بصيغة decimal
    ];

    /**
     * ==================== العلاقات ====================
     */

    /**
     * العلاقة مع طلبات الشراء المتعددة
     */
    public function purchaseRequests(): BelongsToMany
    {
        return $this->belongsToMany(
            PurchaseRequest::class,
            'purchase_order_purchase_requests',
            'purchase_order_id',
            'purchase_request_id'
        )->withTimestamps();
    }

    /**
     * العلاقة مع طلب شراء واحد (للتوافق مع النظام القديم)
     */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /**
     * العلاقة مع المورد
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * العلاقة مع المخزن
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * العلاقة مع أصناف أمر التوريد
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * العلاقة مع المستخدم الذي أنشأ الأمر
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * العلاقة مع المستخدم الذي اعتمد الأمر
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * العلاقة مع عرض السعر
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * العلاقة مع إذونات الإضافة (Goods Receipts)
     */
    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    /**
     * ==================== السكوبات ====================
     */

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePartiallyReceived($query)
    {
        return $query->where('status', self::STATUS_PARTIALLY_RECEIVED);
    }

    public function scopeFullyReceived($query)
    {
        return $query->where('status', self::STATUS_FULLY_RECEIVED);
    }

    /**
     * سكوب لجلب الأوامر التي يمكن إنشاء أمر توريد منها
     */
    public function scopeAvailableForOrder($query, $warehouseIds = [])
    {
        return $query->whereHas('quotation', function($q) use ($warehouseIds) {
            $q->where(function($query) {
                $query->where('status', 'complete')
                      ->orWhere('status', 'partial');
            })
            ->whereHas('items', function($itemQuery) {
                $itemQuery->where('status', 'available')
                         ->orWhere(function($subQuery) {
                             $subQuery->where('status', 'reserved')
                                     ->whereRaw('quantity > COALESCE((
                                         SELECT SUM(ordered_quantity) 
                                         FROM purchase_order_items 
                                         WHERE quotation_item_id = quotation_items.id
                                     ), 0)');
                         });
            });

            if (!empty($warehouseIds)) {
                $q->whereIn('warehouse_id', $warehouseIds);
            }
        });
    }

    /**
     * سكوب للأوامر المتعددة الطلبات
     */
    public function scopeMultiRequest($query)
    {
        return $query->has('purchaseRequests', '>', 1);
    }

    /**
     * سكوب للأوامر الفردية الطلبات
     */
    public function scopeSingleRequest($query)
    {
        return $query->has('purchaseRequests', 1);
    }

    /**
     * البحث في أوامر التوريد
     */
    public function scopeSearch($query, $searchTerm)
    {
        if (!$searchTerm) return $query;

        return $query->where(function($q) use ($searchTerm) {
            $q->where('order_number', 'like', "%{$searchTerm}%")
              ->orWhereHas('supplier', function($supplierQuery) use ($searchTerm) {
                  $supplierQuery->where('name', 'like', "%{$searchTerm}%")
                               ->orWhere('mobile', 'like', "%{$searchTerm}%");
              })
              ->orWhereHas('items.product', function($productQuery) use ($searchTerm) {
                  $productQuery->where('name', 'like', "%{$searchTerm}%")
                              ->orWhere('barcodes', 'like', "%{$searchTerm}%")
                              ->orWhere('description', 'like', "%{$searchTerm}%")
                              ->orWhereRaw('JSON_CONTAINS(barcodes, ?)', ['"' . $searchTerm . '"']);
              });
        });
    }

    /**
     * سكوب للأوامر المنتظرة الاستلام
     */
    public function scopePendingReceipt($query)
    {
        return $query->whereIn('status', ['approved', 'partially_received'])
                     ->whereHas('items', function($itemQuery) {
                         $itemQuery->whereRaw('ordered_quantity > COALESCE((
                             SELECT SUM(goods_receipt_items.quantity_received) 
                             FROM goods_receipt_items 
                             INNER JOIN goods_receipts ON goods_receipt_items.goods_receipt_id = goods_receipts.id
                             WHERE goods_receipt_items.purchase_order_item_id = purchase_order_items.id
                             AND goods_receipts.status = "completed"
                         ), 0)');
                     });
    }

    /**
     * ==================== الدوال المساعدة ====================
     */

    /**
     * التحقق من إمكانية التعديل
     */
    public function canBeModified(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }

    /**
     * التحقق إذا كان الأمر متعدد الطلبات
     */
    public function getIsMultiRequestAttribute(): bool
    {
        return $this->purchaseRequests()->count() > 1;
    }

    /**
     * التحقق إذا كان الأمر فردي
     */
    public function getIsSingleRequestAttribute(): bool
    {
        return $this->purchaseRequests()->count() === 1;
    }

    /**
     * الحصول على عدد طلبات الشراء
     */
    public function getPurchaseRequestsCountAttribute(): int
    {
        return $this->purchaseRequests()->count();
    }

    /**
     * دالة لحساب الكمية المتبقية للاستلام
     */
    public function getRemainingQuantityForItem($productId)
    {
        $ordered = $this->items()->where('product_id', $productId)->sum('ordered_quantity');
        $received = $this->goodsReceipts()
            ->whereHas('items', function($q) use ($productId) {
                $q->where('product_id', $productId);
            })
            ->with('items')
            ->get()
            ->sum(function($receipt) use ($productId) {
                return $receipt->items->where('product_id', $productId)->sum('quantity_received');
            });

        return max(0, $ordered - $received);
    }

    /**
     * التحقق من اكتمال الاستلام
     */
    public function isFullyReceived(): bool
    {
        foreach ($this->items as $item) {
            if ($this->getRemainingQuantityForItem($item->product_id) > 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * حساب الخصم بناءً على النوع والقيمة
     */
    public function calculateDiscountAmount()
    {
        switch ($this->discount_type) {
            case 'percentage':
                return ($this->discount_value / 100) * $this->total_amount;
            case 'fixed':
                return $this->discount_value;
            default:
                return 0;
        }
    }

    /**
     * حساب إجمالي المبلغ بعد الخصم والضريبة
     */
    public function calculateTotalAmount()
    {
        $this->total_amount = $this->items()->sum('total_price');
        $this->discount_amount = $this->calculateDiscountAmount();
        $this->final_amount = $this->total_amount - $this->discount_amount + $this->tax_amount;
        $this->save();
    }

    /**
     * تحويل additional_costs من JSON إلى مصفوفة
     */
    public function getParsedAdditionalCostsAttribute(): array
    {
        if (empty($this->additional_costs)) {
            return [];
        }
        
        try {
            if (is_string($this->additional_costs)) {
                return json_decode($this->additional_costs, true) ?? [];
            }
            
            if (is_array($this->additional_costs)) {
                return $this->additional_costs;
            }
            
            return [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * تحويل additional_costs إلى collection للتعامل معها بسهولة
     */
    public function getAdditionalCostsCollectionAttribute(): Collection
    {
        return collect($this->parsed_additional_costs);
    }

    /**
     * الحصول على إجمالي المصاريف الإضافية بالدينار الليبي
     */
    public function getAdditionalCostsTotalLydAttribute(): float
    {
        return collect($this->parsed_additional_costs)->sum('amount_lyd');
    }

    /**
     * تحديث حالة جميع طلبات الشراء المرتبطة
     */
    public function updatePurchaseRequestsStatus(): void
    {
        foreach ($this->purchaseRequests as $request) {
            $request->update(['status' => 'receiving']);
        }
    }

    /**
     * الحصول على أرقام طلبات الشراء
     */
    public function getPurchaseRequestNumbersAttribute(): array
    {
        return $this->purchaseRequests->pluck('request_number')->toArray();
    }

    /**
     * الحصول على كميات الأصناف مجمعة حسب طلب الشراء
     */
    public function getQuantitiesByPurchaseRequest(): array
    {
        $quantities = [];
        
        foreach ($this->items as $item) {
            if ($item->purchaseRequestItem && $item->purchaseRequestItem->purchaseRequest) {
                $requestId = $item->purchaseRequestItem->purchase_request_id;
                $productId = $item->product_id;
                
                if (!isset($quantities[$requestId][$productId])) {
                    $quantities[$requestId][$productId] = 0;
                }
                
                $quantities[$requestId][$productId] += $item->ordered_quantity;
            }
        }
        
        return $quantities;
    }

    /**
     * الحصول على معلومات مختصرة عن طلبات الشراء
     */
    public function getPurchaseRequestsSummaryAttribute(): string
    {
        $count = $this->purchaseRequests->count();
        
        if ($count === 0) {
            return 'لا توجد طلبات شراء';
        } elseif ($count === 1) {
            $request = $this->purchaseRequests->first();
            return "طلب شراء واحد: {$request->request_number}";
        } else {
            $firstTwo = $this->purchaseRequests->take(2)->pluck('request_number')->implode(', ');
            $remaining = $count - 2;
            
            if ($remaining > 0) {
                return "طلبات متعددة: {$firstTwo} + {$remaining} طلبات أخرى";
            } else {
                return "طلبات متعددة: {$firstTwo}";
            }
        }
    }

    /**
     * الحصول على نص الحالة
     */
    public function getStatusTextAttribute(): string
    {
        $statuses = [
            self::STATUS_PENDING => 'معلق',
            self::STATUS_APPROVED => 'معتمد',
            self::STATUS_PARTIALLY_RECEIVED => 'مستلم جزئياً',
            self::STATUS_FULLY_RECEIVED => 'مستلم بالكامل',
            self::STATUS_CANCELLED => 'ملغي',
        ];
        
        return $statuses[$this->status] ?? $this->status;
    }

    /**
     * الحصول على أيقونة الحالة
     */
    public function getStatusIconAttribute(): string
    {
        $icons = [
            self::STATUS_PENDING => '⏳',
            self::STATUS_APPROVED => '✅',
            self::STATUS_PARTIALLY_RECEIVED => '🔄',
            self::STATUS_FULLY_RECEIVED => '📦',
            self::STATUS_CANCELLED => '❌',
        ];
        
        return $icons[$this->status] ?? '📄';
    }

    /**
     * حساب الكمية المحجوزة لكل صنف من العرض
     */
    public static function getReservedQuantityForQuotationItem($quotationItemId): float
    {
        return PurchaseOrderItem::where('quotation_item_id', $quotationItemId)
            ->sum('ordered_quantity');
    }

    /**
     * التحقق من اكتمال التوزيع للعرض
     */
    public static function isQuotationFullyDistributed($quotationId): bool
    {
        $quotation = Quotation::with('items')->find($quotationId);
        if (!$quotation) return false;

        foreach ($quotation->items as $item) {
            $reservedQty = self::getReservedQuantityForQuotationItem($item->id);
            if ($reservedQty < $item->quantity) return false;
        }

        return true;
    }

    /**
     * الحصول على جميع الأصناف مجمعة حسب المنتج وطلب الشراء
     */
    public function getGroupedItemsByProductAndRequest(): Collection
    {
        $groupedItems = collect();
        
        foreach ($this->items as $item) {
            $productId = $item->product_id;
            $purchaseRequestId = $item->purchaseRequestItem->purchase_request_id ?? null;
            $purchaseRequestNumber = $item->purchaseRequestItem->purchaseRequest->request_number ?? 'غير معروف';
            
            $key = "{$productId}_{$purchaseRequestId}";
            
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
                $existing['ordered_quantity'] += (float) $item->ordered_quantity;
                $existing['total_price'] += (float) $item->total_price;
                $existing['total_price_lyd'] += (float) $item->total_price_lyd;
                $existing['original_items'][] = $item;
                $groupedItems->put($key, $existing);
            }
        }
        
        return $groupedItems->values();
    }

    /**
     * الحصول على الإجماليات المالية
     */
    public function getFinancialSummary(): array
    {
        $itemsTotalLYD = $this->items->sum('total_price_lyd');
        $additionalCostsTotalLYD = $this->additional_costs_total_lyd;
        $subtotal = $itemsTotalLYD + $additionalCostsTotalLYD;
        $discountAmount = $this->discount_amount ?? 0;
        $finalTotal = $subtotal - $discountAmount;
        
        return [
            'items_total_lyd' => $itemsTotalLYD,
            'additional_costs_total_lyd' => $additionalCostsTotalLYD,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'final_total' => $finalTotal,
            'items_count' => $this->items->count(),
            'purchase_requests_count' => $this->purchaseRequests->count(),
        ];
    }

    /**
     * التحقق من صحة الأمر
     */
    public function validateOrder(): array
    {
        $errors = [];
        
        // التحقق من وجود أصناف
        if ($this->items->count() === 0) {
            $errors[] = 'لا توجد أصناف في أمر التوريد';
        }
        
        // التحقق من وجود طلبات شراء
        if ($this->purchaseRequests->count() === 0) {
            $errors[] = 'لا توجد طلبات شراء مرتبطة بالأمر';
        }
        
        // التحقق من وجود مورد
        if (!$this->supplier) {
            $errors[] = 'لا يوجد مورد مرتبط بالأمر';
        }
        
        // التحقق من وجود مخزن
        if (!$this->warehouse) {
            $errors[] = 'لا يوجد مخزن مرتبط بالأمر';
        }
        
        // التحقق من وجود عرض سعر
        if (!$this->quotation) {
            $errors[] = 'لا يوجد عرض سعر مرتبط بالأمر';
        }
        
        return [
            'is_valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    

    /**
     * إعادة حساب الإجماليات
     */
    public function recalculateTotals(): self
    {
        $itemsTotalLYD = $this->items->sum('total_price_lyd');
        $additionalCostsTotalLYD = $this->additional_costs_total_lyd;
        $discountAmount = $this->calculateDiscountAmount();
        
        $this->update([
            'total_amount' => $this->items->sum('total_price'),
            'total_amount_lyd' => $itemsTotalLYD,
            'discount_amount' => $discountAmount,
            'final_amount' => ($itemsTotalLYD - $discountAmount) + $additionalCostsTotalLYD,
        ]);
        
        return $this;
    }
}