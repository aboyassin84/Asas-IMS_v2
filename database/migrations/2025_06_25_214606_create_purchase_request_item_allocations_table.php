<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_request_item_allocations', function (Blueprint $table) {
            $table->id();
            
            // نعمل كل حاجة يدوي عشان نتحكم في أسماء الـ constraints
            $table->unsignedBigInteger('purchase_request_item_id');
            $table->unsignedBigInteger('project_unit_id')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->text('notes')->nullable();
            $table->timestamps();

            // الـ Indexes + الـ Foreign Keys بأسماء قصيرة جدًا
            $table->index('purchase_request_item_id', 'idx_pr_item');
            $table->index('project_unit_id', 'idx_proj_unit');

            // الـ Foreign Keys بأسماء أقل من 64 حرف
            $table->foreign('purchase_request_item_id', 'fk_alloc_pr_item')
                  ->references('id')
                  ->on('purchase_request_items')
                  ->onDelete('cascade');

            $table->foreign('project_unit_id', 'fk_alloc_proj_unit')
                  ->references('id')
                  ->on('project_units')
                  ->onDelete('set null');

            // الـ Unique كمان باسم قصير
            $table->unique(
                ['purchase_request_item_id', 'project_unit_id'],
                'uniq_alloc_item_unit'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_item_allocations');
    }
};