<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Breakfast', 'Lunch', 'Dinner', 'Dessert', 'Snacks', 'Soups & Salads', 'Drinks'];

        foreach ($names as $name) {
            Category::query()->create([
                'name' => $name,
                'slug' => Str::slug($name),
            ]);
        }
    }
}