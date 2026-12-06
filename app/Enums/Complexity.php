<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Complexity: string implements HasColor, HasLabel
{
    case Simple = 'simple';
    case Normal = 'normal';
    case Difficult = 'difficult';

    public function label(): string
    {
        return match ($this) {
            Complexity::Simple => __('Simple'),
            Complexity::Normal => __('Normal'),
            Complexity::Difficult => __('Difficult'),
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    /**
     * Badge colour in the admin panel (Figma): butter, cobalt and ink are registered in AppPanelProvider.
     */
    public function getColor(): string
    {
        return match ($this) {
            Complexity::Simple => 'butter',
            Complexity::Normal => 'cobalt',
            Complexity::Difficult => 'ink',
        };
    }

    public function key(): int
    {
        return match ($this) {
            Complexity::Simple => 0,
            Complexity::Normal => 1,
            Complexity::Difficult => 2,
        };
    }
}
