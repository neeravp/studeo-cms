<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Studeo\Cms\Support\Tables;

it('creates all cms tables with expected columns on the active database driver', function (): void {
    foreach (Tables::KEYS as $key) {
        expect(Schema::hasTable(Tables::name($key)))->toBeTrue("Missing table for key {$key}");
    }

    expect(Schema::hasColumns(Tables::name('pages'), [
        'id', 'parent_id', 'slug', 'path', 'is_home', 'title', 'subtitle', 'template',
        'blueprint_key', 'status', 'visibility', 'access_policy_key', 'unauthorized_redirect',
        'position', 'is_in_sitemap', 'published_at', 'unpublished_at',
        'seo_title', 'seo_description', 'seo_robots', 'og_image_url', 'og_image_alt',
    ]))->toBeTrue()
        ->and(Schema::hasColumns(Tables::name('fragments'), [
            'id', 'key', 'name', 'description', 'blueprint_key', 'is_enabled',
        ]))->toBeTrue()
        ->and(Schema::hasColumns(Tables::name('redirects'), [
            'id', 'source_path', 'target_url', 'status_code', 'is_active', 'hits', 'last_hit_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns(Tables::name('menus'), [
            'id', 'key', 'name', 'description', 'max_root_items', 'max_depth', 'is_enabled',
        ]))->toBeTrue()
        ->and(Schema::hasColumns(Tables::name('menu_items'), [
            'id', 'menu_id', 'parent_id', 'position', 'label', 'page_id', 'url', 'target', 'icon', 'is_visible',
        ]))->toBeTrue()
        ->and(Schema::hasColumns(Tables::name('timeline_blocks'), [
            'id', 'block_id', 'title', 'subtitle', 'first_column_label', 'columns',
        ]))->toBeTrue()
        ->and(Schema::hasColumns(Tables::name('timeline_rows'), [
            'id', 'timeline_block_id', 'position', 'label', 'start_pct', 'length_pct', 'emphasis',
        ]))->toBeTrue();
});

it('keeps generated index and constraint names within 63 characters even with long prefixes', function (): void {
    config()->set('cms.table_prefix', 'very_long_application_prefix_for_cms_tables_');

    $indexName = Tables::indexName('timeline_rows', ['timeline_block_id', 'position'], 'index');
    $menuIndexName = Tables::indexName('menu_items', ['menu_id', 'parent_id', 'position'], 'index');

    expect(strlen($indexName))->toBeLessThanOrEqual(Tables::MAX_INDEX_NAME_LENGTH)
        ->and(strlen($menuIndexName))->toBeLessThanOrEqual(Tables::MAX_INDEX_NAME_LENGTH);
});
