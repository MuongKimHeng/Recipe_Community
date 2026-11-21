<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Vegan', 'Vegetarian', 'Gluten-Free', 'Dairy-Free', 'High-Protein', 'Low-Carb', 'Nut-Free', 'Quick'];

        foreach ($names as $name) {
            Tag::query()->create([
                'name' => $name,
                'slug' => Str::slug($name),
            ]);
        }
    }
}