<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\DecimalHelper;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'barcodes' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * ✅ GLOBAL SCOPE: يجلب المنتجات النشطة فقط تلقائياً في كل الاستعلامات
     */
    protected static function booted()
    {
        // static::addGlobalScope('active', function ($query) {
        //     $query->where('is_active', 1);
        // });
    }

    /**
     * ✅ لجلب جميع المنتجات (بدون الفلتر الافتراضي)
     */
    public function scopeWithoutActiveScope($query)
    {
        return $query->withoutGlobalScope('active');
    }

    // ... باقي الكود كما هو ...
    
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'last_supplier_id');
    }
    
    public function warehouseStocks()
    {
        return $this->hasMany(WarehouseProductStock::class, 'product_id');
    }
    
    public function totalMinimumStock()
    {
        return $this->hasOne(ProductTotalMinimumStock::class, 'product_id', 'id');
    }

    public function components()
    {
        return $this->hasMany(ProductComponent::class, 'composite_product_id');
    }

    public function isComposite()
    {
        return $this->type === 'is_composite';
    }
    
    public function setStockAttribute($value)
    {
        $this->attributes['stock'] = DecimalHelper::toFloat($value);
    }

    public function setPriceAttribute($value)
    {
        $this->attributes['price'] = DecimalHelper::toFloat($value);
    }

    public function setPurchasePriceAttribute($value)
    {
        $this->attributes['purchase_price'] = DecimalHelper::toFloat($value);
    }

    public function setForeignPurchasePriceAttribute($value)
    {
        $this->attributes['foreign_purchase_price'] = DecimalHelper::toFloat($value);
    }

    public function setBaseForeignPurchasePriceAttribute($value)
    {
        $this->attributes['base_foreign_purchase_price'] = DecimalHelper::toFloat($value);
    }
    
    public function purchaseOrderItems()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    // إضافة scope للفلترة (موجودة عندك)
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', 0);
    }
}