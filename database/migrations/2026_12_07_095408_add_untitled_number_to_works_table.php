<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A work may be left untitled: its title and title key are empty, and it takes the number it is labelled with.
     * The unique index on title_key stays (Postgres allows many NULLs in it); the number is unique among untitled works.
     */
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->unsignedInteger('untitled_number')->nullable()->unique();
        });

        /* raw SQL: the search column is generated from title, and a type change would be refused */
        DB::statement('ALTER TABLE works ALTER COLUMN title DROP NOT NULL, ALTER COLUMN title_key DROP NOT NULL');
    }

    /**
     * Untitled works get their label as a title again ("Untitled #3") before the columns are made required.
     */
    public function down(): void
    {
        DB::statement("UPDATE works SET title = 'Untitled #' || COALESCE(untitled_number, id), title_key = lower('Untitled #' || COALESCE(untitled_number, id)) WHERE title IS NULL");
        DB::statement('ALTER TABLE works ALTER COLUMN title SET NOT NULL, ALTER COLUMN title_key SET NOT NULL');

        Schema::table('works', function (Blueprint $table) {
            $table->dropUnique(['untitled_number']);
            $table->dropColumn('untitled_number');
        });
    }
};
