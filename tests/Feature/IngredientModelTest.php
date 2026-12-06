<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\Ingredient;
use App\Models\IngredientGroup;
use App\Models\Recipe;
use Tests\TestCase;

class IngredientModelTest extends TestCase
{
    private function ingredient(Recipe $recipe, ?IngredientGroup $group = null, int $position = 1): Ingredient
    {
        return Ingredient::factory()->create([
            'recipe_id' => $recipe->id,
            'ingredient_group_id' => $group?->id,
            'position' => $position,
        ]);
    }

    public function test_sync_creates_updates_and_removes_alternatives_with_sequential_positions(): void
    {
        $recipe = Recipe::factory()->create();
        $parent = $this->ingredient($recipe);
        $kept = $parent->ingredients()->create(['food_id' => Food::factory()->create()->id, 'position' => 5]);
        $removed = $parent->ingredients()->create(['food_id' => Food::factory()->create()->id, 'position' => 6]);
        $newFood = Food::factory()->create();

        $parent->syncAlternatives([
            ['id' => $kept->id, 'food_id' => $kept->food_id, 'amount' => 2],
            ['food_id' => $newFood->id],
            ['food_id' => null],
        ]);

        $alternatives = $parent->ingredients()->get();

        $this->assertCount(2, $alternatives);
        $this->assertSame([$kept->id, $alternatives[1]->id], $alternatives->pluck('id')->all());
        $this->assertSame([1, 2], $alternatives->pluck('position')->all());
        $this->assertEquals(2, $alternatives[0]->amount);
        $this->assertSame($newFood->id, $alternatives[1]->food_id);
        $this->assertSoftDeleted($removed);
    }

    public function test_sync_with_no_rows_removes_every_alternative(): void
    {
        $parent = $this->ingredient(Recipe::factory()->create());
        $alternative = $parent->ingredients()->create(['food_id' => Food::factory()->create()->id, 'position' => 1]);

        $parent->syncAlternatives([]);

        $this->assertSoftDeleted($alternative);
    }

    public function test_move_appends_to_the_target_group_and_takes_alternatives_along(): void
    {
        $recipe = Recipe::factory()->create();
        $group = IngredientGroup::factory()->create(['recipe_id' => $recipe->id]);
        $this->ingredient($recipe, $group, 1);
        $this->ingredient($recipe, $group, 4);
        $moving = $this->ingredient($recipe);
        $alternative = $moving->ingredients()->create(['food_id' => Food::factory()->create()->id, 'position' => 1]);

        $this->assertTrue($moving->moveToGroup($group->id));

        $moving->refresh();
        $this->assertSame($group->id, $moving->ingredient_group_id);
        $this->assertSame(5, $moving->position);
        $this->assertSame($group->id, $alternative->fresh()?->ingredient_group_id);
    }

    public function test_move_refuses_a_group_of_another_recipe(): void
    {
        $recipe = Recipe::factory()->create();
        $foreignGroup = IngredientGroup::factory()->create();
        $ingredient = $this->ingredient($recipe);

        $this->assertFalse($ingredient->moveToGroup($foreignGroup->id));
        $this->assertNull($ingredient->fresh()?->ingredient_group_id);
    }

    public function test_next_position_counts_only_top_level_ingredients_of_the_group(): void
    {
        $recipe = Recipe::factory()->create();
        $parent = $this->ingredient($recipe, null, 3);
        $parent->ingredients()->create(['food_id' => Food::factory()->create()->id, 'position' => 9]);

        $this->assertSame(4, $recipe->nextIngredientPosition(null));
    }
}
