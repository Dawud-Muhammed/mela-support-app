<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            User::firstOrCreate(
                ['email' => 'admin@bit.edu.et'],
                [
                    'name' => 'Dr. Facility Manager',
                    'password' => 'password',
                    'role' => 'admin',
                    'is_banned' => false,
                    'campus_role' => 'admin_staff',
                ],
            );
        }

        $this->call(CategorySeeder::class);
    }
}
