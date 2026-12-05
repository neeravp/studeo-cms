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
        Schema::create(Tables::name('redirects'), function (Blueprint $table): void {
            $table->id();
            $table->string('source_path', 500)->unique(Tables::indexName('redirects', ['source_path'], 'unique'));
            $table->string('target_url', 2048);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true)->index(Tables::indexName('redirects', ['is_active'], 'index'));
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('redirects'));
    }
};
