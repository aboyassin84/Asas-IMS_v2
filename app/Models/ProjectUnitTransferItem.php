<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectUnitTransferItem extends Model
{
    protected $fillable = [
        'transfer_id',
        'to_project_unit_id',
        'quantity'
    ];

    protected $table = 'project_unit_transfer_items';

    // العلاقة مع التحويل الرئيسي
    public function transfer()
    {
        return $this->belongsTo(ProjectUnitTransfer::class, 'transfer_id');
    }

    // العلاقة مع الوحدة الهدف
    public function toUnit()
    {
        return $this->belongsTo(ProjectUnit::class, 'to_project_unit_id');
    }
}