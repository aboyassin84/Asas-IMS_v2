<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // الجدول يُنشأ في 2025_03_01. هذا الملف يبقى حتى لا يُعاد تشغيل نسخة قديمة مكررة.
    }

    public function down(): void
    {
        //
    }
};
