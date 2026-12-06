<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data that matches the Figma screens. Lookups first, then the data that uses them.
     */
    public function run(): void
    {
        $this->call([
            AuthorSeeder::class,
            CategorySeeder::class,
            IngredientAttributeSeeder::class,
            TagSeeder::class,
            UnitSeeder::class,

            CookbookSeeder::class,
            RecipeSeeder::class,
        ]);
    }
}
