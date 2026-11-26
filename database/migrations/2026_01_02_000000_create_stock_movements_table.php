<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('transfer_id')->nullable()->constrained('warehouse_transfers')->nullOnDelete();
            $table->foreignId('custody_id')->nullable()->constrained('custodies')->nullOnDelete();
            $table->foreignId('goods_receipt_id')->nullable()->constrained('goods_receipts')->nullOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('project_dispatch_id')->nullable()->constrained('project_dispatches')->nullOnDelete();
            $table->foreignId('project_multi_dispatch_id')->nullable()->constrained('project_multi_dispatches')->nullOnDelete();
            $table->foreignId('project_dispatch_return_id')->nullable()->constrained('project_dispatch_returns')->nullOnDelete();
            $table->foreignId('project_unit_id')->nullable()->constrained('project_units')->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->string('movement_type');
            $table->date('movement_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('movement_date');
            $table->index(['warehouse_id', 'product_id', 'movement_date'], 'sm_warehouse_product_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
