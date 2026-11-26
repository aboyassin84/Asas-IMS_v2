<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustodyReturnItemsTable extends Migration
{
    public function up()
    {
        Schema::create('custody_movement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custody_movement_id')->constrained('custody_movements')->cascadeOnDelete();
            $table->foreignId('custody_item_id')->constrained('custody_items')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('project_unit_id')->constrained('project_units')->cascadeOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 3)->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('custody_movement_items');
    }
}
