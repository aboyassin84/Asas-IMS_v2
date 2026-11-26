<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ⭐ جدول المصاريف (مبسط)
        Schema::create('receipt_additional_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            
            // ⭐ الأساسيات فقط
            $table->enum('type', ['shipping', 'installation', 'manufacturing', 'insurance', 'other'])
                  ->comment('نوع المصروف');
            
            $table->string('name')->comment('اسم المصروف (مثل: نقل من طرابلس)');
            $table->decimal('amount_lyd', 15, 3)->comment('المبلغ بالدينار فقط');
            
            // ⭐ معلومات إضافية خفيفة
            $table->text('notes')->nullable();
            $table->date('cost_date')->nullable()->comment('تاريخ المصروف إن وجد');
            
            $table->timestamps();
            
            // ⭐ فهرس للاستعلامات السريعة
            $table->index(['goods_receipt_id', 'type']);
        });

        // ⭐ جدول الخصومات (مبسط)
        Schema::create('receipt_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            
            // ⭐ الأساسيات فقط
            $table->enum('type', ['fixed', 'percentage'])
                  ->default('fixed')
                  ->comment('fixed = مبلغ ثابت, percentage = نسبة');
            
            $table->decimal('value', 15, 3)->comment('قيمة الخصم');
            $table->decimal('amount_lyd', 15, 3)->comment('مبلغ الخصم بالدينار');
            
            // ⭐ سبب بسيط
            $table->string('reason', 100)->nullable()->comment('سبب الخصم');
            
            $table->timestamps();
            
            // ⭐ فهرس
            $table->index(['goods_receipt_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_discounts');
        Schema::dropIfExists('receipt_additional_costs');
    }
};