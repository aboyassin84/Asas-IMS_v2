<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseOrderItemsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            
            // العلاقات
            $table->foreignId('purchase_order_id')->constrained('purchase_orders');
            $table->foreignId('purchase_request_item_id')->constrained('purchase_request_items');
            $table->foreignId('quotation_item_id')->constrained('quotation_items');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('supplier_id')->constrained('suppliers');
            
            // الكميات والأسعار
            $table->decimal('ordered_quantity', 10, 3);
            $table->decimal('unit_price', 10, 3);
            $table->string('currency', 10)->default('LYD')->comment('عملة الصنف في أمر التوريد');
            $table->decimal('exchange_rate', 10, 4)->default(1.0000)->comment('سعر الصرف المستخدم عند الشراء');
            $table->decimal('total_price', 12, 3)->comment('الإجمالي بالعملة الأصلية');
            $table->decimal('total_price_lyd', 12, 3)->comment('الإجمالي المحول إلى LYD'); // ✅ أضف هذا
            
            // التوصيل
            $table->decimal('received_quantity', 10, 3)->default(0);
            $table->date('expected_delivery_date')->nullable();
            
            // الحالة
            $table->enum('status', ['pending', 'partially_received', 'fully_received', 'receiving','cancelled'])
                  ->default('pending');
            
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // indexes
            $table->index('purchase_order_id');
            $table->index('product_id');
            $table->index('supplier_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_order_items');
    }
}