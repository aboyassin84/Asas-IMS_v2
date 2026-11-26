<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustodyItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
        'unit_cost' => 'float',
        'returned_qty' => 'float',
        'damaged_qty' => 'float',
        'transferred_qty' => 'float',
        'expected_return_date' => 'date',
    ];

    public function custody()
    {
        return $this->belongsTo(Custody::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }

    public function movementItems()
    {
        return $this->hasMany(CustodyMovementItem::class);
    }

    public function getRemainingAttribute(): float
    {
        return round(
            $this->quantity - $this->returned_qty - $this->damaged_qty - $this->transferred_qty,
            3
        );
    }

    public function getLineStatusAttribute(): string
    {
        if ($this->remaining <= 0.0001) {
            return 'closed';
        }

        if ($this->expected_return_date && $this->expected_return_date->lt(now()->startOfDay())) {
            return 'overdue';
        }

        if (($this->returned_qty + $this->damaged_qty + $this->transferred_qty) > 0.0001) {
            return 'partial';
        }

        return 'open';
    }

    public function getLineStatusLabelAttribute(): string
    {
        return match ($this->line_status) {
            'partial' => 'جزئية',
            'closed' => 'مغلقة',
            'overdue' => 'متأخرة',
            default => 'مفتوحة',
        };
    }
}
