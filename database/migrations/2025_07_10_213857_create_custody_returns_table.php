<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustodyReturnsTable extends Migration
{
    public function up()
    {
        Schema::create('custody_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_number')->unique();
            $table->string('type', 20);
            $table->foreignId('custody_holder_id')->constrained('custody_holders')->cascadeOnDelete();
            $table->foreignId('to_holder_id')->nullable()->constrained('custody_holders')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('custody_id')->nullable()->constrained('custodies')->nullOnDelete();
            $table->foreignId('resulting_custody_id')->nullable()->constrained('custodies')->nullOnDelete();
            $table->date('movement_date');
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'movement_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('custody_movements');
    }
}
