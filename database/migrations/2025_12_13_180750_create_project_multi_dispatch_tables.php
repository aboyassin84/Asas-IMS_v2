<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        /*
        |--------------------------------------------------------------------------
        | project_multi_dispatches
        |--------------------------------------------------------------------------
        */
        Schema::create('project_multi_dispatches', function (Blueprint $table) {
            $table->id();

            $table->string('dispatch_number')->unique();

            $table->unsignedBigInteger('warehouse_id');
            $table->date('dispatch_date');
            $table->string('contractor_name')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->index('warehouse_id', 'idx_pmd_warehouse');
            $table->index('dispatch_date', 'idx_pmd_date');
            $table->index('created_by', 'idx_pmd_created_by');

            $table->foreign('warehouse_id', 'fk_pmd_warehouse')
                  ->references('id')->on('warehouses')
                  ->onDelete('restrict');

            $table->foreign('created_by', 'fk_pmd_created_by')
                  ->references('id')->on('users')
                  ->onDelete('restrict');
        });

        /*
        |--------------------------------------------------------------------------
        | project_multi_dispatch_items
        |--------------------------------------------------------------------------
        */
        Schema::create('project_multi_dispatch_items', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('project_multi_dispatch_id');
            $table->unsignedBigInteger('product_id');

            $table->decimal('quantity_total', 15, 3)->default(0);
            $table->decimal('unit_cost', 15, 3)->default(0);
            $table->decimal('total_cost', 15, 3)->default(0);

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('project_multi_dispatch_id', 'idx_pmd_item_dispatch');
            $table->index('product_id', 'idx_pmd_item_product');
            $table->index(
                ['project_multi_dispatch_id', 'product_id'],
                'idx_pmd_item_dispatch_product'
            );

            $table->foreign('project_multi_dispatch_id', 'fk_pmd_item_dispatch')
                  ->references('id')->on('project_multi_dispatches')
                  ->onDelete('cascade');

            $table->foreign('product_id', 'fk_pmd_item_product')
                  ->references('id')->on('products')
                  ->onDelete('restrict');
        });

        /*
        |--------------------------------------------------------------------------
        | project_multi_dispatch_distributions
        |--------------------------------------------------------------------------
        */
        Schema::create('project_multi_dispatch_distributions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('project_multi_dispatch_item_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('project_unit_id');

            $table->decimal('quantity', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('project_multi_dispatch_item_id', 'idx_pmd_dist_item');
            $table->index('product_id', 'idx_pmd_dist_product');
            $table->index('project_unit_id', 'idx_pmd_dist_unit');
            $table->index(
                ['product_id', 'project_unit_id'],
                'idx_pmd_dist_product_unit'
            );

            // ========== هنا المشكلة ==========
            // بدلاً من:
            // $table->index(['project_multi_dispatch_item_id', 'project_unit_id']);
            
            // استخدم:
            $table->index(
                ['project_multi_dispatch_item_id', 'project_unit_id'],
                'idx_pmd_dist_item_unit'  // اسم قصير
            );
            // ================================

            $table->foreign('project_multi_dispatch_item_id', 'fk_pmd_dist_item')
                  ->references('id')->on('project_multi_dispatch_items')
                  ->onDelete('cascade');

            $table->foreign('product_id', 'fk_pmd_dist_product')
                  ->references('id')->on('products')
                  ->onDelete('restrict');

            $table->foreign('project_unit_id', 'fk_pmd_dist_unit')
                  ->references('id')->on('project_units')
                  ->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('project_multi_dispatch_distributions');
        Schema::dropIfExists('project_multi_dispatch_items');
        Schema::dropIfExists('project_multi_dispatches');
    }
};