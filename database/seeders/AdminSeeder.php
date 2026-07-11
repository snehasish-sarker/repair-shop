<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::query()->updateOrCreate(
            [
                'email' => 'admin@repairshop.com',
            ],
            [
                'name' => 'Super Admin',
                'phone' => null,
                'password' => 'password',
                'status' => true,
            ],
        );
    }
}