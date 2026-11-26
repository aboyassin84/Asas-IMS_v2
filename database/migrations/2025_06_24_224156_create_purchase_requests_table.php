<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->string('reference_number')->nullable(); // رقم المراسلة
            
            $table->date('request_date');
            $table->foreignId('warehouse_id')->constrained()->onDelete('cascade');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');

            // الموظف المسؤول عن المشتريات
            $table->string('purchasing_officer')->nullable();

            // مراحل الطلب الجديدة
            $table->enum('status', [
                'pending',              // قيد المراجعة
                'approved',             // معتمد
                'executing',            // تحت التنفيذ
                 'receiving',      // تحت الاستلام (جديد)
                'partially_received',   // مستلم جزئي
                'fully_received',       // مستلم كامل
                'cancelled'             // ملغي
            ])->default('pending');
            
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approval_date')->nullable();
            
            // أعمدة احتياطية للمستقبل
            $table->string('reserved_column_1')->nullable();
            $table->text('reserved_column_2')->nullable();
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_requests');
    }
}