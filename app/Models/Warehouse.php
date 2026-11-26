<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    /**
     * الحقول القابلة للتعبئة.
     *
     * @var array
     */
       protected $guarded = [];

// علاقة مع مخزون المنتجات
    public function products()
    {
        return $this->hasMany(WarehouseProductStock::class, 'warehouse_id');
        
    }
    /**
     * علاقة إلى المستخدم الذي أنشأ السجل.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * علاقة إلى المستخدم الذي قام بحذف السجل.
     */
    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_warehouse');
    }
    /**
     * علاقة مع وحدات المشروع
     */
    public function projectUnits()
    {
        return $this->hasMany(ProjectUnit::class, 'warehouse_id');
    }

    /**
     * علاقة مع متطلبات المشروع
     */
    public function projectRequirements()
    {
        return $this->hasMany(ProjectRequirement::class, 'warehouse_id');
    }
}