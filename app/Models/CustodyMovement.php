<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustodyMovement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'movement_date' => 'date',
        'total_cost' => 'float',
    ];

    public function holder()
    {
        return $this->belongsTo(CustodyHolder::class, 'custody_holder_id');
    }

    public function toHolder()
    {
        return $this->belongsTo(CustodyHolder::class, 'to_holder_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function custody()
    {
        return $this->belongsTo(Custody::class);
    }

    public function resultingCustody()
    {
        return $this->belongsTo(Custody::class, 'resulting_custody_id');
    }

    public function items()
    {
        return $this->hasMany(CustodyMovementItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'transfer' => 'نقل عهدة',
            'damage' => 'تلف',
            default => 'إرجاع',
        };
    }
}
