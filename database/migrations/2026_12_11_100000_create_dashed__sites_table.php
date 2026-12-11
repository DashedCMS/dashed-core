<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('dashed__sites')) {
            return;
        }

        Schema::create('dashed__sites', function (Blueprint $table) {
            $table->id();
            // Het site-id dat overal als site_id wordt opgeslagen. Nooit wijzigen.
            $table->string('key', 100)->unique();
            $table->string('name');
            $table->json('locales');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashed__sites');
    }
};
