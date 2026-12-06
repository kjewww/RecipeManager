<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Cookbooks\CookbookResource;
use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\CookbookInvitation;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

/**
 * The three counters on the dashboard. Recipes and cookbooks use the resources' own queries,
 * so the numbers match what the user can open in the lists.
 */
class RecipeStats extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.recipe-stats';

    /**
     * @return array<string, int>
     */
    public function stats(): array
    {
        $user = user();

        $invitations = CookbookInvitation::query()->pending();

        if (! $user?->admin) {
            $invitations->whereHas('cookbook', fn (Builder $cookbook) => $cookbook->where('author_id', $user?->author_id));
        }

        return [
            'recipes' => RecipeResource::getEloquentQuery()->count(),
            'cookbooks' => CookbookResource::getEloquentQuery()->count(),
            'invitations' => $invitations->count(),
        ];
    }
}
