<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuotationsTable extends Migration
{
    public function up()
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_number')->unique();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->onDelete('cascade');
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->json('notes')->nullable(); // الملاحظات المتعددة
            $table->enum('status', ['partial', 'fully_distributed','complete'])->default('partial');
            $table->enum('type', ['single', 'multi'])->default('single');
            $table->foreignId('created_by')->constrained('users');
            $table->enum('comparison_status', ['open', 'closed'])->default('open')
                  ->comment('حالة المقارنة: open = مفتوح للإضافة, closed = تم الإغلاق');
            $table->timestamps();
            
            $table->index('quotation_number');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('quotations');
    }
}