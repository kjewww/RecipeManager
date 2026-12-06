<?php

namespace Tests\Feature;

use App\Filament\Resources\Recipes\Pages\EditRecipe;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RecipePhotoRemovalTest extends TestCase
{
    private function recipeWithTwoPhotos(User $user): Recipe
    {
        Storage::fake('recipes');

        $recipe = Recipe::factory()->create(['author_id' => $user->author_id]);

        Storage::disk('recipes')->put($recipe->getKey().'/keep.jpg', 'binary');
        Storage::disk('recipes')->put($recipe->getKey().'/drop.jpg', 'binary');

        $recipe->photos = ['keep.jpg', 'drop.jpg'];
        $recipe->save();

        return $recipe;
    }

    public function test_a_removed_photo_is_deleted_after_saving(): void
    {
        $user = User::factory()->admin()->create();
        $recipe = $this->recipeWithTwoPhotos($user);
        $this->actingAs($user);

        Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
            ->fillForm(['photos' => [$recipe->getKey().'/keep.jpg']])
            ->call('save')
            ->assertHasNoFormErrors();

        Storage::disk('recipes')->assertExists($recipe->getKey().'/keep.jpg');
        Storage::disk('recipes')->assertMissing($recipe->getKey().'/drop.jpg');
        $this->assertSame(['keep.jpg'], $recipe->fresh()?->photos->map->name()->all());
    }

    public function test_a_failed_save_keeps_every_photo(): void
    {
        $user = User::factory()->admin()->create();
        $recipe = $this->recipeWithTwoPhotos($user);
        $this->actingAs($user);

        Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
            ->fillForm([
                'name' => '',
                'photos' => [$recipe->getKey().'/keep.jpg'],
            ])
            ->call('save')
            ->assertHasFormErrors(['name']);

        Storage::disk('recipes')->assertExists($recipe->getKey().'/keep.jpg');
        Storage::disk('recipes')->assertExists($recipe->getKey().'/drop.jpg');
    }
}
