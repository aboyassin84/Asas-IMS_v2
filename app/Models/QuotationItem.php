<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class QuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'product_id',
        'purchase_request_item_id', 
        'quantity',
        'unit',
        'status'
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    // العلاقات
    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseRequestItem()
    {
        return $this->belongsTo(PurchaseRequestItem::class);
    }

    // السكوبات
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeReserved($query)
    {
        return $this->where('status', 'reserved');
    }

    // تغيير حالة الصنف
    public function markAsReserved()
    {
        $this->update(['status' => 'reserved']);
    }

    public function markAsOrdered()
    {
        $this->update(['status' => 'ordered']);
    }

    public function markAsAvailable()
    {
        $this->update(['status' => 'available']);
    }
    
    // داخل class QuotationItem

public function allocations()
{
    return $this->hasMany(QuotationItemAllocation::class);
}

public function originalAllocations()
{
    return $this->hasManyThrough(
        PurchaseRequestItemAllocation::class,
        QuotationItemAllocation::class,
        'quotation_item_id',
        'id',
        'id',
        'purchase_request_item_allocation_id'
    );
}

public function purchaseOrderAllocations()
{
    return $this->hasManyThrough(
        PurchaseOrderItemAllocation::class,
        PurchaseOrderItem::class,
        'quotation_item_id',
        'purchase_order_item_id'
    );
}

// app/Models/QuotationItem.php (إضافة العلاقة)

// ... الكود الحالي ...

// إضافة هذه العلاقة
public function supplierResponses()
{
    return $this->hasMany(SupplierQuotationItem::class, 'quotation_item_id');
}

// دالة للحصول على جميع أسعار الموردين لهذا الصنف
public function getAllSupplierPrices()
{
    return $this->supplierResponses()
        ->with(['supplierResponse.supplier'])
        ->get()
        ->map(function ($item) {
            return [
                'supplier_id' => $item->supplierResponse->supplier_id,
                'supplier_name' => $item->supplierResponse->supplier->name,
                'unit_price' => $item->unit_price,
                'currency' => $item->currency,
                'notes' => $item->notes,
                'total' => $item->unit_price * $this->quantity,
            ];
        });
}
}