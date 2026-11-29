<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_the_required_demo_data(): void
    {
        Storage::fake('public'); // placeholder images go to a temporary fake disk

        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(6, Category::query()->count());
        $this->assertGreaterThanOrEqual(6, Tag::query()->count());
        $this->assertGreaterThanOrEqual(10, User::query()->count());
        $this->assertGreaterThanOrEqual(20, Recipe::query()->count());

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('password', $admin->password));

        $demo = User::query()->where('email', 'user@example.com')->firstOrFail();
        $this->assertFalse($demo->isAdmin());

        // Every seeded recipe is complete.
        $this->assertSame(0, Recipe::query()->doesntHave('ingredients')->count());
        $this->assertSame(0, Recipe::query()->doesntHave('steps')->count());
        $this->assertSame(0, Recipe::query()->doesntHave('images')->count());
        $this->assertSame(0, Recipe::query()->doesntHave('tags')->count());
    }
}