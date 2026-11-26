<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectMultiDispatchItem extends Model
{
    use HasFactory;

    protected $table = 'project_multi_dispatch_items';

    protected $fillable = [
        'project_multi_dispatch_id',
        'product_id',
        'quantity_total',
        'unit_cost',
        'total_cost',
        'notes',
    ];

    protected $casts = [
        'quantity_total' => 'decimal:3',
        'unit_cost' => 'decimal:3',
        'total_cost' => 'decimal:3',
    ];

    // ==================== Relations ====================

    public function multiDispatch(): BelongsTo
    {
        return $this->belongsTo(ProjectMultiDispatch::class, 'project_multi_dispatch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(ProjectMultiDispatchDistribution::class, 'project_multi_dispatch_item_id');
    }

    // ==================== Accessors ====================

    public function getDistributionsSumAttribute()
    {
        return $this->distributions->sum('quantity');
    }

    public function getIsValidAttribute()
    {
        // التحقق من أن مجموع التوزيعات يساوي الكمية الإجمالية
        return abs($this->quantity_total - $this->distributions_sum) < 0.001;
    }

    // ==================== Events ====================

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($item) {
            // حساب التكلفة الإجمالية
            if ($item->isDirty('quantity_total') || $item->isDirty('unit_cost')) {
                $item->total_cost = $item->quantity_total * $item->unit_cost;
            }
        });

        static::deleting(function ($item) {
            // حذف التوزيعات المرتبطة
            $item->distributions()->delete();
        });
    }
    
    public function getItemsCountAttribute()
{
    return $this->items->count();
}

public function getTotalDispatchedQuantityAttribute()
{
    return $this->items->sum('quantity_total');
}
}