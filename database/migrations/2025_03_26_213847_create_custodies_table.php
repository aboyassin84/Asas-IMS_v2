<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('custodies')) {
            return;
        }

        Schema::create('custodies', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('custody_number')->unique();
            $table->foreignId('custody_holder_id')->constrained('custody_holders')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->unsignedBigInteger('project_unit_id');
            $table->date('custody_date');
            $table->string('origin', 20)->default('issue');
            $table->string('status', 20)->default('open');
            $table->unsignedBigInteger('source_movement_id')->nullable();
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['custody_holder_id', 'status']);
            $table->index('origin');
        });
    }

    public function down()
    {
        Schema::dropIfExists('custodies');
    }
};
