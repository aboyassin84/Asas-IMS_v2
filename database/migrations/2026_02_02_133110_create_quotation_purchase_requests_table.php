<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
    {
            public function up()
            {
                Schema::create('quotation_purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->onDelete('cascade');
            $table->foreignId('purchase_request_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        
            $table->unique(
                ['quotation_id', 'purchase_request_id'],
                'qpr_quotation_pr_unique'
            );
        });
    }

    public function down()
    {
        Schema::dropIfExists('quotation_purchase_requests');
    }
};