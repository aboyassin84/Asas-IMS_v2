<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectUnitTransfer extends Model
{
    protected $fillable = [
        'product_id',
        'from_project_unit_id',
        'quantity', // الكمية الإجمالية
        'notes',
        'created_by'
    ];

    // العلاقة مع المنتج
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // العلاقة مع الوحدة المصدر
    public function fromUnit()
    {
        return $this->belongsTo(ProjectUnit::class, 'from_project_unit_id');
    }

    // العلاقة مع الوحدات الهدف (من خلال جدول pivot)
    public function toUnits()
    {
        return $this->hasMany(ProjectUnitTransferItem::class, 'transfer_id');
    }

    // للوصول المباشر للوحدات الهدف
    public function targetUnits()
    {
        return $this->belongsToMany(
            ProjectUnit::class,
            'project_unit_transfer_items',
            'transfer_id',
            'to_project_unit_id'
        )->withPivot('quantity')->withTimestamps();
    }

    // العلاقة مع منشئ التحويل
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}