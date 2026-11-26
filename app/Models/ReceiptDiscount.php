<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceiptDiscount extends Model
{
    protected $guarded = [];
    protected $casts = [
        'amount_lyd' => 'decimal:3', 
        'value' => 'decimal:3'
    ];
    
    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }
    
    public function getDisplayAttribute()
    {
        if ($this->type === 'percentage') {
            return $this->value . '% = ' . number_format($this->amount_lyd, 3) . ' LYD';
        }
        
        return number_format($this->amount_lyd, 3) . ' LYD';
    }
}