<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectDispatchItem extends Model
{
    use HasFactory;

    protected $table = 'project_dispatch_items';

    protected $fillable = [
        'project_dispatch_id',
        'product_id',
        'quantity_dispatched',
        'unit_cost',
        'total_cost',
        'notes',
    ];

    protected $casts = [
        'quantity_dispatched' => 'decimal:3',
        'unit_cost' => 'decimal:3',
        'total_cost' => 'decimal:3',
    ];

    // ==================== Relations ====================

    public function dispatch()
    {
        return $this->belongsTo(ProjectDispatch::class, 'project_dispatch_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function distributions()
    {
        return $this->hasMany(ProjectDispatchDistribution::class);
    }

    public function returnItems()
    {
        return $this->hasMany(ProjectDispatchReturnItem::class);
    }

    // ==================== Accessors ====================

    public function getDistributedQuantityAttribute()
    {
        return $this->distributions->sum('quantity');
    }

    public function getReturnedQuantityAttribute()
    {
        return $this->returnItems->sum('quantity_returned');
    }
}