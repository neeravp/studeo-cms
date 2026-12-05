<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Studeo\Cms\Support\Tables;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Tables::name('fragments'), function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique(Tables::indexName('fragments', ['key'], 'unique'));
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('blueprint_key', 120)->nullable()->index(Tables::indexName('fragments', ['blueprint_key'], 'index'));
            $table->boolean('is_enabled')->default(true)->index(Tables::indexName('fragments', ['is_enabled'], 'index'));
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('fragments'));
    }
};
