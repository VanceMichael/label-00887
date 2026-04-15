<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!User::where('username', 'admin')->exists()) {
            User::create([
                'username' => 'admin',
                'email' => 'admin@example.com',
                'password' => Hash::make('admin123'),
                'is_admin' => true,
                'is_active' => true,
            ]);
        }

        if (!User::where('username', 'user1')->exists()) {
            User::create([
                'username' => 'user1',
                'email' => 'user1@example.com',
                'password' => Hash::make('123456'),
                'is_active' => true,
            ]);
        }

        if (!User::where('username', 'user2')->exists()) {
            User::create([
                'username' => 'user2',
                'email' => 'user2@example.com',
                'password' => Hash::make('123456'),
                'is_active' => true,
            ]);
        }
    }
}
