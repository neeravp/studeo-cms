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
        Schema::create(Tables::name('menus'), function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique(Tables::indexName('menus', ['key'], 'unique'));
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->unsignedInteger('max_root_items')->nullable();
            $table->unsignedInteger('max_depth')->default(2);
            $table->boolean('is_enabled')->default(true)->index(Tables::indexName('menus', ['is_enabled'], 'index'));
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('menus'));
    }
};
