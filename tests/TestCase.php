<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Translation\TranslationServiceProvider;
use LaravelLang\JsonFallback\LangJsonFallbackServiceProvider as FixedTranslationServiceProvider;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as BaseTests;

use function Orchestra\Testbench\after_resolving;

class TestCase extends BaseTests
{
    use RefreshDatabase;
    use WithWorkbench;

    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        // Testbench's skeleton and the Mona packages are in the same project.
        $skeleton = $app->basePath();

        $app->setBasePath(dirname(__DIR__))
            ->useAppPath($skeleton . '/app')
            ->useBootstrapPath($skeleton . '/bootstrap')
            ->useConfigPath($skeleton . '/config')
            ->usePublicPath($skeleton . '/public')
            ->useStoragePath($skeleton . '/storage')
            ->useDatabasePath($skeleton . '/database')
            ->useLangPath($skeleton . '/lang');

        after_resolving($app, 'migrator', static fn ($migrator) => $migrator->path($skeleton . '/migrations'));
    }

    protected function overrideApplicationProviders($app): array
    {
        return [
            TranslationServiceProvider::class => FixedTranslationServiceProvider::class,
        ];
    }
}
