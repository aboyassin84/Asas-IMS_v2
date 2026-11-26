<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->decimal('total_additional_costs', 15, 3)->default(0);
            $table->decimal('total_discounts', 15, 3)->default(0);
            $table->decimal('net_amount_lyd', 15, 3)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->dropColumn(['total_additional_costs', 'total_discounts', 'net_amount_lyd']);
        });
    }
};
