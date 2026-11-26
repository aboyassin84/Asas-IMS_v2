<?php
// database/migrations/2026_01_01_000001_create_product_histories_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('field_name'); // اسم الحقل المتغير
            $table->text('old_value')->nullable(); // القيمة القديمة
            $table->text('new_value')->nullable(); // القيمة الجديدة
            $table->string('action_type'); // update, create, delete
            $table->text('note')->nullable(); // ملاحظة إضافية
            $table->timestamps();
            
            // فهرس للبحث السريع
            $table->index(['product_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_histories');
    }
};