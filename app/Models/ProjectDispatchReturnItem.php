<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectDispatchReturnItem extends Model
{
    use HasFactory;

    protected $table = 'project_dispatch_return_items';

    protected $fillable = [
        'project_dispatch_return_id',
        'project_dispatch_item_id',
        'project_unit_id',
        'product_id',
        'quantity_returned',
        'notes',
    ];

    protected $casts = [
        'quantity_returned' => 'decimal:3',
    ];

    // ==================== Relations ====================

    public function return()
    {
        return $this->belongsTo(ProjectDispatchReturn::class, 'project_dispatch_return_id');
    }

    public function originalDispatchItem()
    {
        return $this->belongsTo(ProjectDispatchItem::class, 'project_dispatch_item_id');
    }

    public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}