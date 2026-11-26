<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustodyHoldersTable extends Migration
{
    public function up()
    {
        Schema::create('custody_holders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['employee', 'contractor']);
            $table->string('identifier', 50)->unique();
            $table->string('phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('custody_holders');
    }
}
