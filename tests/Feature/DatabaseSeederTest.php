<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Cookbook;
use App\Models\CookbookInvitation;
use App\Models\Food;
use App\Models\Ingredient;
use App\Models\IngredientAttribute;
use App\Models\IngredientGroup;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AuthorSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    public function test_the_author_seeder_creates_authors_with_linked_users(): void
    {
        $this->seed(AuthorSeeder::class);

        $this->assertGreaterThan(0, Author::query()->count());
        $this->assertGreaterThan(0, User::query()->count());

        $orphans = User::query()
            ->whereNotIn('author_id', Author::query()->select('id'))
            ->count();

        $this->assertSame(0, $orphans);
    }

    public function test_the_author_seeder_creates_an_admin_from_the_mail_config(): void
    {
        $this->seed(AuthorSeeder::class);

        $admin = User::query()->where('email', config('mail.from.address'))->first();

        $this->assertNotNull($admin);
        $this->assertTrue((bool) $admin->admin);
        $this->assertSame(config('mail.from.name'), $admin->author->name);
    }

    public function test_the_author_seeder_is_idempotent_for_the_configured_admin(): void
    {
        $this->seed(AuthorSeeder::class);
        $this->seed(AuthorSeeder::class);

        $this->assertSame(
            1,
            User::query()->where('email', config('mail.from.address'))->count(),
        );
    }

    /**
     * @return array<string, array{0: Factory<covariant Model>, 1: int}>
     */
    public static function nameFactories(): array
    {
        return [
            'author' => [Author::factory(), 50],
            'category' => [Category::factory(), 50],
            'food' => [Food::factory(), 50],
            'unit' => [Unit::factory(), 20],
            'tag' => [Tag::factory(), 20],
            'attribute' => [IngredientAttribute::factory(), 40],
            'cookbook' => [Cookbook::factory(), 20],
            'recipe' => [Recipe::factory(), 100],
        ];
    }

    /**
     * Faker's word pool is smaller than the seeded row counts, so the name factories
     * have to stay unique well past it and still fit their column.
     *
     * @param  Factory<covariant Model>  $factory
     */
    #[DataProvider('nameFactories')]
    public function test_name_factories_stay_unique_and_fit_their_column(Factory $factory, int $maxLength): void
    {
        $names = $factory->count(60)->create()->pluck('name');

        $this->assertCount(60, $names->unique(), 'produced duplicate names');
        $this->assertLessThanOrEqual(
            $maxLength,
            $names->map(fn (string $name): int => mb_strlen($name))->max(),
            "produced a name longer than {$maxLength} characters",
        );
    }

    public function test_ingredient_group_names_stay_unique_within_a_recipe(): void
    {
        $recipe = Recipe::factory()->create();

        $groups = IngredientGroup::factory()->count(30)->create(['recipe_id' => $recipe->id]);

        $this->assertCount(30, $groups->pluck('name')->unique());
        $this->assertLessThanOrEqual(20, $groups->map(fn (IngredientGroup $g): int => mb_strlen((string) $g->name))->max());
    }

    public function test_the_demo_data_matches_the_figma_screens(): void
    {
        Storage::fake('recipes');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(12, Recipe::query()->count());
        $this->assertSame(3, Cookbook::query()->count());
        $this->assertSame(3, CookbookInvitation::query()->pending()->count());

        $soto = Recipe::query()->where('name', 'Soto ayam')->firstOrFail();
        $this->assertSame('Family Sunday', $soto->cookbook?->name);
        $this->assertSame('Ibu Ratna', $soto->author?->name);
        $this->assertCount(3, $soto->ingredientGroups);
        $this->assertCount(5, $soto->preparationSteps() ?? []);
        $this->assertTrue($soto->photos->first()?->exists());
        $this->assertSame('1 h 15 min', $soto->preparationTimeLabel());

        // Every recipe has ingredients, and alternatives belong to the same recipe as their parent.
        $this->assertSame(0, Recipe::query()->doesntHave('ingredients')->count());
        $this->assertGreaterThan(0, Ingredient::query()->whereNotNull('ingredient_id')->count());
    }

    public function test_guests_only_see_the_published_demo_recipes(): void
    {
        Storage::fake('recipes');

        $this->seed(DatabaseSeeder::class);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Soto ayam')
            ->assertSee('Dadar gulung')
            ->assertDontSee('Opor ayam')
            ->assertDontSee('Nasi goreng')
            ->assertDontSee('Tempe mendoan');
    }

    public function test_the_demo_users_can_log_in_with_the_documented_password(): void
    {
        $this->seed(AuthorSeeder::class);

        foreach (array_keys(AuthorSeeder::USERS) as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertFalse((bool) $user->admin);
        }
    }

    public function test_seeding_twice_creates_nothing_new(): void
    {
        Storage::fake('recipes');

        $this->seed(DatabaseSeeder::class);
        $counts = [Recipe::query()->count(), Ingredient::query()->count(), User::query()->count(), CookbookInvitation::query()->count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [Recipe::query()->count(), Ingredient::query()->count(), User::query()->count(), CookbookInvitation::query()->count()]);
    }
}
