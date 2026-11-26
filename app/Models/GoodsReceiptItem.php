<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GoodsReceiptItem extends Model
{
    use HasFactory;

     protected $guarded = [];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity_ordered' => 'decimal:3',
        'quantity_received' => 'decimal:3',
        'quantity_rejected' => 'decimal:3',
        'unit_price' => 'decimal:3',
        'total_price' => 'decimal:3',
        'is_cancelled' => 'boolean',
        'cancelled_at' => 'datetime',
        'original_unit_price' => 'decimal:3',
    'exchange_rate' => 'decimal:4',
    'unit_price_lyd' => 'decimal:3',
    'total_price_lyd' => 'decimal:3',
    ];

    // العلاقات
    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // النطاقات (Scopes)
    public function scopeActive($query)
    {
        return $query->where('is_cancelled', false);
    }

    public function scopeCancelled($query)
    {
        return $query->where('is_cancelled', true);
    }

    // الدوال المساعدة
    public function isActive()
    {
        return !$this->is_cancelled;
    }

    public function isCancelled()
    {
        return $this->is_cancelled;
    }

    public function getStatusAttribute()
    {
        if ($this->is_cancelled) {
            return 'ملغى';
        }
        
        if ($this->quantity_received > 0) {
            return 'مستلم';
        }
        
        return 'في الانتظار';
    }

    public function getStatusColorAttribute()
    {
        if ($this->is_cancelled) {
            return 'danger';
        }
        
        if ($this->quantity_received > 0) {
            return 'success';
        }
        
        return 'warning';
    }

    public function getAcceptedQuantityAttribute()
    {
        return $this->quantity_received - $this->quantity_rejected;
    }
    
    // في App\Models\GoodsReceiptItem
public function allocations()
{
    return $this->hasMany(GoodsReceiptAllocation::class);
}
}