<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ProjectDispatch extends Model
{
    use HasFactory;

    protected $table = 'project_dispatches';

   protected $guarded = [];

    protected $casts = [
        'dispatch_date' => 'date',
    ];

    // ==================== Relations ====================

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(ProjectDispatchItem::class);
    }

    public function distributions()
    {
        return $this->hasManyThrough(ProjectDispatchDistribution::class, ProjectDispatchItem::class);
    }

    public function returns()
    {
        return $this->hasMany(ProjectDispatchReturn::class);
    }

    // ==================== Accessors ====================

    public function getTotalDispatchedQuantityAttribute()
    {
        return $this->items->sum('quantity_dispatched');
    }

    public function getTotalCostAttribute()
    {
        return $this->items->sum('total_cost');
    }
     public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }
    
       // إضافة هذه الخاصية للتمييز في الـ Index
    public function getDispatchTypeAttribute()
    {
        return 'regular';
    }
    
    // ==================== Scopes ====================
    
    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }
}