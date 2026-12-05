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
        Schema::create(Tables::name('timeline_rows'), function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('timeline_block_id');
            $table->unsignedInteger('position')->default(0);
            $table->string('label', 255);
            $table->decimal('start_pct', 5, 2);
            $table->decimal('length_pct', 5, 2);
            $table->string('emphasis', 30)->default('normal');
            $table->timestamps();

            $table->index(
                ['timeline_block_id', 'position'],
                Tables::indexName('timeline_rows', ['timeline_block_id', 'position'], 'index'),
            );

            $table->foreign('timeline_block_id', Tables::indexName('timeline_rows', ['timeline_block_id'], 'foreign'))
                ->references('id')
                ->on(Tables::name('timeline_blocks'))
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('timeline_rows'));
    }
};
