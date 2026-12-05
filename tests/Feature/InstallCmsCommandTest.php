<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Studeo\Cms\Console\InstallCmsCommand;
use Studeo\Cms\Support\InstalledPackages;
use Symfony\Component\Console\Tester\CommandTester;

it('publishes config and migrations non-destructively with cms:install', function (): void {
    $tempRoot = sys_get_temp_dir().'/studeo-cms-install-'.bin2hex(random_bytes(6));
    $originalConfigPath = app()->configPath();
    $originalDatabasePath = app()->databasePath();
    $files = new Filesystem;

    try {
        $files->ensureDirectoryExists($tempRoot.'/config');
        $files->ensureDirectoryExists($tempRoot.'/database/migrations');

        app()->useConfigPath($tempRoot.'/config');
        app()->useDatabasePath($tempRoot.'/database');
        app()->instance(InstalledPackages::class, new InstalledPackages([]));

        $command = app(InstallCmsCommand::class);
        $command->setLaravel(app());
        $tester = new CommandTester($command);

        expect($tester->execute(['--frontend' => 'livewire'], ['interactive' => false]))->toBe(0)
            ->and($tester->getDisplay())->toContain('Published config/cms.php.', 'studeo/cms-livewire');

        $configPath = $tempRoot.'/config/cms.php';
        expect(is_file($configPath))->toBeTrue()
            ->and(glob($tempRoot.'/database/migrations/*.php') ?: [])->toHaveCount(7);

        file_put_contents($configPath, "<?php\n\nreturn ['custom' => true];\n");

        expect($tester->execute(['--frontend' => 'none'], ['interactive' => false]))->toBe(0)
            ->and($tester->getDisplay())->toContain('Skipped config/cms.php', 'Migrations: 0 published, 7 skipped.')
            ->and((string) file_get_contents($configPath))->toContain('custom');

        expect($tester->execute(['--frontend' => 'inertia', '--force' => true], ['interactive' => false]))->toBe(0)
            ->and($tester->getDisplay())->toContain('Published config/cms.php.', 'studeo/cms-inertia-vue')
            ->and((string) file_get_contents($configPath))->toContain('table_prefix');
    } finally {
        app()->useConfigPath($originalConfigPath);
        app()->useDatabasePath($originalDatabasePath);
        $files->deleteDirectory($tempRoot);
    }
});

it('fails cleanly in non-interactive mode when --frontend is omitted or invalid and detects installed companion', function (): void {
    $tempRoot = sys_get_temp_dir().'/studeo-cms-install-'.bin2hex(random_bytes(6));
    $originalConfigPath = app()->configPath();
    $originalDatabasePath = app()->databasePath();
    $files = new Filesystem;

    try {
        $files->ensureDirectoryExists($tempRoot.'/config');
        $files->ensureDirectoryExists($tempRoot.'/database/migrations');

        app()->useConfigPath($tempRoot.'/config');
        app()->useDatabasePath($tempRoot.'/database');

        $command = app(InstallCmsCommand::class);
        $command->setLaravel(app());
        $tester = new CommandTester($command);

        expect($tester->execute([], ['interactive' => false]))->toBe(1)
            ->and($tester->getDisplay())->toContain('--frontend', 'php artisan cms:install --frontend=livewire');

        expect($tester->execute(['--frontend' => 'invalid'], ['interactive' => false]))->toBe(1)
            ->and($tester->getDisplay())->toContain('Unknown --frontend [invalid]');

        expect(is_file($tempRoot.'/config/cms.php'))->toBeFalse();

        app()->instance(InstalledPackages::class, new InstalledPackages(['studeo/cms-livewire']));
        $installedCommand = app(InstallCmsCommand::class);
        $installedCommand->setLaravel(app());
        $installedTester = new CommandTester($installedCommand);
        $installedTester->setInputs(['livewire']);

        expect($installedTester->execute([], ['interactive' => true]))->toBe(0)
            ->and($installedTester->getDisplay())->toContain('Detected installed companion package studeo/cms-livewire', 'cms-livewire:install')
            ->and(app(Kernel::class)->all())->toHaveKey('cms:install');
    } finally {
        app()->useConfigPath($originalConfigPath);
        app()->useDatabasePath($originalDatabasePath);
        $files->deleteDirectory($tempRoot);
    }
});
