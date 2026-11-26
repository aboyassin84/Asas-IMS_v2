<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_unit_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('from_project_unit_id')->constrained('project_units')->onDelete('cascade');
            $table->decimal('quantity', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_unit_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained('project_unit_transfers')->onDelete('cascade');
            $table->foreignId('warehouse_transfer_id')->nullable()->constrained('warehouse_transfers')->nullOnDelete();
            $table->foreignId('to_project_unit_id')->constrained('project_units')->onDelete('cascade');
            $table->decimal('quantity', 15, 3)->default(0);
            $table->timestamps();
            $table->unique(['transfer_id', 'to_project_unit_id'], 'unique_transfer_to_unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_unit_transfer_items');
        Schema::dropIfExists('project_unit_transfers');
    }
};
