<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectUnitsTable extends Migration
{
    public function up()
    {
        Schema::create('project_units', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->string('unit_name', 255);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // إضافة قيود المفاتيح الأجنبية
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->onDelete('cascade'); // حذف الوحدات إذا حُذف المخزن
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
            $table->foreign('deleted_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('project_units', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['deleted_by']);
        });
        Schema::dropIfExists('project_units');
    }
}