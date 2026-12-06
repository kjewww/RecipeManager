<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'amount',
        'amount_max',
        'unit_id',
        'food_id',
        'ingredient_group_id',
        'ingredient_id',
        'position',
    ];

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Food, $this>
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    /**
     * Get the "original" ingredient
     *
     * @return BelongsTo<Ingredient, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /**
     * Get all alternatives to this ingredient
     *
     * @return HasMany<Ingredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)->orderBy('position');
    }

    /**
     * @return BelongsTo<IngredientGroup, $this>
     */
    public function ingredientGroup(): BelongsTo
    {
        return $this->belongsTo(IngredientGroup::class);
    }

    /**
     * @return BelongsToMany<IngredientAttribute, $this>
     */
    public function ingredientAttributes(): BelongsToMany
    {
        return $this->belongsToMany(IngredientAttribute::class);
    }

    /**
     * Replaces the alternatives of this ingredient with the given rows: known ids are
     * updated, new rows created, missing ones soft deleted. Rows without a food are
     * skipped; positions are renumbered from 1 in the given order.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function syncAlternatives(array $rows): void
    {
        DB::transaction(function () use ($rows): void {
            $keptIds = [];
            $position = 1;

            foreach ($rows as $row) {
                if (($row['food_id'] ?? null) === null) {
                    continue;
                }

                $attributes = [
                    'amount' => $row['amount'] ?? null,
                    'amount_max' => $row['amount_max'] ?? null,
                    'unit_id' => $row['unit_id'] ?? null,
                    'food_id' => $row['food_id'],
                    'position' => $position++,
                ];

                $id = $row['id'] ?? null;

                $alternative = $id
                    ? $this->ingredients()->whereKey($id)->first()
                    : null;

                if ($alternative) {
                    $alternative->update($attributes);
                } else {
                    /** @var Ingredient $alternative */
                    $alternative = $this->ingredients()->create($attributes);
                }

                $alternative->ingredientAttributes()->sync($row['ingredientAttributes'] ?? []);

                $keptIds[] = $alternative->id;
            }

            $this->ingredients()
                ->when($keptIds !== [], fn ($query) => $query->whereKeyNot($keptIds))
                ->each(fn (Ingredient $removed) => $removed->delete());
        });
    }

    /**
     * Moves this ingredient, and its alternatives with it, to the end of another group
     * of the same recipe (null: the ungrouped list). Returns false when the group belongs
     * to a different recipe; nothing is changed then.
     */
    public function moveToGroup(?int $groupId): bool
    {
        $recipe = $this->recipe;

        if ($recipe === null) {
            return false;
        }

        if ($groupId !== null && ! $recipe->ingredientGroups()->whereKey($groupId)->exists()) {
            return false;
        }

        DB::transaction(function () use ($recipe, $groupId): void {
            $this->setAttribute('ingredient_group_id', $groupId);
            $this->setAttribute('position', $recipe->nextIngredientPosition($groupId));
            $this->save();

            // Alternatives follow their parent; the observer only syncs them on save.
            $this->ingredients()->update(['ingredient_group_id' => $groupId]);
        });

        return true;
    }
}
