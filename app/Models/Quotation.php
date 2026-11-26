<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Quotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_number',
        'purchase_request_id',
        'warehouse_id',
        'notes',
        'status',
        'created_by',
        'type', // 'single' أو 'multi' للإشارة لنوع العرض
        'comparison_status'
    ];

    protected $casts = [
        'notes' => 'array',
    ];

    // العلاقة مع طلبات الشراء (Many-to-Many)
    public function purchaseRequests()
    {
        return $this->belongsToMany(
            PurchaseRequest::class,
            'quotation_purchase_requests',
            'quotation_id',
            'purchase_request_id'
        )->withTimestamps();
    }

    // علاقة قديمة للحفاظ على التوافق
    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function suppliers()
    {
        return $this->belongsToMany(Supplier::class, 'quotation_suppliers')
                    ->withPivot('sent', 'sent_at')
                    ->withTimestamps();
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // علاقات جديدة للردود
    public function supplierResponses()
    {
        return $this->hasMany(SupplierQuotationResponse::class);
    }

    public function openSupplierResponses()
    {
        return $this->hasMany(SupplierQuotationResponse::class)->where('status', 'pending');
    }

    public function submittedSupplierResponses()
    {
        return $this->hasMany(SupplierQuotationResponse::class)->where('status', 'submitted');
    }

    // دوال مساعدة
    public function isMultiRequest()
    {
        return $this->type === 'multi';
    }

    public function getRespondedSuppliersAttribute()
    {
        return $this->supplierResponses()
            ->with('supplier')
            ->get()
            ->pluck('supplier');
    }

    public function getPendingSuppliersAttribute()
    {
        $respondedSupplierIds = $this->supplierResponses()->pluck('supplier_id');
        
        return $this->suppliers()
            ->whereNotIn('suppliers.id', $respondedSupplierIds)
            ->get();
    }

    public function getIsCompletedAttribute()
    {
        return $this->items()->where('status', 'available')->count() === 0;
    }

    // سكوبات للاستعلام
    public function scopeMultiRequest($query)
    {
        return $query->where('type', 'multi');
    }

    public function scopeSingleRequest($query)
    {
        return $query->where('type', 'single');
    }
    
    // في App\Models\Quotation.php
public function getDisplayPurchaseRequestsAttribute()
{
    $requests = collect();
    
    // إذا كان لدينا طلبات متعددة
    if ($this->purchaseRequests->count() > 0) {
        $requests = $this->purchaseRequests;
    }
    // إذا كان لدينا طلب واحد فقط (العروض القديمة)
    elseif ($this->purchaseRequest) {
        $requests = collect([$this->purchaseRequest]);
    }
    
    return $requests;
}

public function getIsMultiAttribute()
{
    return $this->purchaseRequests->count() > 1;
}

// في App\Models\Quotation.php
// إضافة هذه الدوال بعد العلاقات

/**
 * التحقق إذا كانت المقارنة مفتوحة
 */
public function isComparisonOpen()
{
    return $this->comparison_status === 'open' || $this->comparison_status === null;
}

/**
 * الحصول على أفضل عرض للصنف المحدد
 */
public function getBestOfferForItem($itemId)
{
    $bestPrice = null;
    $bestSupplier = null;
    $bestCurrency = null;
    
    foreach ($this->supplierResponses as $response) {
        $item = $response->items->where('quotation_item_id', $itemId)->first();
        
        if ($item && $item->unit_price) {
            if ($bestPrice === null || $item->unit_price < $bestPrice) {
                $bestPrice = $item->unit_price;
                $bestSupplier = $response->supplier;
                $bestCurrency = $item->currency;
            }
        }
    }
    
    return $bestPrice ? [
        'price' => $bestPrice,
        'supplier' => $bestSupplier,
        'currency' => $bestCurrency
    ] : null;
}

/**
 * الحصول على إجمالي أفضل العروض
 */
public function getBestOffersTotal()
{
    $total = 0;
    
    foreach ($this->items as $item) {
        $bestOffer = $this->getBestOfferForItem($item->id);
        if ($bestOffer) {
            $total += $bestOffer['price'] * $item->quantity;
        }
    }
    
    return $total;
}

/**
 * الحصول على عدد الموردين الذين قدموا عروض
 */
public function getRespondedSuppliersCount()
{
    return $this->supplierResponses()->where('status', 'submitted')->count();
}

/**
 * الحصول على نسبة تغطية العروض
 */
public function getOffersCoveragePercentage()
{
    $itemsWithOffers = 0;
    
    foreach ($this->items as $item) {
        $hasOffer = false;
        foreach ($this->supplierResponses as $response) {
            if ($response->items->where('quotation_item_id', $item->id)->first()) {
                $hasOffer = true;
                break;
            }
        }
        if ($hasOffer) $itemsWithOffers++;
    }
    
    $totalItems = $this->items->count();
    return $totalItems > 0 ? round(($itemsWithOffers / $totalItems) * 100, 2) : 0;
}
/**
 * التحقق إذا كان العرض يشمل أكثر من طلب شراء
 */
public function getIsMultiRequestAttribute()
{
    return $this->purchaseRequests->count() > 1;
}

/**
 * الحصول على عدد طلبات الشراء
 */
public function getPurchaseRequestsCountAttribute()
{
    return $this->purchaseRequests->count();
}

public function supplierQuotationResponses()
{
    return $this->hasMany(SupplierQuotationResponse::class);
}

}