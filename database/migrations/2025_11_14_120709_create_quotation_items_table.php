<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuotationItemsTable extends Migration
{
    public function up()
    {
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('purchase_request_item_id')->constrained('purchase_request_items')->onDelete('cascade');
            $table->decimal('quantity', 10, 3);
            $table->string('unit');
            $table->enum('status', ['available', 'partially_reserved','fully_reserved','reserved', 'ordered'])->default('available');
            $table->timestamps();
            
            $table->index('quotation_id');
            $table->index('product_id');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('quotation_items');
    }
}