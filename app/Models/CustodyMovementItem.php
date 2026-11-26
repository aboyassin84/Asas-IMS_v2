<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustodyMovementItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
        'unit_cost' => 'float',
    ];

    public function movement()
    {
        return $this->belongsTo(CustodyMovement::class, 'custody_movement_id');
    }

    public function custodyItem()
    {
        return $this->belongsTo(CustodyItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }
}
