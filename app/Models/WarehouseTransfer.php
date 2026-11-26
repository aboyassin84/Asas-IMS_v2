<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use App\Services\StockCalculationService;
use Illuminate\Support\Facades\DB;
use App\Models\WarehouseProductStock;
use App\Models\StockMovement;
use App\Models\ProjectUnitTransferItem;

class WarehouseTransfer extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $attributes = [
        'transfer_date' => null,
    ];

    protected static function boot()
    {
        parent::boot(); // ⭐ لازم يكون في الأول
        
        // توليد الرقم بشكل صحيح وآمن
        static::creating(function ($model) {
            if (!$model->transfer_date) {
                $model->transfer_date = now()->format('Y-m-d');
            }
            
            if (!$model->invoice_number) {
                $model->invoice_number = self::generateInvoiceNumber();
            }
        });

        // الـ Cache Events
        static::created(function () {
            Cache::forget('pending_transfers_count');
            Cache::forget('in_transit_transfers_count');
        });

        static::updated(function () {
            Cache::forget('pending_transfers_count');
            Cache::forget('in_transit_transfers_count');
        });
    }

    /**
     * ⭐⭐⭐ أهم دالة: توليد رقم فاتورة فريد وآمن ⭐⭐⭐
     */
    public static function generateInvoiceNumber()
    {
        $date = now()->format('Ymd');
        $prefix = 'TRF-' . $date . '-';
        
        // استخدم Lock لمنع التكرار في حالة التزامن (Concurrency)
        return DB::transaction(function () use ($prefix) {
            // ⭐ 1. خذ آخر رقم مستخدم (مع استثناء المحذوفات)
            $lastTransfer = self::whereNull('deleted_at')
                ->where('invoice_number', 'LIKE', $prefix . '%')
                ->orderBy('id', 'desc')
                ->lockForUpdate() // ⭐ قفل الصف لمنع التزامن
                ->first();
            
            if ($lastTransfer) {
                // استخرج الرقم التسلسلي من آخر فاتورة
                $lastNumber = intval(substr($lastTransfer->invoice_number, -4));
                $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $newNumber = '0001';
            }
            
            $invoiceNumber = $prefix . $newNumber;
            
            // ⭐ 2. تحقق أمان إضافي: تأكد إن الرقم مش موجود (حتى مع المحذوفات)
            $exists = self::withTrashed()
                ->where('invoice_number', $invoiceNumber)
                ->exists();
            
            // لو الرقم موجود، زود الرقم لحد ما تلاقي رقم فريد
            $counter = 0;
            while ($exists && $counter < 100) {
                $newNumber = str_pad(intval($newNumber) + 1, 4, '0', STR_PAD_LEFT);
                $invoiceNumber = $prefix . $newNumber;
                $exists = self::withTrashed()
                    ->where('invoice_number', $invoiceNumber)
                    ->exists();
                $counter++;
            }
            
            // لو فضل الموضوع متكرر أكثر من 100 مرة، ارمي Exception
            if ($counter >= 100) {
                throw new \Exception('تعذر توليد رقم فاتورة فريد بعد 100 محاولة');
            }
            
            return $invoiceNumber;
        });
    }

    // ⭐ العلاقة الصحيحة
    public function transferProducts()
    {
        return $this->hasMany(WarehouseTransferProduct::class, 'transfer_id');
    }

    // العلاقة مع المخزن المصدر
    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    // العلاقة مع المخزن الوجهة
    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    // العلاقة مع الوحدة المصدر
    public function fromProjectUnit()
    {
        return $this->belongsTo(ProjectUnit::class, 'from_project_unit_id');
    }

    // العلاقة مع الوحدة الوجهة
    public function toProjectUnit()
    {
        return $this->belongsTo(ProjectUnit::class, 'to_project_unit_id');
    }

    // العلاقة مع المستخدم الذي أنشأ العملية
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // العلاقة مع المستخدم الذي وافق
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ============ الدوال الجديدة للتحقق من الرصيد ============
    
    /**
     * التحقق من الرصيد المتاح للمنتج في المخزن والوحدة
     */
    public static function checkAvailableStock($productId, $warehouseId, $projectUnitId = null)
    {
        // 1. الرصيد في المخزن
        $warehouseStock = WarehouseProductStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->value('stock') ?? 0;
        
        // 2. إذا كانت هناك وحدة محددة، نتحقق من رصيدها أيضاً
        if ($projectUnitId) {
            $stockService = app(StockCalculationService::class);
            $unitStock = $stockService->calculateAvailableForUnit($productId, $projectUnitId, true);
            
            // الرصيد الفعلي المتاح = الأقل من الاثنين
            return min($warehouseStock, $unitStock);
        }
        
        return $warehouseStock;
    }
    
    /**
     * التحقق من صحة عملية التحويل
     */
    public function validateTransfer()
    {
        $errors = [];
        
        foreach ($this->transferProducts as $product) {
            $available = self::checkAvailableStock(
                $product->product_id,
                $this->from_warehouse_id,
                $this->from_project_unit_id
            );
            
            if ($product->quantity > $available + 0.001) {
                $productName = $product->product->name ?? 'الصنف #' . $product->product_id;
                $errors[] = "{$productName}: الكمية ({$product->quantity}) تتجاوز المتاح ({$available})";
            }
        }
        
        return $errors;
    }
    
    /**
     * تنفيذ عملية التحويل بعد الموافقة
     */
    public function executeTransfer()
    {
        DB::transaction(function () {
            $stockService = app(StockCalculationService::class);
            
            foreach ($this->transferProducts as $product) {
                $productId = $product->product_id;
                $quantity = $product->quantity;
                
                // 1. خصم من المخزن المصدر
                WarehouseProductStock::where('warehouse_id', $this->from_warehouse_id)
                    ->where('product_id', $productId)
                    ->decrement('stock', $quantity);
                
                // 2. خصم من الوحدة المصدر (في حسابات السيرفيس)
                // يتم خصمها تلقائياً لأن الرصيد في الوحدة يعتمد على المخزون الفعلي
                
                // 3. إضافة للمخزن الهدف
                WarehouseProductStock::firstOrCreate(
                    [
                        'warehouse_id' => $this->to_warehouse_id,
                        'product_id' => $productId
                    ],
                    ['stock' => 0]
                )->increment('stock', $quantity);
                
                // 4. تسجيل التحويل للوحدة الهدف (للتقارير)
                ProjectUnitTransferItem::create([
                    'transfer_id' => $this->id,
                    'to_project_unit_id' => $this->to_project_unit_id,
                    'quantity' => $quantity,
                ]);
                
                // 5. تسجيل حركة المخزون
                StockMovement::create([
                    'product_id' => $productId,
                    'warehouse_id' => $this->from_warehouse_id,
                    'quantity' => -$quantity,
                    'movement_type' => 'warehouse_transfer_out',
                    'transfer_id' => $this->id,
                    'movement_date' => now(),
                    'created_by' => auth()->id(),
                ]);
                
                StockMovement::create([
                    'product_id' => $productId,
                    'warehouse_id' => $this->to_warehouse_id,
                    'quantity' => $quantity,
                    'movement_type' => 'warehouse_transfer_in',
                    'transfer_id' => $this->id,
                    'movement_date' => now(),
                    'created_by' => auth()->id(),
                ]);
            }
            
            // تحديث حالة التحويل
            $this->update([
                'status' => 'completed',
                'dispatched_at' => now(),
                'received_at' => now(),
            ]);
        });
    }
    
    // ============ نطاقات الاستعلام (Scopes) ============
    
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
    
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
    
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
    
    public function scopeInTransit($query)
    {
        return $query->where('status', 'approved')
                     ->whereNull('received_at');
    }
}