<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use App\Helpers\DecimalHelper;

class StockMovement extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    // Casting التواريخ
    protected $casts = [
        'movement_date' => 'date',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ✅ إضافة: علاقة مع التحويل
    public function transfer()
    {
        return $this->belongsTo(WarehouseTransfer::class, 'transfer_id');
    }

    // ✅ إضافة: علاقة مع العهدة (إن وُجدت)
    public function custody()
    {
        return $this->belongsTo(Custody::class, 'custody_id');
    }

    public function damagedItem()
    {
        return $this->belongsTo(DamagedItem::class, 'damaged_item_id');
    }

   

    // أضف هذه الدوال داخل الكلاس
    public function setQuantityAttribute($value)
    {
        $this->attributes['quantity'] = DecimalHelper::toFloat($value);
    }

    public function goodsReceipt()
{
    return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
}

public function purchaseOrder()
{
    return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
}

public function projectDispatch()
{
    return $this->belongsTo(ProjectDispatch::class, 'project_dispatch_id');
}

public function projectMultiDispatch()
{
    return $this->belongsTo(ProjectMultiDispatch::class, 'project_multi_dispatch_id');
}

public function projectDispatchReturn()
{
    return $this->belongsTo(ProjectDispatchReturn::class, 'project_dispatch_return_id');
}

public function projectUnit()
{
    return $this->belongsTo(ProjectUnit::class, 'project_unit_id');
}
}