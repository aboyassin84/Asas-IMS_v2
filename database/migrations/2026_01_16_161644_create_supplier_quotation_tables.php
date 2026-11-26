<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('supplier_quotation_responses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('quotation_id');
            $table->foreign('quotation_id', 'fk_sqr_quotation')->references('id')->on('quotations')->onDelete('cascade');

            $table->foreignId('supplier_id');
            $table->foreign('supplier_id', 'fk_sqr_supplier')->references('id')->on('suppliers')->onDelete('cascade');

            $table->enum('status', ['pending', 'submitted', 'reviewed'])->default('pending');

            $table->foreignId('submitted_by')->nullable();
            $table->foreign('submitted_by', 'fk_sqr_submitted_by')->references('id')->on('users')->onDelete('set null');

            $table->timestamp('submitted_at')->nullable();
            $table->text('notes')->nullable();
            
            $table->decimal('additional_expenses', 15, 3)->default(0);
            $table->string('expense_description')->nullable();
            $table->timestamps();

            $table->unique(['quotation_id', 'supplier_id'], 'uq_sqr_quotation_supplier');
        });

        Schema::create('supplier_quotation_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_quotation_id');
            $table->foreign('supplier_quotation_id', 'fk_sqi_supplier_quotation')->references('id')->on('supplier_quotation_responses')->onDelete('cascade');

            $table->foreignId('quotation_item_id');
            $table->foreign('quotation_item_id', 'fk_sqi_quotation_item')->references('id')->on('quotation_items')->onDelete('cascade');

            $table->decimal('unit_price', 15, 3)->nullable();
            $table->enum('currency', ['LYD', 'USD', 'EUR'])->default('LYD');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['supplier_quotation_id', 'quotation_item_id'],
                'uq_sqi_supplier_quotation_item'
            );
        });
    }

    public function down()
    {
        Schema::dropIfExists('supplier_quotation_items');
        Schema::dropIfExists('supplier_quotation_responses');
    }
};
