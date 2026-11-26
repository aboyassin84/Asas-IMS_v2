<?php
// database/migrations/2026_01_07_000001_create_project_dispatches_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_dispatches', function (Blueprint $table) {
            $table->id();
            $table->string('dispatch_number')->unique(); // مثل GR-W1-2601-0001
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict');
            $table->foreignId('project_unit_id')->nullable()->constrained('project_units');
            $table->date('dispatch_date');
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->string('contractor_name')->nullable();
            $table->enum('status', ['completed', 'cancelled'])->default('completed');
            $table->timestamps();

            $table->index('warehouse_id');
            $table->index('dispatch_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_dispatches');
    }
};