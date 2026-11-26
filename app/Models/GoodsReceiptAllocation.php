<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceiptAllocation extends Model
{
    protected $table = 'goods_receipt_allocations';
    
    protected $fillable = [
        'goods_receipt_item_id',
        'purchase_request_item_allocation_id',
        'quantity',
        'notes'
    ];
    
    public function goodsReceiptItem()
    {
        return $this->belongsTo(GoodsReceiptItem::class);
    }
    
    public function purchaseRequestAllocation()
    {
        return $this->belongsTo(PurchaseRequestItemAllocation::class, 
                               'purchase_request_item_allocation_id');
    }
    
    // علاقة جديدة للحصول على وحدة المشروع عبر التوزيع الأصلي
    public function projectUnit()
    {
        return $this->hasOneThrough(
            ProjectUnit::class,
            PurchaseRequestItemAllocation::class,
            'id', // مفتاح PurchaseRequestItemAllocation
            'id', // مفتاح ProjectUnit
            'purchase_request_item_allocation_id', // مفتاح GoodsReceiptAllocation
            'project_unit_id' // مفتاح PurchaseRequestItemAllocation
        );
    }
    
    // علاقة مباشرة للحصول على التوزيع الأصلي
    public function originalAllocation()
    {
        return $this->belongsTo(PurchaseRequestItemAllocation::class, 
                               'purchase_request_item_allocation_id');
    }
    
public function allocation()
{
    return $this->belongsTo(PurchaseRequestItemAllocation::class, 
                           'purchase_request_item_allocation_id');
}
    

}