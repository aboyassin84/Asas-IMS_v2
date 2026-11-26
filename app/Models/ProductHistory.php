<?php
// app/Models/ProductHistory.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'user_id',
        'field_name',
        'old_value',
        'new_value',
        'action_type',
        'note'
    ];

    protected $casts = [
        'old_value' => 'string',
        'new_value' => 'string',
    ];

    // العلاقات
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // مساعد لتنسيق عرض التغيير
    public function getFieldLabelAttribute()
    {
        $labels = [
            'name' => 'اسم المنتج',
            'category_id' => 'الفئة',
            'is_active' => 'الحالة',
            'barcodes' => 'الباركود',
            'price' => 'التكلفة',
            'purchase_price' => 'سعر التكلفة',
            'unit' => 'الوحدة',
            'is_commodity' => 'نوع الصنف',
            'description' => 'الوصف',
            'stock' => 'المخزون',
            'product_created' => 'إنشاء منتج',
            'product_deleted' => 'حذف منتج',
        ];
        return $labels[$this->field_name] ?? $this->field_name;
    }

    // مساعد لتنسيق القيم
    public function getFormattedOldValueAttribute()
    {
        return $this->formatValue($this->old_value);
    }

    public function getFormattedNewValueAttribute()
    {
        return $this->formatValue($this->new_value);
    }

    private function formatValue($value)
    {
        if (is_null($value) || $value === '' || $value === 'null') {
            return 'فارغ';
        }
        
        // ✅ معالجة الباركود المخزن كـ JSON
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return implode(' , ', $decoded);
        }
        
        // ✅ إذا كانت القيمة تحتوي على "فارغ"
        if ($value === 'فارغ' || $value === '[]') {
            return 'فارغ';
        }
        
        return $value;
    }
}