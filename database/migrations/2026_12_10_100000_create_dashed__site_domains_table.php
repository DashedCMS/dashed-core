<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('dashed__site_domains')) {
            return;
        }

        Schema::create('dashed__site_domains', function (Blueprint $table) {
            $table->id();
            $table->string('host', 191)->unique();
            $table->string('site_id', 191)->index();
            // Leeg = alle talen van de site, met pad-prefix zoals voorheen.
            $table->string('locale', 12)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashed__site_domains');
    }
};
