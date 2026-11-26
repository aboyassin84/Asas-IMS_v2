<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable(); // المستخدم الذي أنشأ الفئة
            $table->unsignedBigInteger('deleted_by')->nullable(); // المستخدم الذي حذف الفئة
            $table->timestamps();
            $table->softDeletes(); // دعم الحذف الناعم

            // مفاتيح خارجية اختيارية
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('deleted_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('categories');
    }
};