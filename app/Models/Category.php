<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    // 🔴 تحديث العلاقة: قسم يرتبط بالمخازن عبر المنتجات
    public function warehouses()
    {
        return $this->hasManyThrough(
            Warehouse::class,
            Product::class,
            'category_id', // Foreign key on products table
            'id', // Foreign key on warehouses table (تعديل حسب العلاقة الفعلية)
            'id', // Local key on categories table
            'warehouse_id' // قد تحتاج تعديل هذا حسب هيكل جدول products
        );
    }

    // 🔴 علاقة جديدة: قسم يرتبط بالوحدات عبر المنتجات
    public function projectUnits()
    {
        return $this->hasManyThrough(
            ProjectUnit::class,
            Product::class,
            'category_id', // Foreign key on products table
            'warehouse_id', // Foreign key on project_units table
            'id', // Local key on categories table
            'warehouse_id' // Foreign key on project_units table
        );
    }
}