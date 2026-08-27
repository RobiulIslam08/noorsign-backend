<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('ADMIN_PASSWORD', '');

        if ($password === '') {
            if (app()->environment('production')) {
                $this->command?->warn('ADMIN_PASSWORD is not set; skipping default admin seed in production.');

                return;
            }

            $password = 'Admin@123';
        }

        Admin::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Super Admin',
                'username' => 'admin',
                'password' => Hash::make($password),
                'email' => 'admin@signdb.local',
                'phone' => '+8801700000000',
                'photo' => null,
                'role' => Admin::ROLE_SUPER_ADMIN,
            ]
        );
    }
}
