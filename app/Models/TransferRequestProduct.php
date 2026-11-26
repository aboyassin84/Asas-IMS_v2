<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Helpers\DecimalHelper;

class TransferRequestProduct extends Model
{
    use HasFactory;

    protected $fillable = ['request_id', 'product_id', 'quantity'];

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