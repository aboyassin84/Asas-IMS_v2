<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Custody extends Model
{
    protected $guarded = [];

    protected $casts = [
        'custody_date' => 'date',
        'total_cost' => 'float',
    ];

    public function custodyHolder()
    {
        return $this->belongsTo(CustodyHolder::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }

    public function items()
    {
        return $this->hasMany(CustodyItem::class);
    }

    public function movements()
    {
        return $this->hasMany(CustodyMovement::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForWarehouses($query, $warehouseIds)
    {
        return $query->whereIn('warehouse_id', $warehouseIds);
    }

    public function getOriginLabelAttribute(): string
    {
        return $this->origin === 'transfer' ? 'نقل عهدة' : 'إصدار';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'partial' => 'جزئية',
            'closed' => 'مغلقة',
            default => 'مفتوحة',
        };
    }
}
