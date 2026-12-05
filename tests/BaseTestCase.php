<?php

declare(strict_types=1);

namespace Studeo\Cms\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Studeo\Cms\Cms;
use Studeo\Cms\CmsServiceProvider;
use Studeo\Cms\Tests\Support\TestDatabase;
use Studeo\Content\Content;
use Studeo\Content\ContentServiceProvider;
use Studeo\Images\ImagesServiceProvider;
use Studeo\Seo\SeoServiceProvider;

abstract class BaseTestCase extends Orchestra
{
    protected function setUp(): void
    {
        Content::flushState();
        Cms::flushState();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        Content::flushState();
        Cms::flushState();
    }

    protected function getPackageProviders($app): array
    {
        return [
            ImagesServiceProvider::class,
            ContentServiceProvider::class,
            SeoServiceProvider::class,
            CmsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $connection = TestDatabase::connection();
        TestDatabase::assertSafe($connection['host'], $connection['database']);

        $app['config']->set('database.default', TestDatabase::driver());
        $app['config']->set('database.connections.'.TestDatabase::driver(), $connection);
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('app.url', 'https://example.test');
    }
}
