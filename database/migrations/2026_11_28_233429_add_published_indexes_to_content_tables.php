<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<int, string> */
    private array $tables = [
        'pages', 'sections', 'indices', 'faqs', 'erratas', 'card_erratas',
        'seasons', 'season_pages', 'strategies', 'schemes',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumns($table, ['published_at', 'newest'])) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->index(['published_at', 'newest'], "{$table}_published_newest_index");
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasIndex($table, "{$table}_published_newest_index")) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropIndex("{$table}_published_newest_index");
            });
        }
    }
};
