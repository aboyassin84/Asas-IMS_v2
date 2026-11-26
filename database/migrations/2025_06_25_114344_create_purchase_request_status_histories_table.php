<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseRequestStatusHistoriesTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_request_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained()->onDelete('cascade');
            $table->enum('old_status', [
                'pending', 'approved', 'executing', 'partially_received', 'fully_received', 'cancelled'
            ])->nullable();
            $table->enum('new_status', [
                'pending', 'approved', 'executing', 'partially_received', 'fully_received', 'cancelled'
            ]);
            $table->foreignId('changed_by')->constrained('users')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_request_status_histories');
    }
}