<?php

namespace Tests\Feature;

use App\Enums\Complexity;
use App\Models\Category;
use App\Models\Recipe;
use Tests\TestCase;

class RecipeListFilterTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function publicRecipe(array $attributes): Recipe
    {
        return Recipe::factory()->create([
            'is_public' => true,
            'cookbook_id' => null,
            ...$attributes,
        ]);
    }

    public function test_the_complexity_filter_keeps_only_matching_recipes(): void
    {
        $this->publicRecipe(['name' => 'Easy one', 'complexity' => Complexity::Simple]);
        $this->publicRecipe(['name' => 'Hard one', 'complexity' => Complexity::Difficult]);

        $this->get(route('recipes.index', ['complexity' => 'difficult']))
            ->assertOk()
            ->assertSee('Hard one')
            ->assertDontSee('Easy one');
    }

    public function test_an_unknown_complexity_is_ignored(): void
    {
        $this->publicRecipe(['name' => 'Easy one', 'complexity' => Complexity::Simple]);
        $this->publicRecipe(['name' => 'Hard one', 'complexity' => Complexity::Difficult]);

        $this->get(route('recipes.index', ['complexity' => 'impossible']))
            ->assertOk()
            ->assertSee('Easy one')
            ->assertSee('Hard one');
    }

    public function test_an_unknown_sort_falls_back_to_newest_first(): void
    {
        $this->publicRecipe(['name' => 'Older recipe', 'created_at' => now()->subDay()]);
        $this->publicRecipe(['name' => 'Newer recipe', 'created_at' => now()]);

        $this->get(route('recipes.index', ['sort' => 'id; drop table recipes']))
            ->assertOk()
            ->assertSeeInOrder(['Newer recipe', 'Older recipe']);
    }

    public function test_the_quick_filter_keeps_recipes_up_to_thirty_minutes(): void
    {
        $this->publicRecipe(['name' => 'Fast dish', 'preparation_time' => '00:20:00']);
        $this->publicRecipe(['name' => 'Slow dish', 'preparation_time' => '02:00:00']);

        $this->get(route('recipes.index', ['quick' => 1]))
            ->assertOk()
            ->assertSee('Fast dish')
            ->assertDontSee('Slow dish');
    }

    public function test_the_category_filter_keeps_only_that_category(): void
    {
        $soups = Category::factory()->create();
        $cakes = Category::factory()->create();
        $this->publicRecipe(['name' => 'Tomato soup', 'category_id' => $soups->id]);
        $this->publicRecipe(['name' => 'Cheese cake', 'category_id' => $cakes->id]);

        $this->get(route('recipes.index', ['category' => $soups->id]))
            ->assertOk()
            ->assertSee('Tomato soup')
            ->assertDontSee('Cheese cake');
    }

    public function test_the_pagination_shows_a_window_around_the_current_page(): void
    {
        $category = Category::factory()->create();
        Recipe::factory()->count(106)->create([
            'is_public' => true,
            'cookbook_id' => null,
            'category_id' => $category->id,
        ]);

        // 106 recipes at 15 per page are 8 pages: 1 2 3 … 8 on the first page.
        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('page=3', escape: false)
            ->assertDontSee('page=4', escape: false)
            ->assertSee('page=8', escape: false)
            ->assertSee('…');
    }

    public function test_a_page_beyond_the_last_one_still_renders(): void
    {
        $this->publicRecipe(['name' => 'Only recipe']);

        $this->get(route('recipes.index', ['page' => 99]))->assertOk();
    }
}
