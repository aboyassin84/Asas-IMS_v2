<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{

       protected $guarded = [];

    // app/Models/Supplier.php
        protected $casts = [
            'logs' => 'array'
        ];
    /**
     * علاقة إلى المستخدم الذي أنشأ السجل.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    // في موديل Supplier
public function updater()
{
    return $this->belongsTo(User::class, 'updated_by');
}
    /**
     * علاقة إلى المستخدم الذي قام بحذف السجل.
     */
    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
    
    
    /**
     * العلاقات الجديدة
     */
    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function purchaseInvoices()
    {
        return $this->purchaseOrders();
    }

    public function purchaseOrderItems()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
    
      // ✅ **أضف هذه العلاقة فقط**
    public function quotationResponses()
    {
        return $this->hasMany(SupplierQuotationResponse::class, 'supplier_id');
    }

    /**
     * السكوبات
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    /**
     * الحصول على إجمالي المشتريات
     */
    public function getTotalPurchasesAttribute()
    {
        return $this->purchaseOrders()->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)->sum('final_amount');
    }
    
    
    
    // في ملف app/Models/Supplier.php

public function goodsReceipts()
{
    return $this->hasMany(GoodsReceipt::class);
}

// إضافة دوال لجلب التواريخ
public function getFirstInvoiceDateAttribute()
{
    $firstPurchase = $this->purchaseInvoices()->orderBy('created_at', 'asc')->first();
    $firstReceipt = $this->goodsReceipts()->orderBy('created_at', 'asc')->first();
    
    $dates = [];
    if ($firstPurchase) $dates[] = $firstPurchase->created_at;
    if ($firstReceipt) $dates[] = $firstReceipt->created_at;
    
    return !empty($dates) ? min($dates) : null;
}

public function getLastInvoiceDateAttribute()
{
    $lastPurchase = $this->purchaseInvoices()->orderBy('created_at', 'desc')->first();
    $lastReceipt = $this->goodsReceipts()->orderBy('created_at', 'desc')->first();
    
    $dates = [];
    if ($lastPurchase) $dates[] = $lastPurchase->created_at;
    if ($lastReceipt) $dates[] = $lastReceipt->created_at;
    
    return !empty($dates) ? max($dates) : null;
}

// أو بطريقة أكثر كفاءة باستخدام استعلام واحد
public function getInvoiceDatesAttribute()
{
    $purchaseDates = $this->purchaseInvoices()
        ->selectRaw('MIN(created_at) as first_date, MAX(created_at) as last_date')
        ->first();
    
    $receiptDates = $this->goodsReceipts()
        ->selectRaw('MIN(created_at) as first_date, MAX(created_at) as last_date')
        ->first();
    
    $allDates = [];
    
    if ($purchaseDates->first_date) $allDates[] = $purchaseDates->first_date;
    if ($receiptDates->first_date) $allDates[] = $receiptDates->first_date;
    
    if ($purchaseDates->last_date) $allDates[] = $purchaseDates->last_date;
    if ($receiptDates->last_date) $allDates[] = $receiptDates->last_date;
    
    return [
        'first' => !empty($allDates) ? min($allDates) : null,
        'last' => !empty($allDates) ? max($allDates) : null,
    ];
}
}