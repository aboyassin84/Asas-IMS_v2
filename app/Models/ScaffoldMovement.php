<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScaffoldMovement extends Model
{
    protected $fillable = [
        'scaffold_id', 'from_warehouse_id', 'to_warehouse_id', 'movement_type',
        'quantity', 'balance_before', 'balance_after', 'reason', 'receiver_name',
        'movement_date', 'created_by',
    ];

    protected $casts = [
        'movement_date' => 'date',
    ];

    public function scaffold()
    {
        return $this->belongsTo(Scaffold::class);
    }

    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->movement_type) {
            'in' => 'وارد',
            'out' => 'منصرف',
            'transfer' => 'نقل',
            default => 'تعديل',
        };
    }
}
