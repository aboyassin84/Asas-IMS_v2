<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectDispatchDistribution extends Model
{
    use HasFactory;

    protected $table = 'project_dispatch_distributions';

    protected $fillable = [
        'project_dispatch_item_id',
        'product_id',
        'project_unit_id',
        'quantity',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    // ==================== Relations ====================

    public function dispatchItem()
    {
        return $this->belongsTo(ProjectDispatchItem::class, 'project_dispatch_item_id');
    }

    public function dispatch()
    {
        return $this->belongsTo(ProjectDispatch::class, 'project_dispatch_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

   public function projectUnit()
{
    return $this->belongsTo(ProjectUnit::class, 'project_unit_id');
}
}