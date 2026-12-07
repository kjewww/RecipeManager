<?php

namespace Tests\Feature;

use App\Filament\Resources\Recipes\Pages\ListRecipes;
use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRecipeSortingTest extends TestCase
{
    /**
     * Sorting by the cookbook name used to build a subquery that carried the
     * Cookbook model's `author_name` aggregate, which databases reject inside
     * ORDER BY ("Operand should contain 1 column(s)").
     */
    public function test_the_recipe_list_can_be_sorted_by_cookbook_name(): void
    {
        [$earlier, $later] = $this->twoRecipesInDifferentCookbooks();

        Livewire::test(ListRecipes::class)
            ->call('sortTable', 'cookbook.name')
            ->assertSeeHtmlInOrder([$earlier->name, $later->name]);
    }

    public function test_the_recipe_list_can_be_sorted_by_cookbook_name_descending(): void
    {
        [$earlier, $later] = $this->twoRecipesInDifferentCookbooks();

        Livewire::test(ListRecipes::class)
            ->call('sortTable', 'cookbook.name', 'desc')
            ->assertSeeHtmlInOrder([$later->name, $earlier->name]);
    }

    /**
     * "Apple club" sorts before "Zucchini club", so the first returned recipe is
     * the one in the alphabetically first cookbook.
     *
     * @return array{0: Recipe, 1: Recipe}
     */
    private function twoRecipesInDifferentCookbooks(): array
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user);

        $zucchini = Cookbook::factory()->create([
            'name' => 'Zucchini club',
            'author_id' => $user->author_id,
        ]);
        $apple = Cookbook::factory()->create([
            'name' => 'Apple club',
            'author_id' => $user->author_id,
        ]);

        return [
            Recipe::factory()->create([
                'name' => 'Earlier recipe',
                'cookbook_id' => $apple->id,
                'author_id' => $user->author_id,
            ]),
            Recipe::factory()->create([
                'name' => 'Later recipe',
                'cookbook_id' => $zucchini->id,
                'author_id' => $user->author_id,
            ]),
        ];
    }
}
