<?php

declare(strict_types=1);

namespace Studeo\Cms\Tests;

abstract class HttpApiTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cms.routes.enabled', true);
    }
}
