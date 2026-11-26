<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('goods_receipt_allocations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('goods_receipt_item_id');
            $table->unsignedBigInteger('purchase_request_item_allocation_id');

            $table->decimal('quantity', 12, 3)->default(0);
            $table->text('notes')->nullable();

            $table->timestamps();

            // Index
            $table->index(
                ['goods_receipt_item_id', 'purchase_request_item_allocation_id'],
                'gra_gri_pria_idx'
            );

            // Foreign Keys بأسماء قصيرة
            $table->foreign('goods_receipt_item_id', 'gra_gri_fk')
                ->references('id')
                ->on('goods_receipt_items')
                ->onDelete('cascade');

            $table->foreign('purchase_request_item_allocation_id', 'gra_pria_fk')
                ->references('id')
                ->on('purchase_request_item_allocations');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_allocations');
    }
};
