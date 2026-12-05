<?php

declare(strict_types=1);

namespace Studeo\Cms;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Studeo\Cms\Console\InstallCmsCommand;
use Studeo\Cms\Contracts\CmsAccessEvaluator;
use Studeo\Cms\Contracts\CmsActorResolver;
use Studeo\Cms\Contracts\CmsAuthorizer;
use Studeo\Cms\Http\CmsActorContext;
use Studeo\Cms\Http\DefaultCmsActorResolver;
use Studeo\Cms\Services\DefaultCmsAccessEvaluator;
use Studeo\Cms\Services\Widgets\TimelineBlockDefinition;
use Studeo\Cms\Support\DenyAllCmsAuthorizer;
use Studeo\Content\Services\BlockTypeRegistry;

final class CmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/config/cms.php',
            'cms',
        );

        $this->registerBindings();
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            __DIR__.'/database/migrations',
        );

        $this->registerTimelineWidget();
        $this->registerRoutes();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/config/cms.php' => $this->app->configPath('cms.php'),
        ], 'cms-config');

        $this->publishes([
            __DIR__.'/database/migrations' => $this->app->databasePath('migrations'),
        ], 'cms-migrations');

        $this->commands([
            InstallCmsCommand::class,
        ]);
    }

    private function registerBindings(): void
    {
        $this->app->bindIf(CmsAuthorizer::class, DenyAllCmsAuthorizer::class);
        $this->app->bindIf(CmsActorResolver::class, DefaultCmsActorResolver::class);
        $this->app->scopedIf(CmsActorContext::class, static fn (): CmsActorContext => new CmsActorContext);
        $this->app->bindIf(CmsAccessEvaluator::class, DefaultCmsAccessEvaluator::class);
    }

    private function registerRoutes(): void
    {
        $enabled = config('cms.routes.enabled', false);

        if (! is_bool($enabled)) {
            throw new InvalidArgumentException('Configuration key [cms.routes.enabled] must be true or false.');
        }

        if (! Cms::shouldRegisterRoutes($enabled)) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/routes/api.php');
    }

    private function registerTimelineWidget(): void
    {
        if (! $this->shouldRegisterTimelineWidget()) {
            return;
        }

        /** @var BlockTypeRegistry $registry */
        $registry = $this->app->make(BlockTypeRegistry::class);

        if (! $registry->has('timeline')) {
            $registry->register($this->app->make(TimelineBlockDefinition::class));
        }
    }

    private function shouldRegisterTimelineWidget(): bool
    {
        return (bool) config('cms.widgets.timeline.enabled', true)
            && $this->app->bound(BlockTypeRegistry::class);
    }
}
