<?php

declare(strict_types=1);

use Studeo\Cms\Tests\HttpApiTestCase;
use Studeo\Cms\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit', 'Schema');
pest()->extend(HttpApiTestCase::class)->in('HttpApi');
