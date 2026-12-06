<?php

namespace Tests\Feature;

use App\Enums\Complexity;
use App\Filament\Widgets\LatestRecipes;
use App\Filament\Widgets\RecipeStats;
use App\Models\Cookbook;
use App\Models\CookbookInvitation;
use App\Models\Recipe;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    public function test_the_dashboard_welcomes_the_user(): void
    {
        $user = User::factory()->create(['admin' => false]);
        $user->author()->update(['name' => 'Ratna']);
        $user->refresh();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee(__('Welcome, :name', ['name' => 'Ratna']))
            ->assertSee(__('Import recipe'))
            ->assertSee(__('New recipe'))
            ->assertDontSee('filament-info-widget', false);
    }

    public function test_the_stats_count_only_what_the_user_can_open(): void
    {
        $user = User::factory()->create(['admin' => false]);
        $cookbook = Cookbook::factory()->create(['author_id' => $user->author_id]);
        Recipe::factory()->count(2)->create(['author_id' => $user->author_id, 'cookbook_id' => null]);
        Recipe::factory()->create(['is_public' => true]);
        Cookbook::factory()->create();
        CookbookInvitation::factory()->create(['cookbook_id' => $cookbook->id]);
        CookbookInvitation::factory()->expired()->create(['cookbook_id' => $cookbook->id]);
        CookbookInvitation::factory()->create();

        $this->actingAs($user);

        $this->assertSame(
            ['recipes' => 2, 'cookbooks' => 1, 'invitations' => 1],
            (new RecipeStats)->stats(),
        );
    }

    public function test_the_latest_recipes_show_the_five_newest_of_the_user(): void
    {
        $user = User::factory()->create(['admin' => false]);
        $recipes = collect(range(1, 6))->map(fn (int $day) => Recipe::factory()->create([
            'author_id' => $user->author_id,
            'cookbook_id' => null,
            'created_at' => now()->subDays(10 - $day),
        ]));
        $foreign = Recipe::factory()->create(['is_public' => true]);

        $this->actingAs($user);

        Livewire::test(LatestRecipes::class)
            ->assertCanSeeTableRecords($recipes->slice(1))
            ->assertCanNotSeeTableRecords([$recipes->first(), $foreign]);
    }

    public function test_complexity_badges_use_the_figma_colours(): void
    {
        $this->assertSame('butter', Complexity::Simple->getColor());
        $this->assertSame('cobalt', Complexity::Normal->getColor());
        $this->assertSame('ink', Complexity::Difficult->getColor());
        $this->assertSame(__('Normal'), Complexity::Normal->getLabel());
    }

    public function test_the_auth_pages_show_the_photo_panel(): void
    {
        foreach (['/admin/login', '/admin/register', '/admin/password-reset/request'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('rm-auth-photo', false);
        }
    }
}
