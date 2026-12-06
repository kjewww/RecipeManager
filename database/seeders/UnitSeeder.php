<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * name => [shortcut, plural, plural shortcut]
     */
    public const UNITS = [
        'gram' => ['g', 'grams', 'g'],
        'kilogram' => ['kg', 'kilograms', 'kg'],
        'millilitre' => ['ml', 'millilitres', 'ml'],
        'litre' => ['l', 'litres', 'l'],
        'teaspoon' => ['tsp', 'teaspoons', 'tsp'],
        'tablespoon' => ['tbsp', 'tablespoons', 'tbsp'],
        'cup' => [null, 'cups', null],
        'centimetre' => ['cm', 'centimetres', 'cm'],
        'piece' => ['pc', 'pieces', 'pcs'],
        'clove' => [null, 'cloves', null],
        'stalk' => [null, 'stalks', null],
        'leaf' => [null, 'leaves', null],
        'pinch' => [null, 'pinches', null],
    ];

    public function run(): void
    {
        foreach (self::UNITS as $name => [$shortcut, $plural, $pluralShortcut]) {
            Unit::query()->firstOrCreate(['name' => $name], [
                'name_shortcut' => $shortcut,
                'name_plural' => $plural,
                'name_plural_shortcut' => $pluralShortcut,
            ]);
        }
    }
}
