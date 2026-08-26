<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Super Admin',
                'username' => 'admin',
                'password' => Hash::make('Admin@123'),
                'email' => 'admin@signdb.local',
                'phone' => '+8801700000000',
                'photo' => null,
                'role' => Admin::ROLE_SUPER_ADMIN,
            ]
        );
    }
}
