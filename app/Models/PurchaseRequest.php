<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    protected $guarded = [];

    // حالات الطلب الجديدة
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_EXECUTING = 'executing';
    const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    const STATUS_FULLY_RECEIVED = 'fully_received';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_RECEIVING = 'receiving'; // قيد الاستلام

    public static function getStatuses()
    {
        return [
            self::STATUS_PENDING => 'قيد المراجعة',
            self::STATUS_APPROVED => 'معتمد',
            self::STATUS_EXECUTING => 'تحت التنفيذ',
            self::STATUS_RECEIVING => 'قيد الاستلام',
            self::STATUS_PARTIALLY_RECEIVED => 'مستلم جزئي',
            self::STATUS_FULLY_RECEIVED => 'مستلم كامل',
            self::STATUS_CANCELLED => 'ملغي',
        ];
    }

    // ✅ إضافة هذه الدالة للحصول على نص الحالة
    public function getStatusText($status = null)
    {
        $status = $status ?: $this->status;
        $statuses = self::getStatuses();
        return $statuses[$status] ?? $status;
    }
    
    public function getStatusTextAttribute()
    {
        return self::getStatuses()[$this->status] ?? $this->status;
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusHistories()
    {
        return $this->hasMany(PurchaseRequestStatusHistory::class);
    }

    // Scopes للفلترة
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeExecuting($query)
    {
        return $query->where('status', self::STATUS_EXECUTING);
    }

    public function scopeReceiving($query)
    {
        return $query->whereIn('status', [self::STATUS_PARTIALLY_RECEIVED, self::STATUS_FULLY_RECEIVED]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_FULLY_RECEIVED);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('request_date', [$startDate, $endDate]);
    }
    
    /**
     * العلاقات الجديدة
     */
    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * العلاقة مع عروض الأسعار
     */
    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }

    /**
     * الأصناف التي لم يتم عمل عروض أسعار لها بالكامل
     */
    public function pendingItems()
    {
        // ✅ تصحيح: نرجع collection عادية بدون whereDoesntHave
        return $this->items->filter(function($item) {
            $quotedQuantity = QuotationItem::where('purchase_request_item_id', $item->id)
                ->sum('quantity');
            return $item->quantity > $quotedQuantity;
        });
    }

    /**
     * ✅ الجديد: الأصناف التي لم يتم عمل عروض أسعار لها بالكامل
     */
    public function getQuotableItemsAttribute()
    {
        return $this->items->filter(function($item) {
            $quotedQuantity = QuotationItem::where('purchase_request_item_id', $item->id)
                ->sum('quantity');
            
            $remainingQuantity = $item->quantity - $quotedQuantity;
            $item->remaining_quantity = max(0, $remainingQuantity);
            
            return $remainingQuantity > 0;
        });
    }

    /**
     * ✅ الجديد: عدد الأصناف المتاحة لعمل عروض أسعار
     */
    public function getQuotableItemsCountAttribute()
    {
        return $this->quotable_items->count();
    }
    
    /**
     * ✅ الجديد: عدد الأصناف المتبقية لعمل عروض أسعار
     */
    public function getRemainingItemsCountAttribute()
    {
        return $this->items->filter(function($item) {
            $quotedQuantity = QuotationItem::where('purchase_request_item_id', $item->id)
                ->sum('quantity');
            return $item->quantity > $quotedQuantity;
        })->count();
    }

    
    /**
     * ✅ الجديد: التحقق إذا أصبح طلب الشراء مكتملاً بالكامل (جميع الأصناف مغطاة)
     */
    public function getIsFullyQuotedCorrectlyAttribute()
    {
        foreach ($this->items as $item) {
            $quotedQuantity = QuotationItem::where('purchase_request_item_id', $item->id)
                ->sum('quantity');
            
            // إذا كان هناك صنف لم يتم تغطيته بالكامل
            if ($item->quantity > $quotedQuantity) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * ✅ الجديد: تحديث جميع عروض هذا الطلب إلى حالة complete
     */
    public function markAllQuotationsAsComplete()
    {
        return $this->quotations()
            ->where('status', 'partial')
            ->update(['status' => 'complete']);
    }

    /**
     * ✅ الجديد: التحقق إذا كان الطلب مكتمل العروض (نسخة محسنة)
     */
    public function getIsFullyQuotedAttribute()
    {
        // استخدام النسخة المحسنة بدلاً من النسخة القديمة
        return $this->is_fully_quoted_correctly;
    }

    /**
     * التحقق إذا كان الطلب مكتمل المعالجة
     */
    public function getIsFullyProcessedAttribute()
    {
        return $this->remaining_items_count === 0;
    }

    /**
     * ✅ الجديد: سكوب للطلبات التي تحتوي على أصناف متاحة لعروض الأسعار
     */
    public function scopeWithQuotableItems($query)
    {
        return $query->whereHas('items', function($itemQuery) {
            $itemQuery->whereRaw('quantity > COALESCE((
                SELECT SUM(quotation_items.quantity) 
                FROM quotation_items 
                WHERE quotation_items.purchase_request_item_id = purchase_request_items.id
            ), 0)');
        });
    }

    /**
     * ✅ الجديد: سكوب للطلبات المتاحة لعمل عروض أسعار
     */
    public function scopeAvailableForQuotations($query)
    {
        return $query->where(function($q) {
            $q->where('status', self::STATUS_APPROVED)
              ->orWhere('status', self::STATUS_EXECUTING);
        })->withQuotableItems();
    }

    /**
     * ✅ الجديد: تحديث حالة الطلب إلى تحت التنفيذ
     */
    public function markAsExecuting()
    {
        if ($this->status !== self::STATUS_EXECUTING) {
            $this->update([
                'status' => self::STATUS_EXECUTING,
                'updated_at' => now()
            ]);
        }
        return $this;
    }

    /**
     * ✅ الجديد: الحصول على الكمية المتبقية لصنف معين
     */
    public function getRemainingQuantityForItem($purchaseRequestItemId)
    {
        $item = $this->items()->find($purchaseRequestItemId);
        if (!$item) {
            return 0;
        }

        $quotedQuantity = QuotationItem::where('purchase_request_item_id', $item->id)
            ->sum('quantity');
        
        return max(0, $item->quantity - $quotedQuantity);
    }

    /**
     * ✅ الجديد: التحقق من إمكانية عمل عرض سعر للطلب
     */
    public function canCreateQuotation()
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_EXECUTING]) 
            && $this->quotable_items_count > 0;
    }
    
    
    /**
     * ✅ **مهم جداً: دالة لتحديث حالة طلب الشراء بناءً على الكميات المغطاة**
     * يجب إضافتها بعد دالة canCreateQuotation()
     */
    public function updateStatusBasedOnQuotations()
    {
        $allItemsFullyQuoted = true;
        $hasQuotations = $this->quotations()->exists();
        
        foreach ($this->items as $item) {
            $quotedQuantity = $this->getQuotedQuantityForItem($item->id);
            
            if ($item->quantity > $quotedQuantity) {
                $allItemsFullyQuoted = false;
                break;
            }
        }
        
        // تحديث الحالة بناءً على النتيجة
        if ($allItemsFullyQuoted && $hasQuotations) {
            $this->update(['status' => self::STATUS_EXECUTING]);
            
            // ✅ تحديث جميع عروض الأسعار المرتبطة
            $this->markAllQuotationsAsComplete();
        } elseif ($hasQuotations && $this->status !== self::STATUS_EXECUTING) {
            $this->update(['status' => self::STATUS_EXECUTING]);
        }
        
        return $this;
    }

    /**
     * ✅ **مهم: دالة للحصول على الكمية المغطاة لصنف معين**
     * بدلاً من استخدام الاستعلام المباشر
     */
    public function getQuotedQuantityForItem($itemId)
    {
        $item = $this->items()->find($itemId);
        if (!$item) return 0;
        
        return $item->quotedQuantity();
    }

    /**
     * ✅ **مهم: التحقق إذا كان الطلب مكتملاً بالكامل (نسخة محسنة)**
     * استبدال getIsFullyQuotedCorrectlyAttribute
     */
    public function isFullyQuoted()
    {
        foreach ($this->items as $item) {
            if (!$item->isFullyQuoted) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * ✅ **مهم: الحصول على الكمية المتبقية لصنف معين (بدقة)**
     */
    public function getRemainingQuantity($itemId)
    {
        $item = $this->items()->find($itemId);
        if (!$item) return 0;
        
        return $item->remaining_quantity;
    }

    /**
     * ✅ **الجديد: سكوب للطلبات التي تحتوي على أصناف معلقة (متبقية لعروض الأسعار)**
     */
    public function scopeWithPendingItems($query)
    {
        return $query->whereHas('items', function($q) {
            $q->whereRaw('quantity > COALESCE((
                SELECT SUM(quotation_items.quantity) 
                FROM quotation_items 
                WHERE quotation_items.purchase_request_item_id = purchase_request_items.id
            ), 0)');
        });
    }

    /**
     * ✅ **الجديد: سكوب للطلبات المعلقة (لم تكتمل عروض الأسعار)**
     */
    public function scopeIncomplete($query)
    {
        return $query->withPendingItems();
    }
    
    public function isFullyReceived(): bool
{
    // تنفيذ الصحيح باستخدام العلاقات
    foreach ($this->items as $item) {
        $totalReceived = 0;
        
        // الحصول على جميع أوامر التوريد لهذا الطلب
        foreach ($this->purchaseOrders as $purchaseOrder) {
            foreach ($purchaseOrder->goodsReceipts as $receipt) {
                if ($receipt->status !== 'completed') continue;
                
                foreach ($receipt->items as $receiptItem) {
                    if ($receiptItem->purchaseOrderItem && 
                        $receiptItem->purchaseOrderItem->purchase_request_item_id == $item->id &&
                        !$receiptItem->is_cancelled) {
                        $totalReceived += $receiptItem->quantity_received;
                    }
                }
            }
        }
        
        if ($totalReceived < $item->quantity - 0.001) {
            return false;
        }
    }
    
    return true;
}
/**
 * العلاقة مع أوامر التوريد المتعددة (النظام الجديد)
 * عبر جدول الوسيط purchase_order_purchase_requests
 */
public function purchaseOrdersMulti()
{
    return $this->belongsToMany(
        PurchaseOrder::class, 
        'purchase_order_purchase_requests', 
        'purchase_request_id', 
        'purchase_order_id'
    );
}
}