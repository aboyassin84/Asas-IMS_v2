<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'aboyassin.coding@gmail.com'],
            [
                'name' => 'الادمن',
                'password' => Hash::make('password'),
                'status' => 'active',
                'role' => 'admin',
            ]
        );

        $user->permissions()->sync(Permission::pluck('id'));

        $warehouse = \App\Models\Warehouse::firstOrCreate(
            ['name' => 'المخزن الرئيسي'],
            [
                'description' => 'مخزن تجريبي لشركة أساس',
                'created_by' => $user->id,
            ]
        );
        $user->warehouses()->syncWithoutDetaching([$warehouse->id]);
    }
}
