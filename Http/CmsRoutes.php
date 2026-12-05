<?php

declare(strict_types=1);

namespace Studeo\Cms\Http;

use Illuminate\Routing\Router;
use Studeo\Cms\Cms;
use Studeo\Cms\Http\Controllers\FragmentApiController;
use Studeo\Cms\Http\Controllers\MenuApiController;
use Studeo\Cms\Http\Controllers\MenuItemApiController;
use Studeo\Cms\Http\Controllers\PageApiController;
use Studeo\Cms\Http\Controllers\PageLifecycleApiController;
use Studeo\Cms\Http\Controllers\PublicCmsController;
use Studeo\Cms\Http\Controllers\RedirectApiController;
use Studeo\Cms\Http\Middleware\HandleCmsExceptions;
use Studeo\Cms\Http\Middleware\RequireCmsActor;
use Studeo\Cms\Http\Middleware\RequireMenusEnabled;
use Studeo\Cms\Http\Middleware\ResolveCmsActor;

final class CmsRoutes
{
    private function __construct(
        private readonly Router $router,
    ) {}

    public static function register(Router $router): void
    {
        $instance = new self($router);

        $router->prefix(self::prefix())
            ->middleware(self::middleware())
            ->group(static function () use ($instance): void {
                $instance->registerPublicRoutes();
                $instance->registerProtectedRoutes();
            });
    }

    private static function prefix(): string
    {
        $prefix = config('cms.routes.prefix', 'api/cms');

        return is_string($prefix) ? trim($prefix, '/') : 'api/cms';
    }

    /**
     * @return list<mixed>
     */
    private static function middleware(): array
    {
        $configured = config('cms.routes.middleware', ['api']);
        $base = is_array($configured) ? array_values($configured) : [$configured];

        return [
            ...$base,
            HandleCmsExceptions::class,
            ResolveCmsActor::class,
        ];
    }

    private function registerPublicRoutes(): void
    {
        $this->router->get('resolve', [PublicCmsController::class, 'resolve'])
            ->name('cms.public.resolve');

        $this->router->get('sitemap', [PublicCmsController::class, 'sitemap'])
            ->name('cms.public.sitemap');

        $this->router->get('fragments/{key}', [PublicCmsController::class, 'fragment'])
            ->name('cms.public.fragments.show');

        if (Cms::areMenusEnabled()) {
            $this->router->get('menus/{key}', [PublicCmsController::class, 'menu'])
                ->middleware(RequireMenusEnabled::class)
                ->name('cms.public.menus.show');
        }
    }

    private function registerProtectedRoutes(): void
    {
        $this->router->middleware(RequireCmsActor::class)
            ->group(function (): void {
                $this->registerPageRoutes();
                $this->registerFragmentRoutes();
                $this->registerRedirectRoutes();
                $this->registerMenuRoutes();
            });
    }

    private function registerPageRoutes(): void
    {
        $this->router->get('pages', [PageApiController::class, 'index'])->name('cms.pages.index');
        $this->router->post('pages', [PageApiController::class, 'store'])->name('cms.pages.store');
        $this->router->put('pages/order', [PageLifecycleApiController::class, 'reorder'])->name('cms.pages.reorder');
        $this->router->get('pages/{page}', [PageApiController::class, 'show'])->whereNumber('page')->name('cms.pages.show');
        $this->router->patch('pages/{page}', [PageApiController::class, 'update'])->whereNumber('page')->name('cms.pages.update');
        $this->router->delete('pages/{page}', [PageApiController::class, 'destroy'])->whereNumber('page')->name('cms.pages.destroy');
        $this->router->post('pages/{page}/publish', [PageLifecycleApiController::class, 'publish'])->whereNumber('page')->name('cms.pages.publish');
        $this->router->post('pages/{page}/unpublish', [PageLifecycleApiController::class, 'unpublish'])->whereNumber('page')->name('cms.pages.unpublish');
    }

    private function registerFragmentRoutes(): void
    {
        $this->router->get('fragments', [FragmentApiController::class, 'index'])->name('cms.fragments.index');
        $this->router->post('fragments', [FragmentApiController::class, 'store'])->name('cms.fragments.store');
        $this->router->patch('fragments/{fragment}', [FragmentApiController::class, 'update'])->whereNumber('fragment')->name('cms.fragments.update');
        $this->router->delete('fragments/{fragment}', [FragmentApiController::class, 'destroy'])->whereNumber('fragment')->name('cms.fragments.destroy');
    }

    private function registerRedirectRoutes(): void
    {
        $this->router->get('redirects', [RedirectApiController::class, 'index'])->name('cms.redirects.index');
        $this->router->post('redirects', [RedirectApiController::class, 'store'])->name('cms.redirects.store');
        $this->router->patch('redirects/{redirect}', [RedirectApiController::class, 'update'])->whereNumber('redirect')->name('cms.redirects.update');
        $this->router->delete('redirects/{redirect}', [RedirectApiController::class, 'destroy'])->whereNumber('redirect')->name('cms.redirects.destroy');
    }

    private function registerMenuRoutes(): void
    {
        if (! Cms::areMenusEnabled()) {
            return;
        }

        $this->router->middleware(RequireMenusEnabled::class)->group(function (): void {
            $this->router->get('menus', [MenuApiController::class, 'index'])->name('cms.menus.index');
            $this->router->post('menus', [MenuApiController::class, 'store'])->name('cms.menus.store');
            $this->router->get('menus/{menu}', [MenuApiController::class, 'show'])->whereNumber('menu')->name('cms.menus.show');
            $this->router->patch('menus/{menu}', [MenuApiController::class, 'update'])->whereNumber('menu')->name('cms.menus.update');
            $this->router->delete('menus/{menu}', [MenuApiController::class, 'destroy'])->whereNumber('menu')->name('cms.menus.destroy');
            $this->router->post('menus/{menu}/items', [MenuItemApiController::class, 'store'])->whereNumber('menu')->name('cms.menu-items.store');
            $this->router->put('menus/{menu}/items/order', [MenuItemApiController::class, 'reorder'])->whereNumber('menu')->name('cms.menu-items.reorder');
            $this->router->patch('menu-items/{item}', [MenuItemApiController::class, 'update'])->whereNumber('item')->name('cms.menu-items.update');
            $this->router->delete('menu-items/{item}', [MenuItemApiController::class, 'destroy'])->whereNumber('item')->name('cms.menu-items.destroy');
        });
    }
}
