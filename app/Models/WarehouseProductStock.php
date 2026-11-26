<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WarehouseProductStock extends Model
{
    use HasFactory;

    protected $table = 'warehouse_product_stocks';

      protected $guarded = [];


    // علاقة مع المخزن
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    // علاقة مع المنتج
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id'); // تأكد من وجود product_id في الجدول
    }

    
    // علاقة مع المستخدم الذي أنشأ السجل
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // علاقة مع المستخدم الذي قام بالتحديث
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}