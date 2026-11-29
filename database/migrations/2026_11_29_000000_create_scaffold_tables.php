<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('scaffolds')) {
            Schema::create('scaffolds', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->enum('category', ['scaffold', 'other'])->default('scaffold');
                $table->string('name');
                $table->decimal('length', 10, 2)->nullable();
                $table->decimal('width', 10, 2)->nullable();
                $table->decimal('height', 10, 2)->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('جيد');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('scaffold_balances')) {
            Schema::create('scaffold_balances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scaffold_id')->constrained('scaffolds')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->integer('quantity')->default(0);
                $table->timestamps();
                $table->unique(['scaffold_id', 'warehouse_id']);
            });
        }

        if (!Schema::hasTable('scaffold_movements')) {
            Schema::create('scaffold_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scaffold_id')->constrained('scaffolds')->cascadeOnDelete();
                $table->foreignId('from_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
                $table->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
                $table->enum('movement_type', ['in', 'out', 'transfer', 'adjust']);
                $table->integer('quantity');
                $table->integer('balance_before');
                $table->integer('balance_after');
                $table->text('reason')->nullable();
                $table->string('receiver_name')->nullable();
                $table->date('movement_date');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('assembly_boms')) {
            Schema::create('assembly_boms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_scaffold_id')->constrained('scaffolds')->cascadeOnDelete();
                $table->foreignId('component_scaffold_id')->constrained('scaffolds')->cascadeOnDelete();
                $table->integer('quantity')->default(1);
                $table->timestamps();
                $table->unique(['parent_scaffold_id', 'component_scaffold_id'], 'unique_parent_component');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assembly_boms');
        Schema::dropIfExists('scaffold_movements');
        Schema::dropIfExists('scaffold_balances');
        Schema::dropIfExists('scaffolds');
    }
};
