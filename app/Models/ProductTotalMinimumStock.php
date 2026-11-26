<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductTotalMinimumStock extends Model
{
    use HasFactory;

    protected $guarded = [];
    
    
    // علاقة مع المنتج
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // علاقة مع المستخدم الذي أنشأ السجل
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // علاقة مع المستخدم الذي عدّل السجل
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
