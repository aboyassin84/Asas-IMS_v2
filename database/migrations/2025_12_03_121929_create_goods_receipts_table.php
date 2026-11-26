<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
{
    Schema::create('goods_receipts', function (Blueprint $table) {
        $table->id();
        $table->string('receipt_number')->unique();
        
        // إضافة: رقم محضر الجرد والاستلام
        $table->string('inventory_protocol_number')->nullable();
        $table->string('receiving_protocol_number')->nullable();
        
        // إضافة: اسم المشروع
        $table->string('project_name')->nullable();
        
        $table->decimal('total_amount', 15, 3)->default(0.000)->comment('الإجمالي بالعملة الأصلية');
        $table->string('original_currency', 3)->default('LYD')->comment('العملة الأصلية');
        $table->decimal('exchange_rate', 10, 4)->default(1.0000)->comment('سعر الصرف المستخدم');
        $table->decimal('total_amount_lyd', 15, 3)->default(0.000)->comment('الإجمالي بالدينار الليبي');
        
       
        
        // ⭐⭐ للتحقق من ما تم تطبيقه سابقاً ⭐⭐
        $table->boolean('is_first_receipt')->default(false)
            ->comment('هل هذا أول إستلام للأمر؟');
        
        // نهاية الحقول الجديدة
        
        $table->foreignId('purchase_order_id')->nullable()->constrained();
        $table->foreignId('supplier_id')->constrained();
        $table->foreignId('warehouse_id')->constrained();
        $table->date('receipt_date');
        $table->foreignId('received_by')->constrained('users');
        
        // إضافة: منفذ التسليم
        $table->foreignId('delivered_by')->nullable()->constrained('users');
        
        $table->enum('status', ['draft', 'completed', 'cancelled'])->default('draft');
        $table->text('notes')->nullable();
        
        // معلومات إضافية
        $table->string('vehicle_number')->nullable();
        $table->string('driver_name')->nullable();
        $table->text('delivery_notes')->nullable();
        $table->string('contractor_name')->nullable();

        $table->timestamps();
        $table->softDeletes();
        
        // الفهارس
        $table->index('receipt_number');
        $table->index('inventory_protocol_number');
        $table->index('receiving_protocol_number');
        $table->index('receipt_date');
        $table->index(['warehouse_id', 'status']);
        $table->index('project_name');
        $table->index('is_first_receipt'); // ⭐ فهرس جديد
    });
}

    public function down()
    {
        Schema::dropIfExists('goods_receipts');
    }
};
