<?php

namespace App\Models;

use App\Casts\AsDocuments;
use App\Enums\Complexity;
use App\Traits\Searchable;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory;

    use Searchable;
    use SoftDeletes;

    protected $fillable = [
        'author_id',
        'cookbook_id',
        'category_id',
        'name',
        'is_public',
        'servings',
        'serving_type',
        'complexity',
        'instructions',
        'preparation_time',
        'photos',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'servings' => 'float',
        'complexity' => Complexity::class,
        'preparation_time' => 'datetime:H:i',
        'photos' => AsDocuments::class.':recipes',
    ];

    /**
     * Visible to everyone, either on its own or through a published cookbook.
     * The record-level counterpart of the is_public half of scopeVisibleTo().
     */
    public function isPublished(): bool
    {
        return $this->is_public || (bool) $this->cookbook?->is_public;
    }

    /**
     * The single source of truth for who may see a recipe. RecipePolicy::view()
     * and isPublished() mirror this for individual records.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if ($user?->admin) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->where('recipes.is_public', true)
                ->orWhereHas('cookbook', fn (Builder $cookbook) => $cookbook->where('is_public', true));

            if ($user?->author_id) {
                $query->orWhere('recipes.author_id', $user->author_id);
            }

            if ($user !== null) {
                $query->orWhereHas(
                    'cookbook',
                    fn (Builder $cookbook) => $cookbook->whereHas(
                        'members',
                        fn (Builder $member) => $member->whereKey($user->getKey())
                            ->where(fn (Builder $grant) => $grant->where('can_read', true)->orWhere('can_admin', true)),
                    ),
                );
            }
        });
    }

    /**
     * Filters of the public recipe list. Expects values the controller already validated.
     *
     * @param  Builder<$this>  $query
     * @param  array{quick?: bool, complexity?: ?string, category?: ?int, tags?: array<int, int>}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['quick'] ?? false, fn (Builder $query) => $query->where('preparation_time', '<=', '00:30:00'))
            ->when($filters['complexity'] ?? null, fn (Builder $query, string $complexity) => $query->where('complexity', $complexity))
            ->when($filters['category'] ?? null, fn (Builder $query, int $category) => $query->where('category_id', $category))
            ->when(
                $filters['tags'] ?? [],
                fn (Builder $query, array $tags) => $query->whereHas(
                    'tags',
                    fn (Builder $query) => $query->whereIn('tags.id', $tags),
                ),
            );
    }

    /**
     * @return BelongsTo<Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Cookbook, $this>
     */
    public function cookbook(): BelongsTo
    {
        return $this->belongsTo(Cookbook::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Unfiltered on purpose: the delete cascade has to reach alternatives too.
     *
     * @return HasMany<Ingredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)->orderBy('position');
    }

    /**
     * Top-level ingredients without a group; alternatives hang off their parent instead.
     *
     * @return HasMany<Ingredient, $this>
     */
    public function ungroupedIngredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)
            ->whereNull('ingredient_group_id')
            ->whereNull('ingredient_id')
            ->orderBy('position');
    }

    /**
     * @return HasMany<IngredientGroup, $this>
     */
    public function ingredientGroups(): HasMany
    {
        return $this->hasMany(IngredientGroup::class)->orderBy('position');
    }

    /**
     * The instructions as numbered steps when they are a single ordered list (the usual
     * case for imported and edited recipes); null when they are free text, which is then
     * shown as is. Each step is the inner HTML of one list item.
     *
     * @return list<string>|null
     */
    public function preparationSteps(): ?array
    {
        $html = trim((string) $this->instructions);

        if ($html === '' || ! str_contains($html, '<ol')) {
            return null;
        }

        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;
        $list = null;

        foreach ($root->childNodes ?? [] as $node) {
            if ($node instanceof \DOMText && trim($node->textContent) === '') {
                continue;
            }

            // Anything besides one <ol> means free text: keep the author's layout.
            if ($list !== null || ! $node instanceof \DOMElement || $node->nodeName !== 'ol') {
                return null;
            }

            $list = $node;
        }

        if ($list === null) {
            return null;
        }

        $steps = [];

        foreach ($list->childNodes as $item) {
            if (! $item instanceof \DOMElement || $item->nodeName !== 'li') {
                continue;
            }

            $inner = '';

            foreach ($item->childNodes as $child) {
                $inner .= $document->saveHTML($child);
            }

            // A paragraph wrapped in the item only adds spacing.
            $steps[] = trim((string) preg_replace('#^<p>(.*)</p>$#s', '$1', trim($inner)));
        }

        return $steps === [] ? null : $steps;
    }

    /**
     * The preparation time as text, e.g. "1 h 15 min", "4 h" or "30 min".
     */
    public function preparationTimeLabel(): ?string
    {
        if ($this->preparation_time === null) {
            return null;
        }

        $hours = (int) $this->preparation_time->format('G');
        $minutes = (int) $this->preparation_time->format('i');

        return implode(' ', array_filter([
            $hours > 0 ? trans_choice(':count h', $hours) : null,
            $minutes > 0 || $hours === 0 ? trans_choice(':count min', $minutes) : null,
        ]));
    }

    /**
     * A short plain-text teaser for recipe cards, taken from the instructions
     * (there is no separate description column).
     */
    public function excerpt(int $limit = 140): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags(str_replace('<', ' <', (string) $this->instructions))));

        return Str::limit($text, $limit);
    }

    /**
     * Deletes photo files of this recipe from the private disk.
     *
     * @param  array<int, string>  $filenames  Bare filenames as stored in the photos column.
     */
    public function deletePhotoFiles(array $filenames): void
    {
        foreach ($filenames as $filename) {
            Storage::disk('recipes')->delete($this->getKey().'/'.basename($filename));
        }
    }

    /**
     * The position after the last top-level ingredient of a group (null: ungrouped).
     */
    public function nextIngredientPosition(?int $groupId): int
    {
        return (int) $this->ingredients()
            ->whereNull('ingredient_id')
            ->where('ingredient_group_id', $groupId)
            ->max('position') + 1;
    }
}
