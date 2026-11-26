<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceiptAdditionalCost extends Model
{
    protected $guarded = [];
    protected $casts = ['amount_lyd' => 'decimal:3'];
    
    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }
    
    public function getTypeNameAttribute()
    {
        $types = [
            'shipping' => 'نقل',
            'installation' => 'تركيب',
            'manufacturing' => 'مصنعية',
            'insurance' => 'تأمين',
            'other' => 'أخرى'
        ];
        
        return $types[$this->type] ?? $this->type;
    }
}