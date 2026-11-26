<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GoodsReceipt extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'receipt_date' => 'date',
        'total_amount_lyd' => 'decimal:3',  // ⭐ إجمالي الأصناف فقط
        'exchange_rate' => 'decimal:4',
        'total_amount' => 'decimal:3',      // ⭐ إجمالي الأصناف بالعملة الأصلية
        'original_currency' => 'string',
        'is_first_receipt' => 'boolean',    // ⭐ احتفظ بهذا لأنه مهم للعملية
    ];

    // ⭐⭐ العلاقات الأساسية ⭐⭐
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function deliveredBy()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function activeItems()
    {
        return $this->hasMany(GoodsReceiptItem::class)->where('is_cancelled', false);
    }

    public function cancelledItems()
    {
        return $this->hasMany(GoodsReceiptItem::class)->where('is_cancelled', true);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    // ⭐⭐ العلاقات الجديدة ⭐⭐
    public function additionalCosts()
    {
        return $this->hasMany(ReceiptAdditionalCost::class);
    }

    public function discounts()
    {
        return $this->hasMany(ReceiptDiscount::class);
    }

    // ⭐⭐ النطاقات (Scopes) ⭐⭐
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeForProject($query, $projectName)
    {
        return $query->where('project_name', $projectName);
    }

    public function scopeFirstReceipt($query)
    {
        return $query->where('is_first_receipt', true);
    }

    public function scopeNotFirstReceipt($query)
    {
        return $query->where('is_first_receipt', false);
    }

    // ⭐⭐ دوال حسابية - تعتمد على النظام الجديد ⭐⭐

    /**
     * إجمالي الأصناف المستلمة في هذا الإذن (بالدينار الليبي)
     */
    public function getItemsTotalLydAttribute()
    {
        return $this->activeItems->sum('total_price_lyd');
    }

    /**
     * إجمالي المصاريف الإضافية
     */
    public function getTotalAdditionalCostsAttribute()
    {
        return $this->additionalCosts()->sum('amount_lyd');
    }

    /**
     * إجمالي الخصومات
     */
    public function getTotalDiscountsAttribute()
    {
        return $this->discounts()->sum('amount_lyd');
    }

    /**
     * الإجمالي قبل الخصومات
     */
    public function getSubtotalAttribute()
    {
        // ⭐ الإجمالي = الأصناف + المصاريف
        return $this->items_total_lyd + $this->total_additional_costs;
    }

    /**
     * الصافي النهائي بعد المصاريف والخصومات
     */
    public function getNetAmountAttribute()
    {
        return $this->subtotal - $this->total_discounts;
    }

    /**
     * التحقق مما إذا كان هذا أول إستلام لأمر التوريد
     */
    public function checkIfFirstReceiptForOrder()
    {
        if (!$this->purchase_order_id) {
            return false;
        }
        
        $previousReceipts = self::where('purchase_order_id', $this->purchase_order_id)
            ->where('id', '<>', $this->id)
            ->where('status', 'completed')
            ->count();
            
        return $previousReceipts === 0;
    }

    /**
     * حساب إجمالي الكمية المستلمة
     */
    public function getTotalQuantityReceivedAttribute()
    {
        return $this->activeItems->sum('quantity_received');
    }

    /**
     * عدد الأصناف المستلمة
     */
    public function getReceivedItemsCountAttribute()
    {
        return $this->activeItems()->count();
    }

    /**
     * عدد الأصناف الملغاة
     */
    public function getCancelledItemsCountAttribute()
    {
        return $this->cancelledItems()->count();
    }

    /**
     * إجمالي قيمة الأصناف الملغاة
     */
    public function getCancelledItemsValueAttribute()
    {
        return $this->cancelledItems->sum('total_price_lyd');
    }

    /**
     * هل هذا الإذن يحتوي على مصاريف إضافية؟
     */
    public function getHasAdditionalCostsAttribute()
    {
        return $this->additionalCosts()->exists();
    }

    /**
     * هل هذا الإذن يحتوي على خصومات؟
     */
    public function getHasDiscountsAttribute()
    {
        return $this->discounts()->exists();
    }

    /**
     * أنواع المصاريف الموجودة
     */
    public function getCostTypesAttribute()
    {
        return $this->additionalCosts()->distinct()->pluck('type')->toArray();
    }

    /**
     * أنواع الخصومات الموجودة
     */
    public function getDiscountTypesAttribute()
    {
        return $this->discounts()->distinct()->pluck('type')->toArray();
    }

/**
 * التحقق من أن الصافي النهائي موجب - النسخة المصححة
 */
public function validateNetAmount()
{
    $netAmount = $this->net_amount;
    
    // ⭐⭐ التعديل: السماح بقيمة صفر أو موجبة
    if ($netAmount < 0) {
        throw new \Exception(
            "القيمة الصافية سلبية! (" . number_format($netAmount, 3) . " LYD). " .
            "تأكد من أن الخصومات لا تتجاوز إجمالي (الأصناف + المصاريف).\n" .
            "الأصناف: " . number_format($this->items_total_lyd, 3) . " LYD\n" .
            "المصاريف: " . number_format($this->total_additional_costs, 3) . " LYD\n" .
            "الخصومات: " . number_format($this->total_discounts, 3) . " LYD\n" .
            "الصافي: " . number_format($netAmount, 3) . " LYD"
        );
    }
    
    return true;
}
    /**
     * توليد ملخص للإذن للمعاينة - النسخة الجديدة
     */
    public function getReceiptSummaryAttribute()
    {
        $costsByType = [];
        foreach ($this->additionalCosts as $cost) {
            $typeName = $cost->type_name;
            $costsByType[$typeName] = ($costsByType[$typeName] ?? 0) + $cost->amount_lyd;
        }
        
        $discountsByType = [];
        foreach ($this->discounts as $discount) {
            $typeName = $discount->type == 'percentage' ? 'نسبة' : 'ثابت';
            $discountsByType[$typeName] = ($discountsByType[$typeName] ?? 0) + $discount->amount_lyd;
        }
        
        return [
            'receipt_number' => $this->receipt_number,
            'order_number' => $this->purchaseOrder->order_number ?? 'N/A',
            'supplier' => $this->supplier->name ?? 'N/A',
            'warehouse' => $this->warehouse->name ?? 'N/A',
            'receipt_date' => $this->receipt_date->format('Y-m-d'),
            'items_count' => $this->received_items_count,
            'total_quantity' => number_format($this->total_quantity_received, 3),
            'items_total' => number_format($this->items_total_lyd, 3) . ' LYD',
            'additional_costs' => $costsByType,
            'total_costs' => number_format($this->total_additional_costs, 3) . ' LYD',
            'discounts' => $discountsByType,
            'total_discounts' => number_format($this->total_discounts, 3) . ' LYD',
            'net_amount' => number_format($this->net_amount, 3) . ' LYD',
            'is_first_receipt' => $this->is_first_receipt ? 'نعم' : 'لا',
        ];
    }

    /**
     * تحويل العملة إذا لزم الأمر
     */
    public function convertToLydIfNeeded($amount, $currency, $rate)
    {
        if ($currency === 'LYD' || !$rate || $rate == 1.0) {
            return $amount;
        }
        
        return $amount * $rate;
    }

    /**
     * تحديد إذا كان هذا الإذن يشكل دفعة كاملة لأمر التوريد
     */
    public function isFullReceiptForOrder()
    {
        if (!$this->purchase_order_id) {
            return false;
        }
        
        // مجموع ما تم استلامه من هذا الأمر
        $totalReceivedForOrder = self::where('purchase_order_id', $this->purchase_order_id)
            ->where('status', 'completed')
            ->with('activeItems')
            ->get()
            ->sum(function($receipt) {
                return $receipt->activeItems->sum('quantity_received');
            });
        
        // الكمية المطلوبة في الأمر
        $totalOrdered = $this->purchaseOrder->items->sum('ordered_quantity');
        
        // إذا كان الفرق أقل من 0.001 نعتبره كاملاً
        return abs($totalOrdered - $totalReceivedForOrder) < 0.001;
    }

    /**
     * تحميل العلاقات المهمة تلقائياً
     */
    protected $with = ['additionalCosts', 'discounts'];

    /**
     * Boot method للتشغيل التلقائي
     */
    protected static function boot()
    {
        parent::boot();
        
        // ⭐ تحديث is_first_receipt عند الإنشاء
        static::creating(function ($model) {
            if ($model->purchase_order_id) {
                $model->is_first_receipt = $model->checkIfFirstReceiptForOrder();
            }
        });
        
        // ⭐ التحقق من الصافي النهائي عند التحديث إذا كان status = completed
        static::updating(function ($model) {
            if ($model->status === 'completed') {
                $model->validateNetAmount();
            }
        });
    }
}