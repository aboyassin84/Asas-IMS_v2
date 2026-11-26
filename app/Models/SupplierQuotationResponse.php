<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierQuotationResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'supplier_id',
        'status',
        'submitted_by',
        'submitted_at',
        'notes',
        'additional_expenses',
        'expense_description',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'additional_expenses' => 'float',
    ];

    // العلاقة مع العرض الأصلي
    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    // العلاقة مع المورد
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // العلاقة مع المستخدم الذي أدخل البيانات
    public function submittedBy()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    // العلاقة مع الأصناف المضافة
    public function items()
    {
        return $this->hasMany(SupplierQuotationItem::class, 'supplier_quotation_id');
    }

    // دالة لتحديث حالة الرد
    public function markAsSubmitted($userId = null)
    {
        $this->update([
            'status' => 'submitted',
            'submitted_by' => $userId ?? auth()->id(),
            'submitted_at' => now(),
        ]);
    }

    // دالة للتحقق إذا كان الرد كامل (جميع الأصناف لها أسعار)
    public function isComplete()
    {
        $quotationItemsCount = $this->quotation->items()->count();
        $respondedItemsCount = $this->items()->count();
        
        return $quotationItemsCount === $respondedItemsCount;
    }
    
    public function getFinalTotalAttribute()
{
    return ($this->total_amount ?? 0) + ($this->additional_expenses ?? 0);
}
}