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
        Schema::create(Tables::name('timeline_blocks'), function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('block_id')->unique(Tables::indexName('timeline_blocks', ['block_id'], 'unique'));
            $table->string('title', 255)->nullable();
            $table->text('subtitle')->nullable();
            $table->string('first_column_label', 120)->default('Workstream');
            $table->json('columns');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('timeline_blocks'));
    }
};
