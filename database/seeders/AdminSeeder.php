<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $isLocal = app()->environment(['local', 'testing']);

        $password = env('ADMIN_SEED_PASSWORD')
            ?? ($isLocal ? 'password' : Str::random(24));

        Admin::query()->updateOrCreate(
            [
                'email' => 'admin@repairshop.com',
            ],
            [
                'name' => 'Super Admin',
                'phone' => null,
                'password' => $password,
                'status' => true,
            ],
        );

        if (!$isLocal && env('ADMIN_SEED_PASSWORD') === null) {
            $this->command?->warn(
                "Generated random admin password: {$password}",
            );
        }
    }
}