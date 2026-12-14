<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password');
        
        User::query()->updateOrCreate(
            ['email' => 'sdmk@dinkes.test'],
            [ 
                'name' => 'Sari Wulandari, S.KM',
                'password' => $password,
                'role' => UserRole::HR_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
