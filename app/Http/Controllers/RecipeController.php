<?php

namespace App\Http\Controllers;

use App\Enums\Complexity;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use App\Services\Document;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecipeController extends Controller
{
    /**
     * Sort keys offered by the list, mapped to column and direction.
     */
    private const SORT_OPTIONS = [
        'created_at_desc' => ['created_at', 'desc'],
        'created_at_asc' => ['created_at', 'asc'],
        'name_asc' => ['name', 'asc'],
        'name_desc' => ['name', 'desc'],
        'complexity_asc' => ['complexity', 'asc'],
        'complexity_desc' => ['complexity', 'desc'],
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $quick = $request->boolean('quick');
        $complexity = (string) $request->string('complexity');
        $category = $request->integer('category');
        $selectedSort = (string) $request->string('sort', 'created_at_desc');

        // Unknown values are ignored rather than passed to the query.
        $selectedTags = Tag::query()
            ->whereIn('id', array_map('intval', (array) $request->input('tags', [])))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if (! array_key_exists($selectedSort, self::SORT_OPTIONS)) {
            $selectedSort = 'created_at_desc';
        }

        [$sortBy, $sortDirection] = self::SORT_OPTIONS[$selectedSort];

        $recipes = Recipe::query()
            ->with(['author', 'category', 'cookbook', 'tags'])
            ->visibleTo(user())
            ->search(['name', 'instructions'], $search)
            ->filter([
                'quick' => $quick,
                'complexity' => Complexity::tryFrom($complexity)?->value,
                'category' => $category > 0 ? $category : null,
                'tags' => $selectedTags,
            ])
            ->orderBy($sortBy, $sortDirection)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('recipes.index', [
            'recipes' => $recipes,
            'categories' => Category::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'search' => $search,
            'quick' => $quick,
            'complexity' => $complexity,
            'selectedCategory' => $category > 0 ? $category : null,
            'selectedTags' => $selectedTags,
            'selectedSort' => $selectedSort,
        ]);
    }

    public function show(Recipe $recipe): View
    {
        // 404 rather than 403 so a private recipe's existence is not leaked.
        abort_unless(Gate::allows('view', $recipe), 404);

        $recipe->load([
            'author',
            'category',
            'cookbook',
            'tags',
            'ingredients',
            'ingredients.ingredientGroup',
            'ingredients.food',
            'ingredients.unit',
            'ingredients.ingredientAttributes',
            'ingredients.ingredients.food',
            'ingredients.ingredients.unit',
            'ingredients.ingredients.ingredientAttributes',
            'ingredientGroups',
        ]);

        return view('recipes.show', [
            'recipe' => $recipe,
        ]);
    }

    /**
     * Serves a photo from the private disk, guarded by the same rule as the recipe itself.
     */
    public function photo(Recipe $recipe, string $filename): BinaryFileResponse
    {
        abort_unless(Gate::allows('view', $recipe), 404);

        // Only filenames the recipe actually stores; blocks traversal and guessing.
        $document = $recipe->photos->first(
            fn (Document $photo): bool => $photo->name() === $filename
        );

        abort_if($document === null, 404);

        return $document->response() ?? abort(404);
    }
}
