<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $guarded = [];

    /**
     * الحالات الممكنة
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PARTIALLY_RECEIVED = 'partially_received';
    const STATUS_FULLY_RECEIVED = 'fully_received';
    const STATUS_CANCELLED = 'cancelled';

    protected $casts = [
        'ordered_quantity' => 'decimal:3',
        'unit_price' => 'decimal:3',
        'total_price' => 'decimal:3',
        'total_price_lyd' => 'decimal:3',
        'received_quantity' => 'decimal:3',
        'expected_delivery_date' => 'date',
        'exchange_rate' => 'decimal:4',
        'currency' => 'string',
    ];

    /**
     * العلاقات
     */
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function purchaseRequestItem()
    {
        return $this->belongsTo(PurchaseRequestItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * العلاقة مع QuotationItem
     */
    public function quotationItem()
    {
        return $this->belongsTo(QuotationItem::class, 'quotation_item_id');
    }

    /**
     * السكوبات
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopePendingReceiving($query)
    {
        return $query->where('received_quantity', '<', \DB::raw('ordered_quantity'));
    }

    /**
     * الكمية المتبقية للاستلام
     */
    public function getRemainingQuantityAttribute()
    {
        return max(0, $this->ordered_quantity - $this->received_quantity);
    }

    /**
     * نسبة الاستلام
     */
    public function getReceivingPercentageAttribute()
    {
        if ($this->ordered_quantity == 0) return 0;
        return ($this->received_quantity / $this->ordered_quantity) * 100;
    }

    /**
     * التحقق من اكتمال الكمية
     */
    public function isFullyReceived()
    {
        return $this->received_quantity >= $this->ordered_quantity;
    }
    
      public function exchangeRate()
    {
        return $this->belongsTo(ExchangeRate::class, 'currency', 'target_currency_code');
    }
    
    // وأضف هذه الدالة في الأسفل
    public function getConvertedTotalAttribute()
    {
        if ($this->currency === 'LYD') {
            return $this->total_price;
        }
        return $this->total_price * $this->exchange_rate;
    }
}