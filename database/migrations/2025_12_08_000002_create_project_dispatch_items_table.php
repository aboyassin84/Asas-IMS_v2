<?php
// database/migrations/2026_01_07_000002_create_project_dispatch_items_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_dispatch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_dispatch_id')->constrained('project_dispatches')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict');
            $table->decimal('quantity_dispatched', 15, 3)->default(0);
            $table->decimal('unit_cost', 15, 3)->nullable(); // سعر التكلفة وقت الصرف
            $table->decimal('total_cost', 15, 3)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['project_dispatch_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_dispatch_items');
    }
};