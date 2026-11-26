<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustodyHolder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function custodies()
    {
        return $this->hasMany(Custody::class);
    }

    public function movements()
    {
        return $this->hasMany(CustodyMovement::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'contractor' ? 'مقاول' : 'موظف';
    }
}
