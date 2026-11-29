<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScaffoldBalance extends Model
{
    protected $fillable = ['scaffold_id', 'warehouse_id', 'quantity'];

    public function scaffold()
    {
        return $this->belongsTo(Scaffold::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
