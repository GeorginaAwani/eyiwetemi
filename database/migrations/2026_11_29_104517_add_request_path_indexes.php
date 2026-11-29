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
        Schema::table('genre_work', function (Blueprint $table) {
            $table->index('work_id');
        });

        Schema::table('works', function (Blueprint $table) {
            $table->index('series_id');
        });

        Schema::table('characters', function (Blueprint $table) {
            $table->index('work_id');
        });

        Schema::table('plot_threads', function (Blueprint $table) {
            $table->index('work_id');
        });

        Schema::table('plot_points', function (Blueprint $table) {
            $table->index('plot_thread_id');
        });

        Schema::table('world_groups', function (Blueprint $table) {
            $table->index('work_id');
        });

        Schema::table('world_entries', function (Blueprint $table) {
            $table->index('world_group_id');
        });

        Schema::table('research_items', function (Blueprint $table) {
            $table->index('work_id');
        });

        Schema::table('sweep_names', function (Blueprint $table) {
            $table->index('work_id');
        });

        Schema::table('social_accounts', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('work_items', function (Blueprint $table) {
            $table->index(['status', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_items', function (Blueprint $table) {
            $table->dropIndex(['status', 'published_at']);
        });

        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table('social_accounts', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table('sweep_names', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
        });

        Schema::table('research_items', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
        });

        Schema::table('world_entries', function (Blueprint $table) {
            $table->dropIndex(['world_group_id']);
        });

        Schema::table('world_groups', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
        });

        Schema::table('plot_points', function (Blueprint $table) {
            $table->dropIndex(['plot_thread_id']);
        });

        Schema::table('plot_threads', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
        });

        Schema::table('characters', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
        });

        Schema::table('works', function (Blueprint $table) {
            $table->dropIndex(['series_id']);
        });

        Schema::table('genre_work', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
        });
    }
};
