<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Een site met meerdere domeinen (lovora.nl en lovoraliving.de) had één lijst
 * redirects en 404's voor alle domeinen. Een lege host betekent: geldt op elk
 * domein, zodat bestaande rijen blijven werken zoals ze deden.
 */
return new class () extends Migration {
    public function up(): void
    {
        foreach (['dashed__redirects', 'dashed__not_found_pages'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'host')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->string('host')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['dashed__redirects', 'dashed__not_found_pages'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'host')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn('host'));
            }
        }
    }
};
