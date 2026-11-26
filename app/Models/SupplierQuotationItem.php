<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierQuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_quotation_id',
        'quotation_item_id',
        'unit_price',
        'currency',
        'notes',
    ];

    // العلاقة مع رد المورد
    public function supplierResponse()
    {
        return $this->belongsTo(SupplierQuotationResponse::class, 'supplier_quotation_id');
    }

    // العلاقة مع الصنف الأصلي في عرض السعر
    public function quotationItem()
    {
        return $this->belongsTo(QuotationItem::class);
    }

    // دالة للحصول على معلومات المنتج بسهولة
    public function product()
    {
        return $this->quotationItem->product;
    }

    // دالة لحساب الإجمالي للصنف
    public function getTotalAttribute()
    {
        if (!$this->unit_price || !$this->quotationItem) {
            return 0;
        }
        
        return $this->unit_price * $this->quotationItem->quantity;
    }
    
}