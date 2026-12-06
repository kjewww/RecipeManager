<?php

namespace Tests\Feature;

use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\User;
use Tests\TestCase;

class PublicRecipePagesTest extends TestCase
{
    public function test_the_card_shows_a_plain_text_excerpt_of_the_instructions(): void
    {
        Recipe::factory()->create([
            'is_public' => true,
            'cookbook_id' => null,
            'instructions' => '<ol><li><p>Blend the <strong>shallots</strong> into a paste.</p></li></ol>',
        ]);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Blend the shallots into a paste.');
    }

    public function test_the_excerpt_is_shortened(): void
    {
        $recipe = Recipe::factory()->make(['instructions' => '<p>'.str_repeat('word ', 100).'</p>']);

        $this->assertLessThanOrEqual(143, mb_strlen($recipe->excerpt()));
        $this->assertStringEndsWith('...', $recipe->excerpt());
    }

    public function test_the_newest_recipe_is_featured_on_the_first_page_only(): void
    {
        Recipe::factory()->count(16)->create(['is_public' => true, 'cookbook_id' => null]);

        $this->get(route('recipes.index'))->assertSee(__('View recipe'));
        $this->get(route('recipes.index', ['page' => 2]))->assertDontSee(__('View recipe'));
    }

    public function test_a_guest_sees_no_edit_button(): void
    {
        $recipe = Recipe::factory()->create(['is_public' => true]);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertDontSee('/edit', false);
    }

    public function test_the_author_sees_the_edit_button(): void
    {
        $user = User::factory()->create(['admin' => false]);
        $recipe = Recipe::factory()->create(['is_public' => true, 'author_id' => $user->author_id]);

        $this->actingAs($user)
            ->get(route('recipes.show', $recipe))
            ->assertSee('/recipes/'.$recipe->getRouteKey().'/edit', false);
    }

    public function test_another_user_sees_no_edit_button_on_a_public_recipe(): void
    {
        $recipe = Recipe::factory()->create(['is_public' => true, 'cookbook_id' => null]);

        $this->actingAs(User::factory()->create(['admin' => false]))
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertDontSee('/recipes/'.$recipe->getRouteKey().'/edit', false);
    }

    public function test_a_cookbook_member_with_the_update_grant_sees_the_edit_button(): void
    {
        $member = User::factory()->create(['admin' => false]);
        $cookbook = Cookbook::factory()->create();
        $cookbook->members()->attach($member, ['can_read' => true, 'can_update' => true]);
        $recipe = Recipe::factory()->create(['cookbook_id' => $cookbook->id]);

        $this->actingAs($member)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('/recipes/'.$recipe->getRouteKey().'/edit', false);
    }

    public function test_numbered_instructions_become_steps(): void
    {
        $recipe = Recipe::factory()->make([
            'instructions' => "<ol>\n<li>Blend the paste.</li>\n<li><p>Fry it until fragrant.</p></li>\n</ol>",
        ]);

        $this->assertSame(['Blend the paste.', 'Fry it until fragrant.'], $recipe->preparationSteps());
    }

    public function test_free_text_instructions_are_kept_as_they_are(): void
    {
        $recipe = Recipe::factory()->make(['instructions' => '<p>Intro</p><ol><li>Step</li></ol>']);

        $this->assertNull($recipe->preparationSteps());
    }

    public function test_the_preparation_time_is_written_out(): void
    {
        $this->assertSame('1 h 15 min', Recipe::factory()->make(['preparation_time' => '01:15:00'])->preparationTimeLabel());
        $this->assertSame('4 h', Recipe::factory()->make(['preparation_time' => '04:00:00'])->preparationTimeLabel());
        $this->assertSame('30 min', Recipe::factory()->make(['preparation_time' => '00:30:00'])->preparationTimeLabel());
        $this->assertNull(Recipe::factory()->make(['preparation_time' => null])->preparationTimeLabel());
    }
}
