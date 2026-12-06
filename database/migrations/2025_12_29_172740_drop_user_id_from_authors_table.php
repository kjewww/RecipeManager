<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->after('id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
        });

        DB::statement('
            UPDATE authors
            SET user_id = (SELECT MIN(users.id) FROM users WHERE users.author_id = authors.id)
            WHERE EXISTS (SELECT 1 FROM users WHERE users.author_id = authors.id)
        ');
    }
};
