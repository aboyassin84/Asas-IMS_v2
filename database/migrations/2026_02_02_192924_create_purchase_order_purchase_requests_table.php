<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_purchase_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->onDelete('cascade');

            $table->foreignId('purchase_request_id')
                ->constrained('purchase_requests')
                ->onDelete('cascade');

            $table->timestamps();

            // unique index باسم قصير
            $table->unique(
                ['purchase_order_id', 'purchase_request_id'],
                'popr_po_pr_unique'
            );

            // indexes بأسماء قصيرة
            $table->index('purchase_order_id', 'popr_po_index');
            $table->index('purchase_request_id', 'popr_pr_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_purchase_requests');
    }
};
