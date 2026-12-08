<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\TranslationServiceProvider;
use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Filesystem\TranslationLoader;
use LaravelLang\Locales\Facades\Locales;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    TranslationLoader::protect(app());
});

test('reads registered module PHP and JSON translations inside the project', function (bool $useDefaultProvider): void {
    if ($useDefaultProvider) {
        app()->register(TranslationServiceProvider::class, force: true);
        Lang::clearResolvedInstance('translator');
    }

    $module = storage_path('framework/mona-module-' . bin2hex(random_bytes(6)));

    try {
        File::ensureDirectoryExists("$module/fr/nested");
        File::put("$module/fr/messages.php", '<?php return ["label" => "Module PHP"];');
        File::put("$module/fr/nested/messages.php", '<?php return ["label" => "Nested PHP"];');
        File::put("$module/fr.json", '{"Module label":"Module JSON"}');

        app('translation.loader')->addNamespace('test-module', $module);
        Lang::addPath($module);

        expect(Lang::getLoader())->toBeInstanceOf(TranslationLoader::class)
            ->toBe(app('translation.loader'))
            ->and(__('test-module::messages.label', locale: 'fr'))->toBe('Module PHP')
            ->and(Lang::get('nested/messages.label', locale: 'fr'))->toBe('Nested PHP')
            ->and(Lang::get('Module label', locale: 'fr'))->toBe('Module JSON')
            ->and(Lang::get('Welcome: :name', ['name' => 'Mona'], 'fr'))->toBe('Welcome: Mona');

        Locales::reload();

        expect(__('test-module::messages.label', locale: 'fr'))->toBe('Module PHP')
            ->and(__('Module label', locale: 'fr'))->toBe('Module JSON');
    } finally {
        File::deleteDirectory($module);
    }
})->with(['Laravel translator' => [true], 'Mona fallback translator' => [false]]);

test('rejects a translation directory registered outside the project', function (bool $json, bool $useDefaultProvider): void {
    if ($useDefaultProvider) {
        app()->register(TranslationServiceProvider::class, force: true);
        Lang::clearResolvedInstance('translator');
    }

    $outside = sys_get_temp_dir() . '/mona-module-' . bin2hex(random_bytes(6));

    try {
        File::ensureDirectoryExists("$outside/fr");
        File::put("$outside/fr/messages.php", '<?php return ["label" => "Sample"];');
        File::put("$outside/fr.json", '{"Module label":"Sample"}');

        if ($json) {
            Lang::addJsonPath($outside);
        } else {
            Lang::addNamespace('test-module', $outside);
        }

        $key = $json ? 'Module label' : 'test-module::messages.label';

        expect(fn (): array|string|null => __($key, locale: 'fr'))->toThrow(SourcePathException::class);
    } finally {
        File::deleteDirectory($outside);
    }
})->with([
    'Laravel JSON path'           => [true, true],
    'Laravel PHP namespace'       => [false, true],
    'Mona fallback JSON path'     => [true, false],
    'Mona fallback PHP namespace' => [false, false],
]);

test('rejects a module translation directory linked outside the project', function (): void {
    $suffix  = bin2hex(random_bytes(6));
    $outside = sys_get_temp_dir() . '/mona-module-' . $suffix;
    $link    = storage_path('framework/mona-module-' . $suffix);

    try {
        File::ensureDirectoryExists("$outside/fr");
        File::ensureDirectoryExists(dirname($link));
        File::put("$outside/fr/messages.php", '<?php return ["label" => "Sample"];');

        if (PHP_OS_FAMILY === 'Windows') {
            (new Process([
                'powershell.exe',
                '-NoProfile',
                '-NonInteractive',
                '-Command',
                'New-Item -ItemType Junction -Path $env:MONA_MODULE_LINK -Target $env:MONA_MODULE_TARGET -ErrorAction Stop',
            ], env: ['MONA_MODULE_LINK' => $link, 'MONA_MODULE_TARGET' => $outside]))->mustRun();
        } elseif (! @symlink($outside, $link)) {
            test()->markTestSkipped('Creating directory symlinks is unavailable on this system.');
        }

        Lang::addNamespace('linked-module', $link);

        expect(fn () => Lang::get('linked-module::messages.label', locale: 'fr'))
            ->toThrow(SourcePathException::class);
    } finally {
        if (PHP_OS_FAMILY === 'Windows') {
            @rmdir($link);
        } else {
            File::delete($link);
        }

        File::deleteDirectory($outside);
    }
});
