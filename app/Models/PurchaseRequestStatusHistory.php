<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequestStatusHistory extends Model
{
    protected $guarded = [];

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}