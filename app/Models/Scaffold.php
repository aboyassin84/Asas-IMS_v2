<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Scaffold extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'category', 'name', 'length', 'width', 'height',
        'description', 'status', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($scaffold) {
            if ($scaffold->code) {
                return;
            }
            $prefix = $scaffold->category === 'scaffold' ? 'SCF-' : 'OTH-';
            $stamp = date('Ym');
            $last = static::withTrashed()
                ->where('code', 'like', $prefix . $stamp . '%')
                ->orderBy('code', 'desc')
                ->first();
            $next = $last ? ((int) substr($last->code, -4)) + 1 : 1;
            $scaffold->code = $prefix . $stamp . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }

    public function balances()
    {
        return $this->hasMany(ScaffoldBalance::class);
    }

    public function movements()
    {
        return $this->hasMany(ScaffoldMovement::class);
    }

    public function components()
    {
        return $this->hasMany(AssemblyBom::class, 'parent_scaffold_id');
    }

    public function usedInAssemblies()
    {
        return $this->hasMany(AssemblyBom::class, 'component_scaffold_id');
    }

    public function getBalanceInWarehouse($warehouseId): int
    {
        $balance = $this->balances()->where('warehouse_id', $warehouseId)->first();

        return $balance ? (int) $balance->quantity : 0;
    }

    public function isScaffold(): bool
    {
        return $this->category === 'scaffold';
    }

    public function getDimensionsAttribute(): string
    {
        if (!$this->isScaffold()) {
            return '—';
        }

        return ($this->length ?? '0') . ' × ' . ($this->width ?? '0') . ' × ' . ($this->height ?? '0') . ' م';
    }
}
