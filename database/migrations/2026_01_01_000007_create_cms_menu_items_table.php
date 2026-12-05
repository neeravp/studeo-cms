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
        Schema::create(Tables::name('menu_items'), function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('menu_id')->index(Tables::indexName('menu_items', ['menu_id'], 'index'));
            $table->unsignedBigInteger('parent_id')->nullable()->index(Tables::indexName('menu_items', ['parent_id'], 'index'));
            $table->unsignedInteger('position')->default(0);
            $table->string('label', 255);
            $table->unsignedBigInteger('page_id')->nullable()->index(Tables::indexName('menu_items', ['page_id'], 'index'));
            $table->string('url', 2048)->nullable();
            $table->string('target', 20)->default('_self');
            $table->string('icon', 120)->nullable();
            $table->boolean('is_visible')->default(true)->index(Tables::indexName('menu_items', ['is_visible'], 'index'));
            $table->timestamps();

            $table->index(['menu_id', 'parent_id', 'position'], Tables::indexName('menu_items', ['menu_id', 'parent_id', 'position'], 'index'));

            $table->foreign('menu_id', Tables::indexName('menu_items', ['menu_id'], 'foreign'))
                ->references('id')
                ->on(Tables::name('menus'))
                ->cascadeOnDelete();

            $table->foreign('parent_id', Tables::indexName('menu_items', ['parent_id'], 'foreign'))
                ->references('id')
                ->on(Tables::name('menu_items'))
                ->restrictOnDelete();

            $table->foreign('page_id', Tables::indexName('menu_items', ['page_id'], 'foreign'))
                ->references('id')
                ->on(Tables::name('pages'))
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('menu_items'));
    }
};
