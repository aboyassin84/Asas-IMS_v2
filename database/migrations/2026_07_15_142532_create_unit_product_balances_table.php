<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('unit_product_balances', function (Blueprint $table) {
            $table->id();
            
            // المفاتيح الأساسية
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('project_unit_id');
            $table->unsignedBigInteger('product_id');
            
            // الأرصدة
            $table->decimal('balance', 15, 3)->default(0);
            $table->decimal('total_received', 15, 3)->default(0);
            $table->decimal('total_dispatched', 15, 3)->default(0);
            $table->decimal('total_returned', 15, 3)->default(0);
            $table->decimal('total_transferred_in', 15, 3)->default(0);
            $table->decimal('total_transferred_out', 15, 3)->default(0);
            $table->decimal('total_adjustments', 15, 3)->default(0);
            $table->decimal('requested_qty', 15, 3)->default(0);
            $table->decimal('custody_out', 15, 3)->default(0);
            $table->decimal('custody_in', 15, 3)->default(0);
            
            // آخر حركة
            $table->timestamp('last_movement_date')->nullable();
            $table->string('last_movement_type', 50)->nullable();
            $table->unsignedBigInteger('last_movement_id')->nullable();
            
            $table->timestamps();
            
            // الفهارس
            $table->unique(['project_unit_id', 'product_id'], 'unique_unit_product');
            $table->index(['project_id', 'project_unit_id']);
            $table->index('product_id');
            $table->index('warehouse_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('unit_product_balances');
    }
};