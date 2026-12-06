<?php

namespace Database\Seeders;

use App\Models\IngredientAttribute;
use Illuminate\Database\Seeder;

class IngredientAttributeSeeder extends Seeder
{
    public const NAMES = [
        'blended', 'boiled', 'bruised', 'chopped', 'crushed', 'cubed', 'fried', 'grated',
        'halved', 'minced', 'peeled', 'shredded', 'sliced', 'soaked', 'thinly sliced', 'toasted',
    ];

    public function run(): void
    {
        foreach (self::NAMES as $name) {
            IngredientAttribute::query()->firstOrCreate(['name' => $name]);
        }
    }
}
