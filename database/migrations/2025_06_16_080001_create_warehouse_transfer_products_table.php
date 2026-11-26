<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('warehouse_transfer_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transfer_id'); // معرف عملية النقل
            $table->unsignedBigInteger('product_id'); // معرف المنتج
            $table->integer('quantity'); // الكمية المنقولة
            $table->string('batch_number')->nullable(); // رقم الدفعة
            $table->timestamps();

            // المفاتيح الخارجية
            $table->foreign('transfer_id')->references('id')->on('warehouse_transfers')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('warehouse_transfer_products');
    }
};
