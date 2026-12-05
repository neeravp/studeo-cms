<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\Cms\Cms;
use Studeo\Cms\CmsServiceProvider;

it('registers zero HTTP routes by default when cms.routes.enabled is false', function (): void {
    $cmsRoutes = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $name = (string) $route->getName();

        if (str_starts_with($name, 'cms.')) {
            $cmsRoutes[] = $name;
        }
    }

    expect(config('cms.routes.enabled'))->toBeFalse()
        ->and(Cms::routesAreIgnored())->toBeFalse()
        ->and($cmsRoutes)->toBe([]);
});

it('suppresses route registration when Cms::ignoreRoutes() is called and guards late calls', function (): void {
    // By the time a test runs, CmsServiceProvider has evaluated route registration; calling ignoreRoutes() must throw.
    expect(fn () => Cms::ignoreRoutes())->toThrow(LogicException::class);

    Cms::flushState();
    config()->set('cms.routes.enabled', true);
    Cms::ignoreRoutes();

    expect(Cms::routesAreIgnored())->toBeTrue();

    (new CmsServiceProvider(app()))->boot();

    $cmsRoutes = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $name = (string) $route->getName();

        if (str_starts_with($name, 'cms.')) {
            $cmsRoutes[] = $name;
        }
    }

    expect($cmsRoutes)->toBe([]);
});
