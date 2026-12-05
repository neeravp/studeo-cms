<?php

declare(strict_types=1);

return [
    'table_prefix' => 'cms_',

    'tables' => [
        'pages' => 'pages',
        'fragments' => 'fragments',
        'redirects' => 'redirects',
        'menus' => 'menus',
        'menu_items' => 'menu_items',
        'timeline_blocks' => 'timeline_blocks',
        'timeline_rows' => 'timeline_rows',
    ],

    'morph_aliases' => [
        'page' => 'cms_page',
        'fragment' => 'cms_fragment',
    ],

    'redirects' => [
        'auto_create_on_slug_change' => true,
    ],

    'structure' => [
        'frozen' => false,
    ],

    'menus' => [
        'enabled' => true,
    ],

    'widgets' => [
        'timeline' => [
            'enabled' => true,
        ],
    ],

    'seo' => [
        'site_name' => null,
        'default_robots' => 'index, follow',
    ],

    'routes' => [
        'enabled' => false,
        'prefix' => 'api/cms',
        'middleware' => ['api'],
    ],
];
