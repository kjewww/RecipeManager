<?php

namespace App\Filament\Resources\Recipes\Pages;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\Recipe;
use App\Services\Document;
use App\Services\RecipeImport\RecipeJsonExporter;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EditRecipe extends EditRecord
{
    protected static string $resource = RecipeResource::class;

    /**
     * Photos dropped in the form, deleted from disk only once the save succeeded.
     *
     * @var list<string>
     */
    protected array $removedPhotos = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Recipe $record */
        $record = $this->getRecord();

        $data['photos'] = $record->photos
            ->map(fn (Document $document): string => $record->getKey().'/'.$document->name())
            ->values()
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Recipe $record */
        $record = $this->getRecord();

        $incoming = collect(Arr::wrap($data['photos'] ?? []))
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->map(fn (string $path): string => basename($path))
            ->unique()
            ->values()
            ->all();

        $existing = [];

        foreach ($record->photos as $document) {
            $existing[] = $document->name();
        }

        $this->removedPhotos = array_values(array_diff($existing, $incoming));

        $data['photos'] = $incoming;

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Recipe $record */
        $record = $this->getRecord();

        $record->deletePhotoFiles($this->removedPhotos);
        $this->removedPhotos = [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewFrontend')
                ->label(__('View'))
                ->url(fn (): string => route('recipes.show', $this->getRecord()))
                ->openUrlInNewTab(),
            Action::make('exportJson')
                ->label(__('Export as JSON'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(function (RecipeJsonExporter $exporter): StreamedResponse {
                    /** @var Recipe $record */
                    $record = $this->getRecord();

                    return response()->streamDownload(
                        fn () => print ($exporter->toJson($record)),
                        $exporter->filename($record),
                        ['Content-Type' => 'application/json'],
                    );
                }),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
