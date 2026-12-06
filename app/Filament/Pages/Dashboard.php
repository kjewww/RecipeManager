<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Recipes\RecipeResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    public function getTitle(): string
    {
        return __('Welcome, :name', ['name' => user()?->getFilamentName() ?? '']);
    }

    public function getColumns(): int
    {
        return 1;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label(__('Import recipe'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(ImportRecipe::getUrl()),
            Action::make('create')
                ->label(__('New recipe'))
                ->url(RecipeResource::getUrl('create'))
                ->visible(fn (): bool => RecipeResource::canCreate()),
        ];
    }
}
