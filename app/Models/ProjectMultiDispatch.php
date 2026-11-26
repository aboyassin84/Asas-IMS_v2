<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class ProjectMultiDispatch extends Model
{
    use HasFactory;

    protected $table = 'project_multi_dispatches';

    protected $fillable = [
        'dispatch_number',
        'warehouse_id',
        'dispatch_date',
        'contractor_name',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'dispatch_date' => 'date',
    ];

    // ==================== Relations ====================

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProjectMultiDispatchItem::class, 'project_multi_dispatch_id');
    }

    public function distributions()
    {
        return $this->hasManyThrough(
            ProjectMultiDispatchDistribution::class,
            ProjectMultiDispatchItem::class,
            'project_multi_dispatch_id', // Foreign key on items table
            'project_multi_dispatch_item_id', // Foreign key on distributions table
            'id', // Local key on multi_dispatches table
            'id' // Local key on items table
        );
    }

    // ==================== Scopes ====================

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('dispatch_date', [$startDate, $endDate]);
    }

    // ==================== Accessors ====================

    public function getTotalDispatchedQuantityAttribute()
    {
        return $this->items->sum('quantity_total');
    }

    public function getTotalCostAttribute()
    {
        return $this->items->sum('total_cost');
    }

    public function getDistributionsCountAttribute()
    {
        return $this->distributions()->count();
    }

    public function getProjectUnitsAttribute()
    {
        return $this->distributions()
            ->with('projectUnit')
            ->get()
            ->pluck('projectUnit')
            ->unique('id');
    }

    // ==================== Helpers ====================

    public function hasProduct($productId)
    {
        return $this->items()->where('product_id', $productId)->exists();
    }

    public function hasProjectUnit($unitId)
    {
        return $this->distributions()->where('project_unit_id', $unitId)->exists();
    }
    
public function getDispatchTypeAttribute()
{
    return 'multi';
}
}