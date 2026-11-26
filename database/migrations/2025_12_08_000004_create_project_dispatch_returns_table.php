<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_dispatch_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('project_dispatch_id')->nullable()->constrained('project_dispatches')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('project_unit_id')->nullable()->constrained('project_units')->nullOnDelete();
            $table->date('return_date');
            $table->text('return_reason')->nullable();
            $table->unsignedInteger('total_items')->default(0);
            $table->decimal('total_quantity', 15, 3)->default(0);
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->boolean('is_direct_return')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->string('status')->default('completed');
            $table->timestamps();
        });

        Schema::create('project_dispatch_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_dispatch_return_id')->constrained('project_dispatch_returns')->cascadeOnDelete();
            $table->foreignId('project_dispatch_item_id')->nullable()->constrained('project_dispatch_items')->nullOnDelete();
            $table->foreignId('project_unit_id')->nullable()->constrained('project_units')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity_returned', 15, 3);
            $table->decimal('unit_cost', 15, 3)->nullable();
            $table->decimal('total_cost', 15, 3)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_dispatch_return_items');
        Schema::dropIfExists('project_dispatch_returns');
    }
};
