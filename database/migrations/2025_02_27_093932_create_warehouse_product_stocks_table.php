<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWarehouseProductStocksTable extends Migration
{
    public function up()
    {
        Schema::create('warehouse_product_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('stock')->default(0);
            $table->integer('minimum_stock')->default(0);
            $table->string('batch_number')->nullable(); // رقم الدُفعة
            $table->date('expiry_date')->nullable(); // تاريخ الصلاحية
            $table->integer('last_incoming_stock')->default(0); // آخر كمية دخلت
            $table->integer('last_outgoing_stock')->default(0); // آخر كمية خرجت
            $table->enum('stock_status', ['in_stock', 'low_stock', 'out_of_stock'])->default('in_stock'); // حالة المخزون
            $table->timestamp('last_stock_update')->nullable(); // آخر تحديث للمخزون
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // المفاتيح الخارجية
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // تعيين اسم أقصر للمفتاح الفريد
            $table->unique(['warehouse_id', 'product_id', 'batch_number'], 'w_p_stock_unique');
        });
    }


    public function down()
    {
        Schema::dropIfExists('warehouse_product_stocks');
    }
}