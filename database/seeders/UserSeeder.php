<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        User::factory()->create([
            'name' => 'Demo User',
            'email' => 'user@example.com',
        ]);

        foreach (['Sophea', 'Dara', 'Srey Neang', 'Vanna', 'Bopha', 'Chenda', 'Rithy', 'Kunthea'] as $name) {
            User::factory()->create(['name' => $name]);
}
    }
}