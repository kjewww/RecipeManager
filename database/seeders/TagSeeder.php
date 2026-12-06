<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public const NAMES = ['Spicy', 'Vegetarian', 'Family favorite', 'Make ahead', 'Lebaran', 'Kids', 'Quick'];

    public function run(): void
    {
        foreach (self::NAMES as $name) {
            Tag::query()->firstOrCreate(['name' => $name]);
        }
    }
}
