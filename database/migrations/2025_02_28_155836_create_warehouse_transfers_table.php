<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('warehouse_transfers')) {
            return;
        }

        Schema::create('warehouse_transfers', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();

            $table->unsignedBigInteger('from_warehouse_id');
            $table->unsignedBigInteger('to_warehouse_id');
            $table->unsignedBigInteger('from_project_unit_id')->nullable();
            $table->unsignedBigInteger('to_project_unit_id')->nullable();

            $table->date('transfer_date');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('invoice_number')->unique();
            $table->enum('status', ['pending', 'in_transit', 'completed'])->default('pending');
            $table->string('driver_id')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_num')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('received_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('from_warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('to_warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_transfers');
    }
};
