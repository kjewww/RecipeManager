<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\Recipe;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * "Recently added" on the dashboard: the five newest recipes the user can open.
 */
class LatestRecipes extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Recently added'))
            ->query(RecipeResource::getEloquentQuery()->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->weight('semibold'),
                TextColumn::make('complexity')
                    ->label(__('Complexity'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('cookbook.name')
                    ->label(__('Cookbook'))
                    ->placeholder('-'),
                TextColumn::make('preparation_time')
                    ->label(__('Time'))
                    ->formatStateUsing(fn (Recipe $record): ?string => $record->preparationTimeLabel())
                    ->placeholder('-'),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn (Recipe $record): string => RecipeResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
