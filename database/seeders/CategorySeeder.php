<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Electrical' => 2,
            'Plumbing' => 4,
            'Carpentry' => 48,
            'Network/IT' => 12,
        ];

        foreach ($categories as $name => $slaHours) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sla_hours' => $slaHours],
            );
        }
    }
}
