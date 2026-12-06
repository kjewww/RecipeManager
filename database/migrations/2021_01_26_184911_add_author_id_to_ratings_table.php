<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddAuthorIdToRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->foreignId('author_id')->nullable()->after('user_id')->constrained();
        });

        // Raw SQL: the Rating model was removed when the feature was dropped.
        // A correlated subquery instead of UPDATE ... JOIN keeps this portable (SQLite included).
        DB::statement('
            UPDATE ratings
            SET author_id = (SELECT MIN(authors.id) FROM authors WHERE authors.user_id = ratings.user_id)
            WHERE EXISTS (SELECT 1 FROM authors WHERE authors.user_id = ratings.user_id)
        ');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->dropColumn('author_id');
        });
    }
}
