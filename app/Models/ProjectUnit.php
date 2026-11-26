<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectUnit extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function projectDispatches()
    {
        return $this->hasMany(ProjectDispatch::class, 'project_unit_id');
    }

    public function projectDispatchReturns()
    {
        return $this->hasMany(ProjectDispatchReturn::class, 'project_unit_id');
    }

public function purchaseRequestAllocations()
{
    return $this->hasMany(PurchaseRequestItemAllocation::class);
}
}