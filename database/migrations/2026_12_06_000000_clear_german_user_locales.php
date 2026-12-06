<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * German is no longer offered (only English and Bahasa Indonesia), so a stored 'de'
 * preference is cleared. Those users fall back to the browser language or the default.
 *
 * Not reversible: the old value is not kept, so down() cannot restore it.
 * Back up the database before running this where real users exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('locale', 'de')->update(['locale' => null]);
    }

    public function down(): void
    {
        // Intentionally empty: which users had 'de' is no longer known.
    }
};
