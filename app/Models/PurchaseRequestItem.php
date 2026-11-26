<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItem extends Model
{
    protected $guarded = [];

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function quotationItems()
    {
        return $this->hasMany(QuotationItem::class, 'purchase_request_item_id');
    }

    /**
     * ✅ دالة جديدة: الحصول على الكمية المغطاة في عروض الأسعار
     */
    public function quotedQuantity()
    {
        return $this->quotationItems()->sum('quantity');
    }

  
    /**
     * ✅ دالة جديدة: التحقق إذا كان الصنف مكتملاً
     */
    public function getIsFullyQuotedAttribute()
    {
        return $this->remaining_quantity <= 0;
    }
    
    // في أخر الملف قبل الـ }
public function allocations()
{
    return $this->hasMany(PurchaseRequestItemAllocation::class);
}

// الكمية الموزعة على الوحدات
public function getAllocatedQuantityAttribute()
{
    return $this->allocations->sum('quantity');
}

// الكمية العامة (غير موزعة على وحدة)
public function getUnallocatedQuantityAttribute()
{
    return $this->quantity - $this->allocated_quantity;
}

// هل الصنف موزع بالكامل؟
public function getIsFullyAllocatedAttribute()
{
    return $this->unallocated_quantity <= 0;
}

// اختياري: نص واضح للعرض
public function getAllocationSummaryAttribute()
{
    if ($this->allocations->isEmpty()) {
        return 'عام (للمخزن ككل)';
    }

    return $this->allocations->map(function ($alloc) {
        return $alloc->project_unit
            ? "{$alloc->quantity} → {$alloc->project_unit->unit_name}"
            : "{$alloc->quantity} → عام";
    })->implode(' | ');
}
public function getRemainingAllocationQuantity($allocationId)
{
    $originalQty = $this->allocations->where('id', $allocationId)->first()->quantity ?? 0;

    $quotedQty = QuotationItemAllocation::where('purchase_request_item_allocation_id', $allocationId)
        ->sum('quantity');

    return max(0, $originalQty - $quotedQty);
}

public function getRemainingAllocationsAttribute()
{
    return $this->allocations->map(function ($alloc) {
        $alloc->remaining_quantity = $this->getRemainingAllocationQuantity($alloc->id);
        return $alloc;
    })->filter(function ($alloc) {
        return $alloc->remaining_quantity > 0;
    });
}

public function getHasAllocationsAttribute()
{
    return $this->allocations()->exists();
}

public function getRemainingQuantityAttribute()
{
    $quoted = QuotationItem::where('purchase_request_item_id', $this->id)->sum('quantity');
    return max(0, $this->quantity - $quoted);
}
}