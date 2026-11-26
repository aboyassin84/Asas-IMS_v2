<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMultiDispatchDistribution extends Model
{
    use HasFactory;

    protected $table = 'project_multi_dispatch_distributions';

    protected $fillable = [
        'project_multi_dispatch_item_id',
        'product_id',
        'project_unit_id',
        'quantity',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    // ==================== Relations ====================

    public function item(): BelongsTo
    {
        return $this->belongsTo(ProjectMultiDispatchItem::class, 'project_multi_dispatch_item_id');
    }

    public function multiDispatch()
    {
        return $this->hasOneThrough(
            ProjectMultiDispatch::class,
            ProjectMultiDispatchItem::class,
            'id', // Foreign key on items table
            'id', // Foreign key on multi_dispatches table
            'project_multi_dispatch_item_id', // Local key on distributions table
            'project_multi_dispatch_id' // Local key on items table
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function projectUnit(): BelongsTo
    {
        return $this->belongsTo(ProjectUnit::class);
    }

    // ==================== Scopes ====================

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeForProjectUnit($query, $unitId)
    {
        return $query->where('project_unit_id', $unitId);
    }

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->whereHas('projectUnit', function ($q) use ($warehouseId) {
            $q->where('warehouse_id', $warehouseId);
        });
    }

    // ==================== Accessors ====================

    public function getProductNameAttribute()
    {
        return $this->product->name ?? 'غير معروف';
    }

    public function getProjectUnitNameAttribute()
    {
        return $this->projectUnit->unit_name ?? 'غير معروف';
    }

    public function getWarehouseNameAttribute()
    {
        return $this->projectUnit->warehouse->name ?? 'غير معروف';
    }
}