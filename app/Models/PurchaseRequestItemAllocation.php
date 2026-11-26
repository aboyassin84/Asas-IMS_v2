<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItemAllocation extends Model
{
    protected $guarded = [];

    public function item()
    {
        return $this->belongsTo(PurchaseRequestItem::class, 'purchase_request_item_id');
    }

    public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }
}