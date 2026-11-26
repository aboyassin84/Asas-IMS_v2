<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectDispatchReturn extends Model
{
    use HasFactory;

    protected $table = 'project_dispatch_returns';

    protected $fillable = [
        'return_number',
        'project_dispatch_id',
        'warehouse_id',
        'project_unit_id',
        'return_date',
        'created_by',
        'notes',
        'status',
    ];

    protected $casts = [
        'return_date' => 'date',
    ];



// إضافة هذه الدالة
    public static function generateReturnNumber($warehouseId)
    {
        $prefix = 'PRET';
        $year = date('y');
        $month = date('m');
        
        // الحصول على آخر رقم لهذا الشهر
        $lastReturn = self::where('return_number', 'like', "{$prefix}-{$year}{$month}%")
            ->orderBy('return_number', 'desc')
            ->first();
        
        if ($lastReturn) {
            // استخراج الرقم من آخر return_number
            $lastNumber = intval(substr($lastReturn->return_number, -4));
            $nextNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }
        
        return "{$prefix}-{$year}{$month}{$nextNumber}";
    }

    // ==================== Relations ====================

    public function originalDispatch()
    {
        return $this->belongsTo(ProjectDispatch::class, 'project_dispatch_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator() 
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(ProjectDispatchReturnItem::class);
    }

    // ==================== Accessors ====================

    public function getTotalReturnedQuantityAttribute()
    {
        return $this->items->sum('quantity_returned');
    }
    
     public function projectUnit()
    {
        return $this->belongsTo(ProjectUnit::class);
    }
}