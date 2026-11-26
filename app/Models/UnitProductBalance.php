<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitProductBalance extends Model
{
    protected $table = 'unit_product_balances';

    protected $fillable = [
        'project_id',
        'warehouse_id',
        'project_unit_id',
        'product_id',
        'balance',
        'total_received',
        'total_dispatched',
        'total_returned',
        'total_transferred_in',
        'total_transferred_out',
        'total_adjustments',
        'requested_qty',
        'custody_out',
        'custody_in',
        'last_movement_date',
        'last_movement_type',
        'last_movement_id'
    ];

    protected $casts = [
        'balance' => 'float',
        'total_received' => 'float',
        'total_dispatched' => 'float',
        'total_returned' => 'float',
        'total_transferred_in' => 'float',
        'total_transferred_out' => 'float',
        'total_adjustments' => 'float',
    ];

    

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function unit()
    {
        return $this->belongsTo(ProjectUnit::class, 'project_unit_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}