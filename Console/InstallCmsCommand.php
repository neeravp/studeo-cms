<?php

declare(strict_types=1);

namespace Studeo\Cms\Console;

use Illuminate\Console\Command;
use Studeo\Cms\Support\Frontend;
use Studeo\Cms\Support\FrontendCatalogue;
use Studeo\Cms\Support\InstalledPackages;
use Symfony\Component\Console\Input\StreamableInputInterface;

final class InstallCmsCommand extends Command
{
    protected $signature = 'cms:install
        {--frontend= : Frontend integration to configure (livewire, inertia, or none)}
        {--force : Overwrite existing published configuration file}';

    protected $description = 'Publish Studeo CMS configuration and migrations and configure frontend integration.';

    public function __construct(
        private readonly CmsAssetPublisher $publisher,
        private readonly FrontendCatalogue $frontends,
        private readonly InstalledPackages $packages,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $frontendKey = $this->resolveFrontendKey();

        if ($frontendKey === null) {
            return self::FAILURE;
        }

        $this->publishAssets();
        $this->printNextSteps($frontendKey);

        return self::SUCCESS;
    }

    private function resolveFrontendKey(): ?string
    {
        $provided = $this->option('frontend');

        if ($provided !== null) {
            return $this->validateFrontendOption($provided);
        }

        if (! $this->canPrompt()) {
            return $this->failNonInteractive();
        }

        $chosen = $this->choice(
            'Which frontend integration would you like to configure?',
            $this->validFrontendKeys(),
            'livewire',
        );

        return is_string($chosen) ? $chosen : null;
    }

    private function validateFrontendOption(mixed $provided): ?string
    {
        $normalized = is_string($provided) ? strtolower(trim($provided)) : '';

        if ($this->isValidFrontendKey($normalized)) {
            return $normalized;
        }

        $this->components->error("Unknown --frontend [{$normalized}]. Valid options are: {$this->validFrontendList()}.");

        return null;
    }

    private function failNonInteractive(): null
    {
        $this->components->error("The --frontend option is required when running non-interactively. Valid options are: {$this->validFrontendList()}.");
        $this->line('Example: php artisan cms:install --frontend=livewire');

        return null;
    }

    private function canPrompt(): bool
    {
        if (! $this->input->isInteractive()) {
            return false;
        }

        if ($this->hasCustomInputStream()) {
            return true;
        }

        return $this->isInteractiveTty();
    }

    private function hasCustomInputStream(): bool
    {
        return $this->input instanceof StreamableInputInterface && $this->input->getStream() !== null;
    }

    private function isInteractiveTty(): bool
    {
        return defined('STDIN') && is_resource(STDIN) && stream_isatty(STDIN);
    }

    /**
     * @return list<string>
     */
    private function validFrontendKeys(): array
    {
        return [...$this->frontends->keys(), 'none'];
    }

    private function validFrontendList(): string
    {
        return implode(', ', $this->validFrontendKeys());
    }

    private function isValidFrontendKey(string $key): bool
    {
        return in_array($key, $this->validFrontendKeys(), true);
    }

    private function publishAssets(): void
    {
        $configPublished = $this->publisher->publishConfig(
            $this->laravel->configPath('cms.php'),
            (bool) $this->option('force'),
        );
        $this->reportConfigPublish($configPublished);

        $migrations = $this->publisher->publishMigrations($this->laravel->databasePath('migrations'));
        $this->reportMigrationPublish($migrations['published'], $migrations['skipped']);
    }

    private function reportConfigPublish(bool $published): void
    {
        if ($published) {
            $this->components->info('Published config/cms.php.');

            return;
        }

        $this->components->warn('Skipped config/cms.php (already exists; pass --force to overwrite).');
    }

    /**
     * @param  list<string>  $published
     * @param  list<string>  $skipped
     */
    private function reportMigrationPublish(array $published, array $skipped): void
    {
        $publishedCount = count($published);
        $skippedCount = count($skipped);
        $this->components->info("Migrations: {$publishedCount} published, {$skippedCount} skipped.");
    }

    private function printNextSteps(string $frontendKey): void
    {
        if ($frontendKey === 'none') {
            $this->components->info('Headless mode configured. Bind CmsAuthorizer, CmsActorResolver, and CmsAccessEvaluator in your application service provider.');

            return;
        }

        $frontend = $this->frontends->find($frontendKey);

        if ($frontend instanceof Frontend) {
            $this->printFrontendGuidance($frontend);
        }
    }

    private function printFrontendGuidance(Frontend $frontend): void
    {
        if ($this->packages->has($frontend->package)) {
            $this->components->info("Detected installed companion package {$frontend->package} ({$frontend->label}).");
            $this->line("Next step: php artisan {$frontend->installCommand}");

            return;
        }

        $this->components->info("Selected {$frontend->label} frontend ({$frontend->package}).");
        $this->line("  composer require {$frontend->package}");
        $this->line("  php artisan {$frontend->installCommand}");
    }
}
