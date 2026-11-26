<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('goods_receipt_id')->constrained()->onDelete('cascade');
            $table->foreignId('purchase_order_item_id')->nullable()->constrained();
            $table->foreignId('product_id')->constrained();
        
            $table->decimal('quantity_ordered', 15, 3);
            $table->decimal('quantity_received', 15, 3);
            $table->decimal('quantity_rejected', 15, 3)->default(0);

            // إضافة الأعمدة المطلوبة بدون AFTER
            $table->boolean('is_cancelled')->default(false);
            $table->string('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->decimal('unit_price', 12, 3);
    // إضافة حقول جديدة
    $table->string('original_currency', 3)->default('LYD');
    $table->decimal('original_unit_price', 10, 3)->nullable();
    $table->decimal('exchange_rate', 10, 4)->default(1.0000);
    $table->decimal('unit_price_lyd', 10, 3)->nullable()->comment('السعر المحول إلى LYD');
            $table->decimal('total_price', 12, 3);
            $table->decimal('total_price_lyd', 12, 3)->default(0.000)->comment('الإجمالي المحول إلى LYD');
        
            $table->date('expiry_date')->nullable();
            $table->string('storage_location')->nullable();
            $table->text('notes')->nullable();
        
            $table->timestamps();
        
            $table->index(['goods_receipt_id', 'product_id']);
            $table->index('is_cancelled');
        });
    }

    public function down()
    {
        Schema::dropIfExists('goods_receipt_items');
    }
};
