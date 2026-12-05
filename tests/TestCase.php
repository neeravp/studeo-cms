<?php

declare(strict_types=1);

namespace Studeo\Cms\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Studeo\Cms\Tests\Support\TestDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function migrateFreshUsing(): array
    {
        $paths = array_values(array_filter(
            [
                realpath(__DIR__.'/../vendor/studeo/content/database/migrations'),
                realpath(__DIR__.'/../database/migrations'),
            ],
            static fn (string|false $path): bool => is_string($path),
        ));

        $options = [
            '--drop-views' => true,
        ];

        if ($paths !== []) {
            $options['--path'] = $paths;
            $options['--realpath'] = true;
        }

        if (TestDatabase::driver() === 'pgsql') {
            $options['--drop-types'] = true;
        }

        return $options;
    }
}
