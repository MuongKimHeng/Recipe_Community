<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Remove placeholder files from earlier seed runs so they never pile up.
        Storage::disk('public')->deleteDirectory('seed');

        $this->call([
            CategorySeeder::class,
            TagSeeder::class,
            UserSeeder::class,
            RecipeSeeder::class,
            InteractionSeeder::class,
        ]);
    }
}