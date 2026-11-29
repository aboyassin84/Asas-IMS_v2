<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssemblyBom extends Model
{
    protected $fillable = [
        'parent_scaffold_id',
        'component_scaffold_id',
        'quantity',
    ];

    public function parent()
    {
        return $this->belongsTo(Scaffold::class, 'parent_scaffold_id');
    }

    public function component()
    {
        return $this->belongsTo(Scaffold::class, 'component_scaffold_id');
    }
}
