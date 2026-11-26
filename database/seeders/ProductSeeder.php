<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Category;
use Carbon\Carbon;

class ProductSeeder extends Seeder
{
    public function run()
    {
        // تعبئة جدول المخازن
        $warehouses = [
            ['id' => 1, 'name' => 'المخزن الرئيسي', 'description' => '', 'created_at' => Carbon::parse('2025-03-07 14:25:25'), 'updated_at' => Carbon::parse('2025-03-07 14:25:25')],
        ];

        foreach ($warehouses as $data) {
            Warehouse::updateOrCreate(['id' => $data['id']], $data);
        }
    }
}