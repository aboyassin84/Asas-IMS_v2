<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Helpers\DecimalHelper;

class WarehouseTransferProduct extends Model
{
    protected $guarded = [];


    public function transfer()
    {
        return $this->belongsTo(WarehouseTransfer::class, 'transfer_id');
    }
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    

    // أضف هذه الدوال داخل الكلاس
    public function setQuantityAttribute($value)
    {
        $this->attributes['quantity'] = DecimalHelper::toFloat($value);
    }
}