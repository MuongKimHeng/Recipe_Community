<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRecipeData;
use Tests\TestCase;

/**
 * Note: Laravel's fake uploads report their type from the FILE NAME. These tests prove the
 * extension, size and count rules. "PHP code renamed to .jpg" is a manual check in TESTPLAN.md.
 */
class RecipeUploadTest extends TestCase
{
    use BuildsRecipeData;
    use RefreshDatabase;

    public function test_user_can_upload_images_and_they_get_hashed_names(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $data = $this->validRecipeData([
            'images' => [$this->fakePng('first.png'), $this->fakePng('second.png')],
        ]);

        $this->actingAs($user)->post(route('recipes.store'), $data)->assertSessionHasNoErrors();

        $recipe = Recipe::query()->firstOrFail();
        $this->assertCount(2, $recipe->images);

        foreach ($recipe->images as $image) {
            Storage::disk('public')->assertExists($image->path);
            $this->assertStringStartsWith('recipes/', $image->path);
            $this->assertStringNotContainsString('first', $image->path);   // original name is not used
            $this->assertStringNotContainsString('second', $image->path);
        }
    }

    public function test_php_and_text_files_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $bad = [
            UploadedFile::fake()->createWithContent('evil.php', '<?php echo "hacked";'),
            UploadedFile::fake()->createWithContent('notes.txt', 'just some text'),
        ];

        foreach ($bad as $file) {
            $this->actingAs($user)
                ->post(route('recipes.store'), $this->validRecipeData(['images' => [$file]]))
                ->assertSessionHasErrors('images.0');
        }

        $this->assertDatabaseCount('recipes', 0);
        $this->assertDatabaseCount('recipe_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_oversized_image_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $tooBig = $this->fakePng('big.png', 3 * 1024 * 1024); // about 3 MB, limit is 2 MB

        $this->actingAs($user)
            ->post(route('recipes.store'), $this->validRecipeData(['images' => [$tooBig]]))
            ->assertSessionHasErrors(['images.0' => 'Each image must be 2 MB or smaller.']);

        $this->assertDatabaseCount('recipes', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_too_many_images_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $files = [];
        for ($i = 1; $i <= 11; $i++) {
            $files[] = $this->fakePng("photo{$i}.png");
        }

        $this->actingAs($user)
            ->post(route('recipes.store'), $this->validRecipeData(['images' => $files]))
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_images_can_be_removed_on_the_edit_page(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $recipe = Recipe::factory()->create(['user_id' => $owner->id]);

        Storage::disk('public')->put('recipes/remove-me.png', 'x');
        Storage::disk('public')->put('recipes/keep-me.png', 'x');
        $remove = RecipeImage::factory()->create(['recipe_id' => $recipe->id, 'path' => 'recipes/remove-me.png', 'position' => 1]);
        $keep = RecipeImage::factory()->create(['recipe_id' => $recipe->id, 'path' => 'recipes/keep-me.png', 'position' => 2]);

        $this->actingAs($owner)
            ->put(route('recipes.update', $recipe), $this->validRecipeData(['remove_images' => [$remove->id]]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('recipe_images', ['id' => $remove->id]);
        Storage::disk('public')->assertMissing('recipes/remove-me.png');

        $this->assertDatabaseHas('recipe_images', ['id' => $keep->id]);
        Storage::disk('public')->assertExists('recipes/keep-me.png');
    }

    public function test_removal_ignores_images_that_belong_to_other_recipes(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $mine = Recipe::factory()->create(['user_id' => $owner->id]);
        $someoneElses = Recipe::factory()->create();

        Storage::disk('public')->put('recipes/not-mine.png', 'x');
        $foreign = RecipeImage::factory()->create(['recipe_id' => $someoneElses->id, 'path' => 'recipes/not-mine.png']);

        // The owner edits THEIR recipe but tries to delete a foreign image id.
        $this->actingAs($owner)
            ->put(route('recipes.update', $mine), $this->validRecipeData(['remove_images' => [$foreign->id]]));

        $this->assertDatabaseHas('recipe_images', ['id' => $foreign->id]);
        Storage::disk('public')->assertExists('recipes/not-mine.png');
    }

    public function test_deleting_a_recipe_removes_its_files_from_disk(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $recipe = Recipe::factory()->create(['user_id' => $owner->id]);

        Storage::disk('public')->put('recipes/a.png', 'x');
        Storage::disk('public')->put('recipes/b.png', 'x');
        $a = RecipeImage::factory()->create(['recipe_id' => $recipe->id, 'path' => 'recipes/a.png']);
        RecipeImage::factory()->create(['recipe_id' => $recipe->id, 'path' => 'recipes/b.png']);

        $this->actingAs($owner)
            ->delete(route('recipes.destroy', $recipe))
            ->assertRedirect(route('recipes.index'));

        $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
        $this->assertDatabaseMissing('recipe_images', ['id' => $a->id]); // removed by the database cascade
        Storage::disk('public')->assertMissing('recipes/a.png');
        Storage::disk('public')->assertMissing('recipes/b.png');
    }
}