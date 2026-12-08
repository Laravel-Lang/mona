<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;

use function Orchestra\Testbench\default_skeleton_path;

function parallelTestingFix(): void
{
    if (! isset($_SERVER['UNIQUE_TEST_TOKEN'])) {
        return;
    }

    $cachePath = 'bootstrap/cache/mona-' . $_SERVER['UNIQUE_TEST_TOKEN'];
    $directory = default_skeleton_path() . '/' . $cachePath;
    $files     = new Filesystem;

    $files->ensureDirectoryExists($directory);

    // Laravel reads the manifest paths before registering the Workbench provider.
    $cache                         = PHP_OS_FAMILY === 'Windows' ? substr($directory, 2) : $directory;
    $_SERVER['APP_PACKAGES_CACHE'] = $cache . '/packages.php';
    $_SERVER['APP_SERVICES_CACHE'] = $cache . '/services.php';

    register_shutdown_function(static function () use ($files, $directory): void {
        $files->deleteDirectory($directory);
    });
}
