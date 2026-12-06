<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Cookbook;
use App\Models\Food;
use App\Models\IngredientAttribute;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * @phpstan-type AlternativeRow array{0: int|float, 1: ?string, 2: string, 3?: list<string>, max?: int|float}
 * @phpstan-type IngredientRow array{0: int|float, 1: ?string, 2: string, 3?: list<string>, max?: int|float, or?: list<AlternativeRow>}
 * @phpstan-type RecipeData array{
 *     name: string, author: string, cookbook: ?string, category: string, complexity: string,
 *     preparation_time: string, servings: int, serving_type?: string, is_public: bool,
 *     tags: list<string>, photo?: string, days_ago: int, steps: list<string>,
 *     ingredients?: list<IngredientRow>, groups?: array<string, list<IngredientRow>>
 * }
 */
class RecipeSeeder extends Seeder
{
    /**
     * The demo recipes from database/seeders/data/recipes.php, with ingredients, groups,
     * alternatives, tags and photos. Recipes that already exist are left alone.
     */
    public function run(): void
    {
        foreach ($this->data() as $data) {
            $this->recipe($data);
        }
    }

    /**
     * @return list<RecipeData>
     */
    private function data(): array
    {
        return require __DIR__.'/data/recipes.php';
    }

    /**
     * @param  RecipeData  $data
     */
    private function recipe(array $data): void
    {
        $authorId = User::query()->where('email', $data['author'])->firstOrFail()->author_id;

        if (Recipe::query()->where('name', $data['name'])->where('author_id', $authorId)->exists()) {
            return;
        }

        $recipe = Recipe::query()->create([
            'author_id' => $authorId,
            'cookbook_id' => $data['cookbook'] === null
                ? null
                : Cookbook::query()->where('name', $data['cookbook'])->firstOrFail()->id,
            'category_id' => $this->lookup(Category::class, $data['category'])->id,
            'name' => $data['name'],
            'is_public' => $data['is_public'],
            'servings' => $data['servings'],
            'serving_type' => $data['serving_type'] ?? null,
            'complexity' => $data['complexity'],
            'preparation_time' => $data['preparation_time'].':00',
            'instructions' => '<ol>'.collect($data['steps'])->map(fn (string $step): string => '<li><p>'.e($step).'</p></li>')->implode('').'</ol>',
        ]);

        $created = now()->subDays($data['days_ago'])->setTime(18, 30);
        $recipe->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();

        $recipe->tags()->attach(collect($data['tags'])->map(fn (string $name): int => $this->lookup(Tag::class, $name)->id));

        $position = 1;

        foreach ($data['ingredients'] ?? [] as $row) {
            $this->ingredient($recipe, $row, null, null, $position++);
        }

        $groupIndex = 1;

        foreach ($data['groups'] ?? [] as $groupName => $rows) {
            $group = $recipe->ingredientGroups()->create(['name' => $groupName, 'position' => $groupIndex++]);

            foreach ($rows as $groupPosition => $row) {
                $this->ingredient($recipe, $row, $group->id, null, $groupPosition + 1);
            }
        }

        if (isset($data['photo'])) {
            $this->photo($recipe, $data['photo']);
        }
    }

    /**
     * @param  IngredientRow  $row
     */
    private function ingredient(Recipe $recipe, array $row, ?int $groupId, ?int $parentId, int $position): void
    {
        $ingredient = $recipe->ingredients()->create([
            'amount' => $row[0],
            'amount_max' => $row['max'] ?? null,
            'unit_id' => $row[1] === null ? null : $this->lookup(Unit::class, $row[1])->id,
            'food_id' => Food::query()->firstOrCreate(['name' => $row[2]])->id,
            'ingredient_group_id' => $groupId,
            'ingredient_id' => $parentId,
            'position' => $position,
        ]);

        $ingredient->ingredientAttributes()->attach(
            collect($row[3] ?? [])->map(fn (string $name): int => $this->lookup(IngredientAttribute::class, $name)->id),
        );

        foreach ($row['or'] ?? [] as $index => $alternative) {
            $this->ingredient($recipe, $alternative, $groupId, $ingredient->id, $index + 1);
        }
    }

    private function photo(Recipe $recipe, string $filename): void
    {
        $source = __DIR__.'/photos/'.$filename;

        if (! is_file($source)) {
            return;
        }

        Storage::disk('recipes')->put($recipe->id.'/'.$filename, (string) file_get_contents($source));
        $recipe->photos = [$filename];
        $recipe->saveQuietly();
    }

    /**
     * Units, categories, tags and attributes come from their own seeders; a typo in the
     * recipe data should fail loudly instead of creating a near-duplicate.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @return TModel
     */
    private function lookup(string $model, string $name): Model
    {
        return $model::query()->where('name', $name)->first()
            ?? throw new RuntimeException("Seeder data refers to unknown {$model} \"{$name}\".");
    }
}
