<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Lost ID or Meal Card',
                'slug' => 'lost-id-meal-card',
                'description' => 'Lost, damaged, or blocked BiT student ID, library card, or dining meal card.',
                'icon' => 'id-card',
                'default_sensitive' => false,
                'sort_order' => 1,
            ],
            [
                'name' => 'Dormitory or Dining Issue',
                'slug' => 'dorm-dining',
                'description' => 'Room allocation, bedding, cafeteria food quality, meal schedule, or sanitation.',
                'icon' => 'home',
                'default_sensitive' => false,
                'sort_order' => 2,
            ],
            [
                'name' => 'Maintenance & Campus Facilities',
                'slug' => 'maintenance-facilities',
                'description' => 'Electrical, plumbing, classroom seating, lab equipment, water, or Wi-Fi issues.',
                'icon' => 'wrench',
                'default_sensitive' => false,
                'sort_order' => 3,
            ],
            [
                'name' => 'Academic Disagreement',
                'slug' => 'academic-disagreement',
                'description' => 'Grade review concern, exam scheduling, lab access, or instructor/advisor dispute.',
                'icon' => 'book',
                'default_sensitive' => false,
                'sort_order' => 4,
            ],
            [
                'name' => 'Safety, Harassment or Sensitive Concern',
                'slug' => 'safety-sensitive',
                'description' => 'Harassment, threats, retaliation, or personal safety concerns (restricted visibility).',
                'icon' => 'shield',
                'default_sensitive' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Other / I’m not sure',
                'slug' => 'other-unsure',
                'description' => 'Anything else on campus—describe what happened and the Union will guide it.',
                'icon' => 'help',
                'default_sensitive' => false,
                'sort_order' => 6,
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                array_merge($category, ['is_active' => true]),
            );
        }
    }
}
