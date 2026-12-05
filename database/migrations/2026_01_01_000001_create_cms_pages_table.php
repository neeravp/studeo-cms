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
        Schema::create(Tables::name('pages'), function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable()->index(Tables::indexName('pages', ['parent_id'], 'index'));
            $table->string('slug', 120);
            $table->string('path', 500)->unique(Tables::indexName('pages', ['path'], 'unique'));
            $table->boolean('is_home')->default(false)->index(Tables::indexName('pages', ['is_home'], 'index'));
            $table->string('title', 255);
            $table->string('subtitle', 500)->nullable();
            $table->string('template', 120)->nullable();
            $table->string('blueprint_key', 120)->nullable()->index(Tables::indexName('pages', ['blueprint_key'], 'index'));
            $table->string('status', 30)->default('draft')->index(Tables::indexName('pages', ['status'], 'index'));
            $table->string('visibility', 30)->default('public')->index(Tables::indexName('pages', ['visibility'], 'index'));
            $table->string('access_policy_key', 120)->nullable();
            $table->string('unauthorized_redirect', 2048)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_in_sitemap')->default(true)->index(Tables::indexName('pages', ['is_in_sitemap'], 'index'));
            $table->timestamp('published_at')->nullable()->index(Tables::indexName('pages', ['published_at'], 'index'));
            $table->timestamp('unpublished_at')->nullable()->index(Tables::indexName('pages', ['unpublished_at'], 'index'));
            $table->string('seo_title', 255)->nullable();
            $table->text('seo_description')->nullable();
            $table->string('seo_robots', 60)->nullable();
            $table->string('og_image_url', 2048)->nullable();
            $table->string('og_image_alt', 255)->nullable();
            $table->timestamps();

            $table->index(['parent_id', 'position'], Tables::indexName('pages', ['parent_id', 'position'], 'index'));

            $table->foreign('parent_id', Tables::indexName('pages', ['parent_id'], 'foreign'))
                ->references('id')
                ->on(Tables::name('pages'))
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('pages'));
    }
};
