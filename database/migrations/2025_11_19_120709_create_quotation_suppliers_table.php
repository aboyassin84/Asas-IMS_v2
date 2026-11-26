<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuotationSuppliersTable extends Migration
{
    public function up()
    {
        Schema::create('quotation_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->boolean('sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            
            $table->unique(['quotation_id', 'supplier_id']); // منع التكرار
        });
    }

    public function down()
    {
        Schema::dropIfExists('quotation_suppliers');
    }
}