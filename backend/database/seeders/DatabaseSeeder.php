<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'worker@eptw.local'],
            [
                'name' => 'Budi Worker',
                'role' => 'worker',
                'password' => Hash::make('password123'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'safety@eptw.local'],
            [
                'name' => 'Sari Safety Officer',
                'role' => 'safety_officer',
                'password' => Hash::make('password123'),
            ]
        );
        User::updateOrCreate(
            ['email' => 'admin@eptw.local'],
            [
                'name' => 'Admin HSE',
                'role' => 'admin',
                'password' => Hash::make('password123'),
            ]
        );
    }
}   