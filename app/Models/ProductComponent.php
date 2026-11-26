<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\DecimalHelper;

class ProductComponent extends Model
{
    protected $guarded = [];

    public function compositeProduct()
    {
        return $this->belongsTo(Product::class, 'composite_product_id');
    }

    public function componentProduct()
    {
        return $this->belongsTo(Product::class, 'component_product_id');
    }

    

    // أضف هذه الدوال داخل الكلاس
    public function setQuantityAttribute($value)
    {
        $this->attributes['quantity'] = DecimalHelper::toFloat($value);
    }
}