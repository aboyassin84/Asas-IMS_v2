<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('transfer_requests', function (Blueprint $table) {
        $table->id();
        $table->string('request_number')->unique(); // مثال: TR-20250405-001
        $table->foreignId('from_warehouse_id')->constrained('warehouses');
        $table->foreignId('to_warehouse_id')->constrained('warehouses');
        $table->date('request_date');
        $table->enum('status', ['pending', 'approved'])->default('pending');
        $table->foreignId('created_by')->constrained('users');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfer_requests');
    }
};
