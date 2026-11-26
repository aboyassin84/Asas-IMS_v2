<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustodyItemsTable extends Migration
{
    public function up()
    {
        Schema::create('custody_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custody_id')->constrained('custodies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('project_unit_id')->constrained('project_units')->cascadeOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 3)->default(0);
            $table->decimal('returned_qty', 15, 3)->default(0);
            $table->decimal('damaged_qty', 15, 3)->default(0);
            $table->decimal('transferred_qty', 15, 3)->default(0);
            $table->date('expected_return_date');
            $table->timestamps();

            $table->index(['product_id', 'project_unit_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('custody_items');
    }
}
