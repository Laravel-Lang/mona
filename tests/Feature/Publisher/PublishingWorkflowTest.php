<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LaravelLang\Exceptions\DirectoryOperationException;
use LaravelLang\Exceptions\FileWriteException;
use LaravelLang\Exceptions\InvalidLocalesArgumentException;
use LaravelLang\Exceptions\InvalidTranslationFileContentException;
use LaravelLang\Exceptions\InvalidTranslationKeyException;
use LaravelLang\Exceptions\InvalidTranslationPathException;
use LaravelLang\Exceptions\InvalidTranslationPluginException;
use LaravelLang\Exceptions\InvalidTranslationSkipPatternException;
use LaravelLang\Exceptions\PathSearchException;
use LaravelLang\Exceptions\TranslationRollbackException;
use LaravelLang\Locales\Facades\Locales;
use LaravelLang\Publisher\Collectors\PluginCollector;
use LaravelLang\Publisher\Contracts\Decorator;
use Symfony\Component\Process\Process;
use Tests\Fixtures\PublisherLockStorage;

use function Pest\Laravel\artisan;

beforeEach(function (): void {
    $this->publisherRoot         = base_path('.temp/mona-publisher-' . bin2hex(random_bytes(8)));
    $this->originalComposerData  = InstalledVersions::getAllRawData()[0];
    $this->publisherComposerData = $this->originalComposerData;

    app()->useLangPath($this->publisherRoot . '/lang');
    app()->useStoragePath($this->publisherRoot . '/storage');
    app()->bind(PluginCollector::class);

    config()->set([
        'app.locale'                => 'fr',
        'app.fallback_locale'       => 'de',
        'localization_main.aliases' => [],
        'localization_main.styles'  => ['default'],
    ]);
});

afterEach(function (): void {
    InstalledVersions::reload($this->originalComposerData);
    File::deleteDirectory($this->publisherRoot);
});

test('publishes, reads and removes translations in a registered project module', function (): void {
    $module = publisherPath('modules/audit[module]/lang');
    app()->useLangPath($module);
    Lang::addNamespace('audit', $module);

    writePublisherPackage('tests/audit', [], [
        'messages.php' => '{locale}/messages.php',
        'override.php' => 'vendor/audit/{locale}/override.php',
    ], [
        'source/messages.php'     => ['greeting' => 'Hello'],
        'source/override.php'     => ['greeting' => 'Hello'],
        'locales/sv/default.json' => ['Hello' => 'Hej'],
    ]);

    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(Lang::get('audit::messages.greeting', [], 'sv'))->toBe('Hej')
        ->and("$module/sv/messages.php")->toBeFile()
        ->and("$module/vendor/audit/sv/override.php")->toBeFile()
        ->and(publisherPath('lang/sv/messages.php'))->not->toBeFile();

    artisan('lang:rm', ['locales' => ['sv']])->assertSuccessful()->run();

    expect("$module/sv/messages.php")->not->toBeFile()
        ->and("$module/vendor/audit/sv/override.php")->not->toBeFile();
});

test('refuses publication to a sibling of the application with the same path prefix', function (bool $relative): void {
    $base    = publisherPath('app');
    $sibling = publisherPath('application/lang');

    File::ensureDirectoryExists($base);
    writePublisherFiles(["$sibling/keep.json" => ['Original' => 'Retained']]);
    app()->setBasePath($base);
    app()->useStoragePath("$base/storage");
    app()->useLangPath($relative ? "$base/../application/lang" : $sibling);

    expect(fn () => artisan('lang:add', ['locales' => ['sv']])->run())
        ->toThrow(InvalidTranslationPathException::class)
        ->and(File::json("$sibling/keep.json"))->toBe(['Original' => 'Retained'])
        ->and("$sibling/sv")->not->toBeDirectory();
})->with(['relative parent path' => true, 'absolute sibling path' => false]);

test('validates every requested locale subtree before removing translations', function (): void {
    $base    = publisherPath('app');
    $sibling = publisherPath('application/translations');
    $first   = "$base/lang/sv.json";
    $linked  = "$base/lang/it/linked";

    writePublisherFiles([
        $first            => ['Hello' => 'Hej'],
        "$sibling/it.php" => ['greeting' => 'Ciao'],
    ]);
    linkPublisherDirectory($linked, $sibling);

    app()->setBasePath($base);
    app()->useStoragePath("$base/storage");
    app()->useLangPath("$base/lang");

    try {
        artisan('lang:rm', ['locales' => ['sv', 'it']])->assertFailed()->run();

        expect(File::json($first))->toBe(['Hello' => 'Hej'])
            ->and(File::getRequire("$sibling/it.php"))->toBe(['greeting' => 'Ciao'])
            ->and($linked)->toBeDirectory();
    } finally {
        unlinkPublisherDirectory($linked);
    }
});

test('ignores a Composer package root that resolves outside the application', function (): void {
    $base    = publisherPath('app');
    $sibling = publisherPath('application/translations');

    app()->setBasePath($base);
    app()->useStoragePath("$base/storage");
    app()->useLangPath("$base/lang");

    writePublisherFiles([
        "$sibling/laravel_lang.json" => ['plugins' => [['files' => [
            ['source' => 'messages.php', 'target' => '{locale}/external.php'],
        ]]]],
        "$sibling/source/messages.php" => ['message' => 'Outside'],
    ]);
    $linked = "$base/vendor/tests/linked-publisher-package";
    linkPublisherDirectory($linked, $sibling);
    registerPublisherPackage('tests/linked-publisher-package', $linked);

    try {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

        expect(lang_path('sv'))->toBeDirectory()
            ->and(lang_path('sv/external.php'))->not->toBeFile();
    } finally {
        unlinkPublisherDirectory($linked);
    }
});

test('publishes the Russian validation summary', function (): void {
    $source  = dirname(__DIR__, 3) . '/src';
    $lang    = installPublisherPackage('laravel-lang/lang');
    $library = installPublisherPackage('laravel-lang/library') . '/locales/ru';

    File::copyDirectory("$source/Lang/source/framework", "$lang/source/framework");
    File::copy("$source/Lang/laravel_lang.json", "$lang/laravel_lang.json");
    File::ensureDirectoryExists($library);
    File::copy("$source/Library/locales/ru/default.json", "$library/default.json");

    artisan('lang:add', ['locales' => ['ru']])->assertSuccessful()->run();
    app()->setLocale('ru');

    $rules = array_fill_keys(['one', 'two', 'three', 'four'], 'required');

    expect(fn () => Validator::make([], $rules)->validate())
        ->toThrow(ValidationException::class, 'Поле one обязательно. (остальные ошибки: 3)');
});

test('rejects malformed locale arguments passed through Artisan', function (string $command, mixed $locales, string $message): void {
    expect(fn () => artisan($command, ['locales' => $locales])->run())
        ->toThrow(InvalidLocalesArgumentException::class, $message);
})->with(['lang:add', 'lang:rm'])->with([
    'single value'      => ['sv', 'The locales argument must be an array.'],
    'non-string member' => [[17], 'Each locale must be a string.'],
]);

test('reports when the language directory cannot be created and can retry', function (): void {
    $parent = publisherPath('blocked');
    File::ensureDirectoryExists(dirname($parent));
    File::put($parent, 'Keep the parent file');
    app()->useLangPath("$parent/lang");

    artisan('lang:add', ['locales' => ['sv']])
        ->expectsOutputToContain('Unable to create directory')
        ->assertFailed()
        ->run();

    expect(File::get($parent))->toBe('Keep the parent file');

    File::delete($parent);
    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(lang_path('sv'))->toBeDirectory();
});

test('preserves a file occupying the language root before acquiring publication locks', function (): void {
    File::ensureDirectoryExists(dirname(lang_path()));
    File::put(lang_path(), 'Keep the existing file');

    expect(fn () => artisan('lang:add', ['locales' => ['sv']])->run())
        ->toThrow(InvalidTranslationPathException::class)
        ->and(File::get(lang_path()))->toBe('Keep the existing file')
        ->and(storage_path('app/framework'))->not->toBeDirectory();

    File::delete(lang_path());
    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(lang_path('sv'))->toBeDirectory();
});

test('fails safely on an unusable translation lock and can retry', function (string $command): void {
    writePublisherPackage('tests/lock', [], ['messages.json' => '{locale}.json'], [
        'source/messages.json' => ['Hello' => 'Hej'],
    ]);

    $lock    = storage_path('app/framework/laravel-lang/.mona-publisher.lock');
    $path    = lang_path('sv.json');
    $options = $command === 'lang:update' ? [] : ['locales' => ['sv']];
    writePublisherFiles([$path => ['Original' => 'Retained']]);
    $original = File::get($path);
    File::ensureDirectoryExists($lock);

    artisan($command, $options)->expectsOutputToContain('Unable to lock the directory')->assertFailed()->run();

    expect(File::get($path))->toBe($original)
        ->and(lang_path('sv'))->not->toBeDirectory()
        ->and(lang_path('fr.json'))->not->toBeFile();

    rmdir($lock);
    artisan($command, $options)->assertSuccessful()->run();

    if ($command === 'lang:rm') {
        expect($path)->not->toBeFile();
    } else {
        expect(File::json($path))->toBe(['Hello' => 'Hej', 'Original' => 'Retained']);
    }
})->with(['lang:add', 'lang:update', 'lang:rm']);

test('preserves translations when lock storage cannot be resolved and can retry', function (): void {
    writePublisherPackage('tests/lock', [], ['messages.json' => '{locale}.json'], [
        'source/messages.json' => ['Hello' => 'Hej'],
    ]);

    $translation = lang_path('sv.json');
    writePublisherFiles([$translation => ['Original' => 'Retained']]);

    $storage = storage_path();
    expect(stream_wrapper_register('monalock', PublisherLockStorage::class))->toBeTrue();
    app()->useStoragePath('monalock://storage');

    try {
        artisan('lang:add', ['locales' => ['sv']])
            ->expectsOutputToContain('Unsafe relative path')
            ->assertFailed()
            ->run();

        expect(File::json($translation))->toBe(['Original' => 'Retained']);

        app()->useStoragePath($storage);
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

        expect(File::json($translation))->toBe(['Hello' => 'Hej', 'Original' => 'Retained']);
    } finally {
        app()->useStoragePath($storage);
        stream_wrapper_unregister('monalock');
    }
});

test('preserves a file occupying a publisher lock directory and can retry', function (string $relativePath): void {
    $path = storage_path($relativePath);
    File::ensureDirectoryExists(dirname($path));
    File::put($path, 'Keep the existing file');

    artisan('lang:add', ['locales' => ['sv']])
        ->expectsOutputToContain('Unable to create directory')
        ->assertFailed()
        ->run();

    expect(File::get($path))->toBe('Keep the existing file')
        ->and(lang_path('sv'))->not->toBeDirectory();

    File::delete($path);
    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(lang_path('sv'))->toBeDirectory();
})->with([
    'cleanup lock directory'     => 'app/framework',
    'publication lock directory' => 'app/framework/laravel-lang',
]);

test('cannot publish while the publication lock file is read-only and can retry', function (): void {
    $lock = storage_path('app/framework/laravel-lang/.mona-publisher.lock');
    File::ensureDirectoryExists(dirname($lock));
    File::put($lock, 'Existing lock file');
    expect(chmod($lock, 0o444))->toBeTrue();

    try {
        if (is_writable($lock)) {
            test()->markTestSkipped('This environment can write to the read-only lock fixture.');
        }

        artisan('lang:add', ['locales' => ['sv']])
            ->expectsOutputToContain('Unable to lock the directory')
            ->assertFailed()
            ->run();

        expect(File::get($lock))->toBe('Existing lock file')
            ->and(lang_path('sv'))->not->toBeDirectory();
    } finally {
        chmod($lock, 0o666);
    }

    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(lang_path('sv'))->toBeDirectory();
});

test('stores the publisher lock in storage and removes its directory when the cache is cleared', function (): void {
    $directory = storage_path('app/framework/laravel-lang');
    $lock      = "$directory/.mona-publisher.lock";
    $locale    = lang_path('sv');
    $sibling   = storage_path('app/framework/keep.php');

    artisan('cache:clear')->assertSuccessful()->run();
    expect($directory)->not->toBeDirectory();

    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect($lock)->toBeFile()
        ->and(lang_path('.mona-publisher.lock'))->not->toBeFile();

    writePublisherFiles(["$directory/nested/file.php" => [], $sibling => []]);
    artisan('cache:clear')->assertSuccessful()->run();

    expect($directory)->not->toBeDirectory()
        ->and($locale)->toBeDirectory()
        ->and($sibling)->toBeFile();

    artisan('lang:add', ['locales' => ['it']])->assertSuccessful()->run();

    expect($lock)->toBeFile();
});

test('defers clearing publisher storage until the active publication finishes', function (): void {
    writePublisherPackage('tests/lock', [], ['messages.json' => '{locale}.json'], [
        'source/messages.json' => ['Hello' => 'Hello'],
    ]);

    $directory = storage_path('app/framework/laravel-lang');
    $lock      = "$directory/.mona-publisher.lock";
    $decorator = $this->mock(Decorator::class);
    $decorator->shouldReceive('convert')->andReturnArg(1)->byDefault();
    $decorator->shouldReceive('convert')->once()->with('sv', 'Hello')->andReturnUsing(function () use ($lock): string {
        expect(Artisan::call('cache:clear'))->toBe(0)
            ->and($lock)->toBeFile();

        return 'Hej';
    });

    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect($directory)->not->toBeDirectory()
        ->and(File::json(lang_path('sv.json')))->toBe(['Hello' => 'Hej']);
});

test('reports when a file prevents clearing publisher storage and can retry', function (): void {
    $directory = storage_path('app/framework/laravel-lang');
    File::ensureDirectoryExists(dirname($directory));
    File::put($directory, 'Keep the existing file');

    expect(fn () => artisan('cache:clear')->run())
        ->toThrow(DirectoryOperationException::class, "Unable to remove directory [$directory].");
    expect(File::get($directory))->toBe('Keep the existing file');

    File::delete($directory);
    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();
    artisan('cache:clear')->assertSuccessful()->run();

    expect($directory)->not->toBeDirectory();
});

test('uses the current Laravel storage path for publication and cache clearing', function (): void {
    $previousLock = storage_path('app/framework/laravel-lang/.mona-publisher.lock');
    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    app()->useStoragePath($this->publisherRoot . '/other-storage');
    $directory = storage_path('app/framework/laravel-lang');
    artisan('lang:add', ['locales' => ['it']])->assertSuccessful()->run();

    expect("$directory/.mona-publisher.lock")->toBeFile();

    artisan('cache:clear')->assertSuccessful()->run();

    expect($directory)->not->toBeDirectory()
        ->and($previousLock)->toBeFile();
});

test('rolls back locale directory creation only for directories it created', function (bool $createdByAnotherProcess): void {
    $first  = lang_path('sv');
    $second = lang_path('it');
    File::ensureDirectoryExists(lang_path());

    $disk = $this->partialMock(Filesystem::class);
    if ($createdByAnotherProcess) {
        $disk->shouldReceive('makeDirectory')
            ->once()
            ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', $first)), 0o755, false, true)
            ->andReturnUsing(static function (string $path): bool {
                mkdir($path);

                return false;
            });
    }
    $disk->shouldReceive('makeDirectory')
        ->once()
        ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', $second)), 0o755, false, true)
        ->andReturnFalse();

    artisan('lang:add', ['locales' => ['sv', 'it']])
        ->expectsOutputToContain('Unable to create directory')
        ->assertFailed()
        ->run();

    expect(is_dir($first))->toBe($createdByAnotherProcess)
        ->and($second)->not->toBeDirectory();

    $this->instance(Filesystem::class, new Filesystem);
    artisan('lang:add', ['locales' => ['sv', 'it']])->assertSuccessful()->run();

    expect($first)->toBeDirectory()->and($second)->toBeDirectory();
})->with(['created by this command' => false, 'created by another process' => true]);

test('preserves a file occupying a locale directory and can retry the add', function (): void {
    $blocked = lang_path('it');
    File::ensureDirectoryExists(dirname($blocked));
    File::put($blocked, 'Keep the existing file');

    artisan('lang:add', ['locales' => ['sv', 'it']])
        ->expectsOutputToContain('Unable to create directory')
        ->assertFailed()
        ->run();

    expect(File::get($blocked))->toBe('Keep the existing file')
        ->and(lang_path('sv'))->not->toBeDirectory();

    File::delete($blocked);
    artisan('lang:add', ['locales' => ['sv', 'it']])->assertSuccessful()->run();

    expect($blocked)->toBeDirectory()->and(lang_path('sv'))->toBeDirectory();
});

describe('removing locales', function (): void {
    beforeEach(function (): void {
        config()->set('localization_main.aliases', ['sv' => 'sv_SE', 'fr' => 'fr_FR']);

        writePublisherPackage('tests/translations', [], [
            'messages.php'  => '{locale}/messages.php',
            'messages.json' => '{locale}.json',
            'vendor.php'    => 'vendor/demo/{locale}/messages.php',
            'vendor.json'   => 'vendor/demo/{locale}.json',
        ], [
            'source/messages.php'     => ['greeting' => 'Hello'],
            'source/messages.json'    => ['Hello' => 'Hello'],
            'source/vendor.php'       => ['greeting' => 'Hello'],
            'source/vendor.json'      => ['Hello' => 'Hello'],
            'locales/sv/default.json' => ['Hello' => 'Hej'],
        ]);
    });

    test('removes application and vendor translations by code or alias', function (string $add, string $remove): void {
        artisan('lang:add', ['locales' => [$add, 'en']])->assertSuccessful()->run();
        artisan('lang:update')->assertSuccessful()->run();

        [$php, $json, $vendorPhp, $vendorJson] = publisherTranslationPaths('sv');
        expect(File::getRequire($php))->toBe(['greeting' => 'Hej'])
            ->and(File::json($json))->toBe(['Hello' => 'Hej'])
            ->and(File::getRequire($vendorPhp))->toBe(['greeting' => 'Hej'])
            ->and(File::json($vendorJson))->toBe(['Hello' => 'Hej']);

        foreach (publisherTranslationPaths('sv_SE') as $path) {
            expect($path)->not->toBeFile();
        }

        expect(lang_path('sv_SE'))->not->toBeDirectory()
            ->and(lang_path('vendor/demo/sv_SE'))->not->toBeDirectory();

        Locales::set('sv_SE');
        expect(__('messages.greeting'))->toBe('Hej')
            ->and(__('Hello'))->toBe('Hej');
        Locales::set('fr');

        config()->set('localization_main.aliases.sv', 'sv-SE');

        $unrelated = lang_path('sv-SE/keep.txt');
        File::ensureDirectoryExists(dirname($unrelated));
        File::put($unrelated, 'Keep this file');

        $retained = [
            ...publisherTranslationPaths('fr'),
            ...publisherTranslationPaths('de'),
            ...publisherTranslationPaths('en'),
            $unrelated,
        ];
        $contents = array_map(File::get(...), $retained);

        artisan('lang:rm', ['locales' => [$remove, 'fr', 'de']])
            ->expectsOutputToContain('DONE')
            ->assertSuccessful()
            ->run();

        foreach (publisherTranslationPaths('sv') as $path) {
            expect($path)->not->toBeFile();
        }

        expect(lang_path('sv'))->not->toBeDirectory()
            ->and(lang_path('vendor/demo/sv'))->not->toBeDirectory()
            ->and(array_map(File::get(...), $retained))->toBe($contents);
    })->with([
        'from code to updated alias' => ['sv', 'sv-SE'],
        'from alias to code'         => ['sv_SE', 'sv'],
    ]);

    test('keeps the vendor directory when a locale alias matches its name', function (): void {
        artisan('lang:add', ['locales' => ['sv', 'en']])->assertSuccessful()->run();

        $path     = lang_path('vendor/demo/de/messages.php');
        $contents = File::get($path);

        config()->set('localization_main.aliases.sv', 'vendor');

        artisan('lang:rm', ['locales' => ['sv']])->assertSuccessful()->run();

        expect(lang_path('sv'))->not->toBeDirectory()
            ->and(File::get($path))->toBe($contents);
    });

    test('protects the current locale when its code is also an alias', function (): void {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();
        $paths    = publisherTranslationPaths('fr');
        $contents = array_map(File::get(...), $paths);

        config()->set('localization_main.aliases', ['fr' => 'fr_FR', 'sv' => 'fr']);

        artisan('lang:rm', ['locales' => ['fr_FR']])
            ->expectsOutputToContain('PROTECTED')
            ->assertSuccessful()
            ->run();

        expect(array_map(File::get(...), $paths))->toBe($contents);
    });

    test('leaves translations alone for an unknown code', function (): void {
        artisan('lang:add', ['locales' => ['en']])->assertSuccessful()->run();

        $paths    = publisherTranslationPaths('en');
        $contents = array_map(File::get(...), $paths);

        artisan('lang:rm', ['locales' => ['not-a-locale']])
            ->expectsOutputToContain('INVALID')
            ->assertSuccessful()
            ->run();

        expect(array_map(File::get(...), $paths))->toBe($contents);
    });

    test('skips removing a locale twice', function (): void {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();
        artisan('lang:rm', ['locales' => ['sv']])->assertSuccessful()->run();
        artisan('lang:rm', ['locales' => ['sv_SE']])
            ->expectsOutputToContain('SKIP')
            ->assertSuccessful()
            ->run();

        foreach (publisherTranslationPaths('sv') as $path) {
            expect($path)->not->toBeFile();
        }
    });

    test('reports failed deletion and continues removing other locales', function (string $target): void {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();
        $path        = lang_path($target);
        $otherLocale = lang_path('en.json');

        writePublisherFiles([$otherLocale => ['Hello' => 'Hello']]);

        $this->partialMock(Filesystem::class)
            ->shouldReceive('delete')
            ->once()
            ->with(Mockery::on(static fn (string $actual): bool => str_replace('\\', '/', $actual) === str_replace('\\', '/', $path)))
            ->andReturnFalse();

        artisan('lang:rm', ['locales' => ['sv', 'en']])
            ->expectsOutputToContain('FAILED')
            ->expectsOutputToContain('DONE')
            ->assertFailed()
            ->run();

        expect(file_exists($path))->toBeTrue()
            ->and($otherLocale)->not->toBeFile();
    })->with([
        'PHP directory still contains a file' => 'sv/messages.php',
        'vendor JSON file cannot be deleted'  => 'vendor/demo/sv.json',
    ]);

    test('retries removal when only the failed vendor PHP directory remains', function (): void {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

        [$php, $json, $vendorPhp, $vendorJson] = publisherTranslationPaths('sv');

        $this->partialMock(Filesystem::class)
            ->shouldReceive('delete')
            ->once()
            ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', $vendorPhp)))
            ->andReturnFalse();

        artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('FAILED')->assertFailed()->run();

        expect($php)->not->toBeFile()
            ->and($json)->not->toBeFile()
            ->and($vendorJson)->not->toBeFile()
            ->and($vendorPhp)->toBeFile();

        $this->instance(Filesystem::class, new Filesystem);

        artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('DONE')->assertSuccessful()->run();

        expect(dirname($vendorPhp))->not->toBeDirectory();
    });

    test('reports failure when the locale directory changes before it can be opened', function (): void {
        $path     = lang_path('sv');
        $contents = 'A replacement file from another process';

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);

        $this->partialMock(Filesystem::class)
            ->shouldReceive('isDirectory')
            ->once()
            ->with(Mockery::on(static fn (string $actual): bool => str_replace('\\', '/', $actual) === str_replace('\\', '/', $path)))
            ->andReturnTrue();

        artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('FAILED')->assertFailed()->run();

        expect(File::get($path))->toBe($contents);
    });

    test('removes linked locale entries and preserves their targets', function (string $entry): void {
        $shared    = $this->publisherRoot . '/shared';
        $locale    = lang_path('sv');
        $directory = lang_path($entry);
        $file      = $shared . '/messages.php';
        $messages  = ['greeting' => 'Hej'];

        writePublisherFiles([$file => $messages]);
        linkPublisherDirectory($directory, $shared);

        try {
            artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('DONE')->assertSuccessful()->run();

            expect(@lstat($locale))->toBeFalse()
                ->and(@lstat($directory))->toBeFalse()
                ->and(File::getRequire($file))->toBe($messages);
        } finally {
            unlinkPublisherDirectory($directory);
        }
    })->with(['locale root' => 'sv', 'nested directory' => 'sv/linked', 'JSON entry' => 'sv.json']);

    test('reports a non-directory language root and can retry', function (): void {
        File::ensureDirectoryExists(dirname(lang_path()));
        File::put(lang_path(), 'Keep the existing file');

        artisan('lang:rm', ['locales' => ['sv']])
            ->expectsOutputToContain('Invalid translation path')
            ->assertFailed()
            ->run();

        expect(File::get(lang_path()))->toBe('Keep the existing file');

        File::delete(lang_path());
        artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('SKIP')->assertSuccessful()->run();
    });

    test('preserves translations when the language root is replaced during removal', function (): void {
        $root     = lang_path();
        $backup   = $this->publisherRoot . '/original-lang';
        $messages = ['Hello' => 'Hej'];
        writePublisherFiles([lang_path('sv.json') => $messages]);

        $localeService = Locales::getFacadeRoot();
        $locales       = Mockery::mock($localeService);
        $locales->shouldReceive('protects')->once()->with(false)
            ->andReturnUsing(static function () use ($root, $backup, $localeService): Collection {
                expect(File::moveDirectory($root, $backup))->toBeTrue();
                File::put($root, 'Replacement file');

                return $localeService->protects(false);
            });
        Locales::swap($locales);

        artisan('lang:rm', ['locales' => ['sv']])
            ->expectsOutputToContain('Unable to remove directory')
            ->assertFailed()
            ->run();

        expect(File::get($root))->toBe('Replacement file')
            ->and(File::json("$backup/sv.json"))->toBe($messages);

        Locales::swap($localeService);
        File::delete($root);
        expect(File::moveDirectory($backup, $root))->toBeTrue();
        artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('DONE')->assertSuccessful()->run();

        expect(lang_path('sv.json'))->not->toBeFile();
    });

    test('preserves a vendor namespace that changes after removal starts', function (): void {
        $application = lang_path('sv.json');
        $vendor      = lang_path('vendor/demo');
        $original    = publisherPath('original-vendor-translations');
        $messages    = ['Hello' => 'Hej'];
        writePublisherFiles([$application => $messages, "$vendor/sv.json" => $messages]);

        $this->partialMock(Filesystem::class)
            ->shouldReceive('delete')
            ->once()
            ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', $application)))
            ->andReturnUsing(static function (string $path) use ($vendor, $original): bool {
                expect(File::moveDirectory($vendor, $original))->toBeTrue();
                File::put($vendor, 'Replacement file');

                return (new Filesystem)->delete($path);
            });

        artisan('lang:rm', ['locales' => ['sv']])
            ->expectsOutputToContain('Unable to remove translation path')
            ->assertFailed()
            ->run();

        expect(File::get($vendor))->toBe('Replacement file')
            ->and(File::json("$original/sv.json"))->toBe($messages)
            ->and($application)->not->toBeFile();
    });

    test('does not traverse linked parents while removing a locale', function (string $parent, string $remainder): void {
        $directory = lang_path($parent);
        $shared    = $this->publisherRoot . '/shared';
        $php       = "$shared/$remainder" . 'sv/messages.php';
        $json      = "$shared/$remainder" . 'sv.json';

        writePublisherFiles([$php => ['message' => 'Hej'], $json => ['Hello' => 'Hej']]);
        linkPublisherDirectory($directory, $shared);

        try {
            artisan('lang:rm', ['locales' => ['sv']])->expectsOutputToContain('FAILED')->assertFailed()->run();

            expect(File::getRequire($php))->toBe(['message' => 'Hej'])
                ->and(File::json($json))->toBe(['Hello' => 'Hej']);
        } finally {
            unlinkPublisherDirectory($directory);
        }
    })->with([
        'language root' => ['', ''],
        'vendor root'   => ['vendor', 'demo/'],
        'namespace'     => ['vendor/demo', ''],
    ]);

    test('keeps translations when the vendor directories cannot be listed', function (): void {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

        $paths    = publisherTranslationPaths('sv');
        $contents = array_map(File::get(...), $paths);

        $this->partialMock(Filesystem::class)
            ->shouldReceive('glob')
            ->once()
            ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', lang_path('vendor/*'))), 0)
            ->andReturnFalse();

        expect(fn () => artisan('lang:rm', ['locales' => ['sv']])->run())
            ->toThrow(PathSearchException::class, 'Unable to find vendor translation directories.');

        expect(array_map(File::get(...), $paths))->toBe($contents);
    });

    test('asks before removing all unprotected locales', function (string $confirmation): void {
        artisan('lang:add', ['locales' => ['en', 'sv']])->assertSuccessful()->run();

        $protected         = [...publisherTranslationPaths('fr'), ...publisherTranslationPaths('de')];
        $protectedContents = array_map(File::get(...), $protected);
        $optional          = [...publisherTranslationPaths('en'), ...publisherTranslationPaths('sv')];
        $optionalContents  = array_map(File::get(...), $optional);

        artisan('lang:rm')
            ->expectsConfirmation('Do you want to remove all localizations?', $confirmation)
            ->assertSuccessful()
            ->run();

        expect(array_map(File::get(...), $protected))->toBe($protectedContents);

        if ($confirmation === 'yes') {
            foreach ($optional as $path) {
                expect($path)->not->toBeFile();
            }
            expect(lang_path('en'))->not->toBeDirectory()
                ->and(lang_path('sv'))->not->toBeDirectory();
        } else {
            expect(array_map(File::get(...), $optional))->toBe($optionalContents);
        }
    })->with(['yes', 'no']);

    test('keeps localizations when run without interactive confirmation', function (): void {
        artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

        $paths    = publisherTranslationPaths('sv');
        $contents = array_map(File::get(...), $paths);

        $this->withoutMockingConsoleOutput();

        expect(artisan('lang:rm', ['--no-interaction' => true]))->toBe(0)
            ->and(array_map(File::get(...), $paths))->toBe($contents);
    });
});

test('adds translations and the shared dictionary from Composer install paths', function (): void {
    $package   = publisherPath('dependencies/translations');
    $library   = publisherPath('packages/shared-translations');
    $installed = $this->publisherComposerData;

    $installed['versions']['tests/translations']   = ['install_path' => $package];
    $installed['versions']['laravel-lang/library'] = ['install_path' => $library];
    InstalledVersions::reload($installed);

    writePublisherFiles([
        "$package/laravel_lang.json" => ['plugins' => [['files' => [
            ['source' => 'messages.json', 'target' => '{locale}.json'],
        ]]]],
        "$package/source/messages.json"    => ['Hello' => 'Hello', 'Goodbye' => 'Goodbye'],
        "$package/locales/sv/default.json" => ['Hello' => 'Hej'],
        "$library/locales/sv/default.json" => ['Goodbye' => 'Hej då'],
    ]);

    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(lang_path('sv.json'))->toBeFile()
        ->and(File::json(lang_path('sv.json')))->toEqual(['Hello' => 'Hej', 'Goodbye' => 'Hej då']);
});

describe('updating locales from installed manifests', function (): void {
    beforeEach(function (): void {
        writePublisherPackage('tests/compatible', ['vendor' => 'composer/semver', 'version' => '^3.6'], [
            'messages.php'  => '{locale}/messages.php',
            'messages.json' => '{locale}.json',
        ], [
            'source/messages.php'     => ['nested' => ['greeting' => 'Hello', 'farewell' => 'Goodbye']],
            'source/messages.json'    => ['Hello' => 'Hello', 'Goodbye' => 'Goodbye'],
            'locales/fr/default.json' => ['Hello' => 'From the package'],
        ]);

        writePublisherPackage('tests/incompatible', ['vendor' => 'composer/semver', 'version' => '^999.0'], [
            'incompatible.php' => '{locale}/incompatible.php',
            'skip-source.php'  => '{locale}/skip-source.php',
            'skip-target.php'  => '{locale}/skip-target.php',
        ], [
            'source/incompatible.php' => ['status' => 'Forced incompatible package'],
            'source/skip-source.php'  => ['status' => 'Skipped source'],
            'source/skip-target.php'  => ['status' => 'Skipped target'],
        ]);

        writePublisherPackage('tests/missing', ['vendor' => 'tests/absent-dependency'], [
            'missing.php' => '{locale}/missing.php',
        ], [
            'source/missing.php' => ['status' => 'Forced absent package'],
        ]);

        $library = installPublisherPackage('laravel-lang/library');
        writePublisherFiles([
            "$library/locales/fr/default.json" => [
                'Hello'   => 'From the library',
                'Goodbye' => 'Library farewell',
            ],
            lang_path('fr/messages.php') => ['nested' => ['custom' => 'Custom PHP']],
            lang_path('fr.json')         => ['Custom key' => 'Custom JSON'],
        ]);
    });

    test('merges compatible translations and writes the same files on repeat', function (): void {
        artisan('lang:update')->assertSuccessful()->run();

        expect(File::getRequire(lang_path('fr/messages.php')))->toEqual([
            'nested' => [
                'greeting' => 'From the package',
                'farewell' => 'Library farewell',
                'custom'   => 'Custom PHP',
            ],
        ])->and(File::json(lang_path('fr.json')))->toEqual([
            'Hello'      => 'From the package',
            'Goodbye'    => 'Library farewell',
            'Custom key' => 'Custom JSON',
        ])->and(lang_path('fr/incompatible.php'))->not->toBeFile()
            ->and(lang_path('fr/missing.php'))->not->toBeFile();

        $paths    = [lang_path('fr/messages.php'), lang_path('fr.json'), lang_path('de/messages.php'), lang_path('de.json')];
        $contents = array_map(File::get(...), $paths);

        artisan('lang:update')->assertSuccessful()->run();

        expect(array_map(File::get(...), $paths))->toBe($contents);
    });

    test('forces missing and incompatible dependencies while respecting source and target skips', function (): void {
        config()->set([
            'localization_main.force' => ['composer/semver', 'tests/absent-dependency'],
            'localization_main.skip'  => ['*/tests/incompatible/source/skip-source.php', '*/lang/*/skip-target.php'],
        ]);

        $skippedTarget = lang_path('fr/skip-target.php');
        writePublisherFiles([$skippedTarget => ['status' => 'Custom target']]);
        $originalTarget = File::get($skippedTarget);

        artisan('lang:update')->assertSuccessful()->run();

        expect(File::getRequire(lang_path('fr/incompatible.php')))->toBe(['status' => 'Forced incompatible package'])
            ->and(File::getRequire(lang_path('fr/missing.php')))->toBe(['status' => 'Forced absent package'])
            ->and(lang_path('fr/skip-source.php'))->not->toBeFile()
            ->and(File::get($skippedTarget))->toBe($originalTarget);
    });

    test('rejects a stream resource as a skip pattern', function (): void {
        $pattern = fopen('php://memory', 'r+');

        try {
            config()->set('localization_main.skip', [$pattern]);

            expect(fn () => artisan('lang:update')->run())
                ->toThrow(InvalidTranslationSkipPatternException::class, 'Translation skip patterns must be convertible to strings.');

            expect(File::getRequire(lang_path('fr/messages.php')))->toBe(['nested' => ['custom' => 'Custom PHP']]);
        } finally {
            fclose($pattern);
        }
    });
});

test('publishes translations when a versioned dependency is replaced by Laravel', function (): void {
    writePublisherPackage('tests/replaced', ['vendor' => 'illuminate/support', 'version' => '*'], [
        'messages.php' => '{locale}/messages.php',
    ], [
        'source/messages.php'     => ['greeting' => 'Hello'],
        'locales/fr/default.json' => ['Hello' => 'Bonjour'],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire(lang_path('fr/messages.php')))->toBe(['greeting' => 'Bonjour']);
});

test('publishes HTTP statuses by code and keeps the same codes on repeated updates', function (): void {
    $source = require dirname(__DIR__, 3) . '/src/HttpStatuses/source/http-statuses.php';

    writePublisherPackage('laravel-lang/http-statuses', [], ['http-statuses.php' => '{locale}/http-statuses.php'], [
        'source/http-statuses.php' => $source,
        'locales/fr/default.json'  => ['Not Found' => 'Introuvable'],
    ]);

    $french = lang_path('fr/http-statuses.php');
    $german = lang_path('de/http-statuses.php');
    writePublisherFiles([$german => [404 => 'Stale translation', 777 => 'Custom status']]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($french))->toEqual(array_replace($source, [404 => 'Introuvable']))
        ->and(File::getRequire($german))->toEqual($source + [777 => 'Custom status'])
        ->and(__('http-statuses.404'))->toBe('Introuvable');

    $contents = array_map(File::get(...), [$french, $german]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(array_map(File::get(...), [$french, $german]))->toBe($contents);
});

test('updates numeric JSON keys using package and style precedence', function (): void {
    config()->set('localization_main.styles', ['default', 'formal']);

    writePublisherPackage('tests/translations', [], ['messages.json' => '{locale}.json'], [
        'source/messages.json'    => [20 => '20', 21 => '21', 24 => '24', 27 => '27', 42 => '42'],
        'locales/fr/default.json' => [20 => 'Package default', 21 => 'Package default'],
        'locales/fr/formal.json'  => [21 => 'Package formal'],
    ]);

    $path    = lang_path('fr.json');
    $library = installPublisherPackage('laravel-lang/library');
    writePublisherFiles([
        "$library/locales/fr/default.json" => [20 => 'Library default', 24 => 'Library default', 27 => 'Library default'],
        "$library/locales/fr/formal.json"  => [24 => 'Library formal'],
        $path                              => [20 => 'Stale translation', 99 => 'Custom translation'],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::json($path))->toBe([
        20 => 'Package default',
        21 => 'Package formal',
        24 => 'Library formal',
        27 => 'Library default',
        42 => '42',
        99 => 'Custom translation',
    ]);

    $content = File::get($path);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::get($path))->toBe($content);
});

test('publishes the application validation sections after the sorted rules', function (): void {
    $source = [
        'zeta'   => 'Last rule',
        'custom' => ['zeta' => 'Last message', 'alpha' => 'First message'],
        'nested' => ['zeta' => 'Last value', 'custom' => 'Nested message', 'attributes' => 'Nested attributes'],
        'alpha'  => 'First rule',
    ];

    writePublisherPackage('tests/translations', [], [
        'validation.php'        => '{locale}/validation.php',
        'messages.php'          => '{locale}/messages.php',
        'vendor/validation.php' => 'vendor/demo/{locale}/validation.php',
    ], [
        'source/validation.php'        => $source,
        'source/messages.php'          => $source,
        'source/vendor/validation.php' => $source,
    ]);
    writePublisherFiles([
        lang_path('fr/validation.php') => [
            'middle'     => 'Existing rule',
            'attributes' => ['zeta' => 'Last attribute', 'alpha' => 'First attribute'],
            'custom'     => ['middle' => 'Existing message', 'alpha' => 'Old message'],
        ],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    $nested = ['attributes' => 'Nested attributes', 'custom' => 'Nested message', 'zeta' => 'Last value'];
    $sorted = [
        'alpha'  => 'First rule',
        'custom' => ['alpha' => 'First message', 'zeta' => 'Last message'],
        'nested' => $nested,
        'zeta'   => 'Last rule',
    ];

    expect(File::getRequire(lang_path('fr/validation.php')))->toBe([
        'alpha'      => 'First rule',
        'middle'     => 'Existing rule',
        'nested'     => $nested,
        'zeta'       => 'Last rule',
        'custom'     => ['alpha' => 'First message', 'middle' => 'Existing message', 'zeta' => 'Last message'],
        'attributes' => ['alpha' => 'First attribute', 'zeta' => 'Last attribute'],
    ])->and(File::getRequire(lang_path('de/validation.php')))->toBe([
        'alpha'  => 'First rule',
        'nested' => $nested,
        'zeta'   => 'Last rule',
        'custom' => ['alpha' => 'First message', 'zeta' => 'Last message'],
    ])->and(File::getRequire(lang_path('fr/messages.php')))->toBe($sorted)
        ->and(File::getRequire(lang_path('vendor/demo/fr/validation.php')))->toBe($sorted);
});

test('publishes validation attributes in the configured format', function (bool $dotted): void {
    if ($dotted) {
        config()->set('localization_main.dotted_validation_attributes', true);
    }

    $application = lang_path('fr/validation.php');
    $vendor      = lang_path('vendor/demo/fr/validation.php');
    $source      = [
        'required' => ':attribute is required.',
        'custom'   => [
            'attribute-name'        => ['rule-name' => 'custom-message'],
            'profile.name.required' => 'Enter a profile name.',
        ],
        'attributes' => ['meta_data' => ['hq' => ['city' => 'headquarters city']]],
    ];

    writePublisherPackage('tests/translations', [], [
        'validation.php'        => '{locale}/validation.php',
        'vendor/validation.php' => 'vendor/demo/{locale}/validation.php',
    ], [
        'source/validation.php'        => $source,
        'source/vendor/validation.php' => $source,
    ]);

    $previous = [
        'required'   => 'Previous rule',
        'attributes' => [
            'profile'           => ['name' => 'profile name'],
            'meta_data.hq.city' => 'previous city',
            'meta_data.hq'      => 'headquarters',
        ],
    ];

    writePublisherFiles([$application => $previous, $vendor => $previous]);

    artisan('lang:update')->assertSuccessful()->run();

    $attributes = $dotted ? [
        'meta_data.hq'      => 'headquarters',
        'meta_data.hq.city' => 'headquarters city',
        'profile.name'      => 'profile name',
    ] : [
        'meta_data' => ['hq' => ['city' => 'headquarters city']],
        'profile'   => ['name' => 'profile name'],
    ];
    $custom = ['profile' => ['name' => ['required' => 'Enter a profile name.']]];

    expect(File::getRequire($application))->toBe([
        'required'   => ':attribute is required.',
        'custom'     => $custom,
        'attributes' => $attributes,
    ])->and(File::getRequire($vendor))->toBe([
        'attributes' => $attributes,
        'custom'     => $custom,
        'required'   => ':attribute is required.',
    ]);

    if ($dotted) {
        $validator = Validator::make([], ['meta_data.hq' => ['required'], 'meta_data.hq.city' => ['required']]);

        expect($validator->errors()->getMessages())->toBe([
            'meta_data.hq'      => ['headquarters is required.'],
            'meta_data.hq.city' => ['headquarters city is required.'],
        ]);
    }

    $content = File::get($application);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::get($application))->toBe($content);
})->with(['default format' => false, 'dotted format' => true]);

test('removes the default custom validation message when publishing translations', function (string $directory): void {
    $rules       = ['required' => 'This field is required.'];
    $placeholder = ['attribute-name' => ['rule-name' => 'custom-message']];
    $custom      = ['attribute-name' => ['required' => 'Enter a name.'], 'email' => ['required' => 'Enter an email.']];

    writePublisherPackage('tests/translations', [], ['validation.php' => $directory . '{locale}/validation.php'], [
        'source/validation.php' => $rules + ['custom' => $placeholder],
    ]);

    $french = lang_path($directory . 'fr/validation.php');
    $german = lang_path($directory . 'de/validation.php');

    writePublisherFiles([$french => $rules + ['custom' => array_replace_recursive($custom, $placeholder)]]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($french))->toEqual($rules + ['custom' => $custom])
        ->and(File::getRequire($german))->toBe($rules);

    $custom['attribute-name']['rule-name'] = 'Use a different name.';

    writePublisherFiles([$french => $rules + ['custom' => $custom]]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($french))->toEqual($rules + ['custom' => $custom]);
})->with(['application' => '', 'vendor' => 'vendor/demo/']);

test('publishes smart punctuation for each locale when enabled', function (bool $enabled): void {
    config()->set('localization_punctuation.enabled', $enabled);

    $source      = '"It\'s ready, :name" -- \'now\'...';
    $translation = '"C\'est prêt, :name" -- \'maintenant\'...';

    writePublisherPackage('tests/translations', [], [
        'messages.php'  => '{locale}/messages.php',
        'messages.json' => '{locale}.json',
    ], [
        'source/messages.php'     => ['nested' => ['message' => $source]],
        'source/messages.json'    => [$source => $source],
        'locales/fr/default.json' => [$source => $translation],
    ]);
    writePublisherFiles([
        lang_path('fr.json') => [$source => 'Previous message', 'Custom' => '"Custom" -- ...'],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    $french = $enabled ? "«\u{a0}C’est prêt, :name\u{a0}» – ‘maintenant’…" : $translation;
    $german = $enabled ? '“It’s ready, :name” – ‘now’…' : $source;

    expect(File::getRequire(lang_path('fr/messages.php')))->toBe(['nested' => ['message' => $french]])
        ->and(File::getRequire(lang_path('de/messages.php')))->toBe(['nested' => ['message' => $german]])
        ->and(File::json(lang_path('fr.json')))->toBe([$source => $french, 'Custom' => '"Custom" -- ...'])
        ->and(File::json(lang_path('de.json')))->toBe([$source => $german]);
})->with(['enabled' => true, 'disabled' => false]);

test('preserves formatting and markup when publishing smart punctuation', function (): void {
    config()->set([
        'localization_punctuation.enabled'                        => true,
        'localization_punctuation.locales.fr.single_quote_opener' => '‹',
        'localization_punctuation.locales.fr.single_quote_closer' => '›',
    ]);

    writePublisherPackage('tests/translations', [], ['messages.php' => '{locale}/messages.php'], [
        'source/messages.php' => [
            'empty'      => '',
            'markup'     => "Visit <a href=\"/docs--guide\" title=\"Docs...\">'link'</a>...",
            'multiline'  => "  \"First\"...\r\n\r\n  \"Second\"...  \r\n",
            'reference'  => '[source]: https://example.org',
            'whitespace' => " \t",
        ],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire(lang_path('fr/messages.php')))->toBe([
        'empty'      => '',
        'markup'     => 'Visit <a href="/docs--guide" title="Docs...">‹link›</a>…',
        'multiline'  => "  «\u{a0}First\u{a0}»…\r\n\r\n  «\u{a0}Second\u{a0}»…  \r\n",
        'reference'  => '[source]: https://example.org',
        'whitespace' => " \t",
    ]);
});

test('replaces PHP translation branches when their value types change', function (string $file): void {
    writePublisherPackage('tests/translations', [], [$file => "{locale}/$file"], [
        "source/$file" => [
            'label'  => 'New label',
            'nested' => ['label' => 'New nested label', 'options' => ['first' => 'First option']],
        ],
    ]);

    $target = lang_path("fr/$file");

    writePublisherFiles([
        $target => [
            'label'  => ['old' => 'Old label'],
            'nested' => [
                'custom'  => 'Custom message',
                'label'   => ['old' => 'Old nested label'],
                'options' => 'Old options',
            ],
        ],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($target))->toBe([
        'label'  => 'New label',
        'nested' => ['custom' => 'Custom message', 'label' => 'New nested label', 'options' => ['first' => 'First option']],
    ]);
})->with(['messages' => 'messages.php', 'validation' => 'validation.php']);

test('resolves scalar PHP source values against the translation dictionary', function (): void {
    writePublisherPackage('tests/translations', [], ['values.php' => '{locale}/values.php'], [
        'source/values.php'       => ['boolean' => false, 'float' => 1.5, 'null' => null],
        'locales/fr/default.json' => ['Zero', 'One', '' => 'Empty'],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire(lang_path('fr/values.php')))->toBe([
        'boolean' => 'Zero',
        'float'   => 'One',
        'null'    => 'Empty',
    ]);
});

test('preserves non-string translation values with or without smart punctuation', function (bool $enabled): void {
    config()->set('localization_punctuation.enabled', $enabled);

    writePublisherPackage('tests/translations', [], ['values.php' => '{locale}/values.php'], [
        'source/values.php' => [
            'boolean'             => false,
            'count'               => 12,
            'fraction'            => 1.5,
            'group'               => 'Group',
            'missing'             => null,
            'translated_boolean'  => 'Boolean',
            'translated_fraction' => 'Fraction',
        ],
        'locales/fr/default.json' => ['Group' => ['item' => 'Item'], 'Boolean' => false, 'Fraction' => 1.5],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire(lang_path('fr/values.php')))->toBe([
        'boolean'             => false,
        'count'               => 12,
        'fraction'            => 1.5,
        'group'               => ['item' => 'Item'],
        'missing'             => null,
        'translated_boolean'  => false,
        'translated_fraction' => 1.5,
    ]);
})->with(['enabled' => true, 'disabled' => false]);

test('rejects non-scalar PHP source values before writing the corresponding translation', function (): void {
    $target = lang_path('fr/messages.php');

    writePublisherPackage('tests/translations', [], ['messages.php' => '{locale}/messages.php'], [
        'source/messages.php' => ['message' => new stdClass],
    ]);
    writePublisherFiles([$target => ['message' => 'Keep this translation']]);

    expect(fn () => artisan('lang:update')->run())
        ->toThrow(InvalidTranslationKeyException::class, 'Translation keys must be scalar or null.');

    expect(File::getRequire($target))->toBe(['message' => 'Keep this translation']);
});

test('publishes valid entries alongside a non-object plugin entry', function (): void {
    $directory = installPublisherPackage('tests/translations');

    writePublisherFiles([
        "$directory/laravel_lang.json" => ['plugins' => [null, [
            'files' => [['source' => 'messages.php', 'target' => '{locale}/messages.php']],
        ]]],
        "$directory/source/messages.php"     => ['greeting' => 'Hello'],
        "$directory/locales/fr/default.json" => ['Hello' => 'Bonjour'],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire(lang_path('fr/messages.php')))->toBe(['greeting' => 'Bonjour']);
});

test('discovers only manifests in their registered Composer package directories', function (): void {
    $custom       = publisherPath('vendor/custom/language-pack');
    $registered   = publisherPath('vendor/tests/registered');
    $unregistered = publisherPath('vendor/tests/unregistered');
    $different    = publisherPath('vendor/tests/different');
    $installed    = publisherPath('installed/different');
    $nonFile      = installPublisherPackage('tests/non-file-manifest');

    File::ensureDirectoryExists("$nonFile/laravel_lang.json");

    writePublisherFiles([
        "$custom/laravel_lang.json"       => ['plugins' => []],
        "$registered/laravel_lang.json"   => ['plugins' => []],
        "$unregistered/laravel_lang.json" => ['plugins' => []],
        "$different/laravel_lang.json"    => ['plugins' => []],
        "$installed/laravel_lang.json"    => ['plugins' => []],
    ]);
    $customName = PHP_OS_FAMILY === 'Windows' && is_dir(publisherPath('vendor/custom/LANGUAGE-PACK'))
        ? 'LANGUAGE-PACK'
        : 'language-pack';

    registerPublisherPackage('tests/custom', publisherPath("vendor/custom/./$customName"));
    registerPublisherPackage('tests/registered', $registered);
    registerPublisherPackage('tests/different', $installed);

    $directories = array_keys(app(PluginCollector::class)->find());

    expect(array_map(realpath(...), $directories))->toBe([realpath($installed), realpath($custom), realpath($registered)]);
});

test('discovers a registered package only through its recorded directory', function (): void {
    $package = publisherPath('vendor/tests/registered');
    $alias   = publisherPath('vendor/tests/alias');

    writePublisherFiles(["$package/laravel_lang.json" => ['plugins' => []]]);
    registerPublisherPackage('tests/registered', $package);
    linkPublisherDirectory($alias, $package);

    try {
        $directories = array_keys(app(PluginCollector::class)->find());

        expect(array_map(basename(...), $directories))->toBe(['registered']);
    } finally {
        unlinkPublisherDirectory($alias);
    }
});

test('ignores manifests from packages Composer does not list as installed', function (): void {
    $directory = publisherPath('vendor/tests/uninstalled');

    writePublisherFiles([
        "$directory/laravel_lang.json" => ['plugins' => [['files' => [
            ['source' => 'messages.php', 'target' => '{locale}/uninstalled.php'],
        ]]]],
        "$directory/source/messages.php" => ['greeting' => 'Hello'],
    ]);

    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(lang_path('sv/uninstalled.php'))->not->toBeFile();
});

test('rejects linked manifests in installed packages', function (bool $dangling): void {
    $package  = installPublisherPackage('tests/linked-manifest');
    $manifest = "$package/laravel_lang.json";
    $target   = publisherPath('external-manifest.json');

    File::ensureDirectoryExists($package);

    if (! $dangling) {
        writePublisherFiles([$target => ['plugins' => []]]);
    }

    if (! @symlink($target, $manifest)) {
        test()->markTestSkipped('Creating file symlinks is unavailable on this system.');
    }

    try {
        expect(fn () => artisan('lang:add', ['locales' => ['sv']])->run())
            ->toThrow(InvalidTranslationPathException::class);
    } finally {
        File::delete($manifest);
    }
})->with(['existing target' => false, 'dangling target' => true]);

test('updates translations from project manifests based on the root project and force configuration', function (
    array $requirements,
    array $forced,
    bool $expected,
): void {
    config()->set('localization_main.force', $forced);

    writePublisherPackage('tests/project', ['project' => true] + $requirements, [
        'project.php' => '{locale}/project.php',
    ], [
        'source/project.php'      => ['message' => 'Hello'],
        'locales/fr/default.json' => ['Hello' => 'Bonjour'],
    ]);

    artisan('lang:update')->assertSuccessful()->run();

    $path = lang_path('fr/project.php');

    if ($expected) {
        expect(File::getRequire($path))->toBe(['message' => 'Bonjour']);
    } else {
        expect($path)->not->toBeFile();
    }
})->with([
    'no project name'         => [[], [], true],
    'root project'            => [['vendor' => 'laravel-lang/mona'], [], true],
    'installed dependency'    => [['vendor' => 'composer/semver'], [], false],
    'forced non-root project' => [['vendor' => 'tests/other-project'], ['tests/other-project'], true],
]);

test('updates nested JSON translations and skips empty sources and excluded styles', function (): void {
    config()->set([
        'localization_main.styles' => ['default', 'formal'],
        'localization_main.skip'   => ['*/tests/translations/locales/fr/formal.json'],
    ]);

    writePublisherPackage('tests/translations', [], [
        'nested.json' => '{locale}/nested.json',
        'empty.php'   => '{locale}/empty.php',
    ], [
        'source/nested.json'      => ['menu' => ['hello' => 'Hello', 'bye' => 'Bye']],
        'source/empty.php'        => [],
        'locales/fr/default.json' => ['Hello' => 'Bonjour', 'Bye' => 'Au revoir'],
        'locales/fr/formal.json'  => ['Hello' => 'Salutations'],
    ]);

    $path = lang_path('fr/nested.json');
    writePublisherFiles([$path => ['menu' => ['hello' => 'Previous greeting', 'tooltip' => 'Custom tooltip']]]);

    artisan('lang:update')->assertSuccessful()->run();

    expect(File::json($path))->toEqual([
        'menu' => ['hello' => 'Bonjour', 'bye' => 'Au revoir', 'tooltip' => 'Custom tooltip'],
    ])->and(lang_path('fr/empty.php'))->not->toBeFile();
});

test('rejects invalid translation plugin manifests', function (array $plugin, string $message): void {
    writePublisherPackage('tests/invalid', $plugin + ['vendor' => 'composer/semver'], [], []);

    expect(fn () => app(PluginCollector::class)->find())
        ->toThrow(InvalidTranslationPluginException::class, $message);
})->with([
    'vendor' => [
        ['vendor' => []],
        'The translation plugin vendor must be a string or null.',
    ],
    'version' => [
        ['version' => []],
        'The translation plugin version must be a string or null.',
    ],
    'source' => [
        ['files' => [['source' => false, 'target' => '{locale}/messages.php']]],
        'A translation plugin file must have a string source path.',
    ],
    'target' => [
        ['files' => [['source' => 'messages.php', 'target' => false]]],
        'A translation plugin file must have a string target path.',
    ],
]);

test('rejects nonportable paths and mismatched formats in installed manifests', function (string $source, string $target): void {
    writePublisherPackage('tests/invalid', [], [$source => $target], []);

    expect(fn () => artisan('lang:update')->run())->toThrow(InvalidTranslationPathException::class)
        ->and(lang_path())->not->toBeDirectory();
})->with([
    'empty source'             => ['', '{locale}/messages.php'],
    'absolute source'          => ['/messages.php', '{locale}/messages.php'],
    'dot source segment'       => ['./messages.php', '{locale}/messages.php'],
    'parent source segment'    => ['nested/../messages.php', '{locale}/messages.php'],
    'source backslash'         => ['nested\\messages.php', '{locale}/messages.php'],
    'source format'            => ['messages.txt', '{locale}/messages.php'],
    'missing source'           => ['missing.php', '{locale}/messages.php'],
    'empty target segment'     => ['messages.php', '{locale}//messages.php'],
    'drive target'             => ['messages.php', 'C:/{locale}/messages.php'],
    'parent target segment'    => ['messages.php', '{locale}/../messages.php'],
    'target without locale'    => ['messages.php', 'messages.php'],
    'unsupported target'       => ['messages.php', '{locale}/messages.txt'],
    'mismatched target format' => ['messages.php', '{locale}/messages.json'],
    'target device name'       => ['messages.php', '{locale}/NUL.php'],
    'target trailing space'    => ['messages.php', '{locale} /messages.php'],
]);

test('rejects linked directories in installed mapping paths', function (bool $source, bool $root): void {
    $package   = publisherPath('vendor/tests/linked');
    $shared    = $this->publisherRoot . '/shared';
    $directory = $source ? ($root ? "$package/source" : "$package/source/nested") : lang_path('de');
    $file      = "$shared/messages.json";
    $filename  = $source && ! $root ? 'nested/messages.json' : 'messages.json';

    writePublisherPackage('tests/linked', [], [$filename => '{locale}/messages.json'], $source ? [] : [
        'source/messages.json' => ['Hello' => 'Hello'],
    ]);
    writePublisherFiles([$file => ['Hello' => 'Original']]);
    linkPublisherDirectory($directory, $shared);

    try {
        expect(fn () => artisan('lang:update')->run())
            ->toThrow(InvalidTranslationPathException::class, 'must not pass through a filesystem link')
            ->and(File::json($file))->toBe(['Hello' => 'Original'])
            ->and(lang_path('fr/messages.json'))->not->toBeFile();
    } finally {
        unlinkPublisherDirectory($directory);
    }
})->with([
    'source root'    => [true, true],
    'source subpath' => [true, false],
    'target subpath' => [false, false],
]);

test('rejects linked dictionary directories without reading their content', function (bool $library): void {
    $package   = publisherPath('vendor/tests/dictionaries');
    $directory = $library ? installPublisherPackage('laravel-lang/library') . '/locales' : "$package/locales";
    $shared    = $this->publisherRoot . '/shared';
    $file      = "$shared/de/default.json";

    writePublisherPackage('tests/dictionaries', [], ['messages.json' => '{locale}.json'], [
        'source/messages.json' => ['Hello' => 'Hello'],
    ]);
    writePublisherFiles([$file => ['Hello' => 'Shared']]);
    linkPublisherDirectory($directory, $shared);

    try {
        expect(fn () => artisan('lang:update')->run())
            ->toThrow(InvalidTranslationPathException::class, 'must not pass through a filesystem link')
            ->and(lang_path('de.json'))->not->toBeFile()
            ->and(File::json($file))->toBe(['Hello' => 'Shared']);
    } finally {
        unlinkPublisherDirectory($directory);
    }
})->with(['installed package' => false, 'library' => true]);

test('publishes translations from the linked root of a Composer path repository', function (): void {
    $package   = installPublisherPackage('tests/linked');
    $directory = $this->publisherRoot . '/local-package';

    writePublisherFiles([
        "$directory/laravel_lang.json" => ['plugins' => [['files' => [
            ['source' => 'nested/messages.JSON', 'target' => '{locale}/messages.JSON'],
        ]]]],
        "$directory/locales/de/default.json" => ['Hello' => 'Hallo'],
    ]);
    File::ensureDirectoryExists("$directory/source/nested");
    File::put("$directory/source/nested/messages.JSON", '{"Hello":"Hello"}');
    linkPublisherDirectory($package, $directory);

    try {
        artisan('lang:update')->assertSuccessful()->run();

        expect(File::json(lang_path('de/messages.JSON')))->toBe(['Hello' => 'Hallo']);
    } finally {
        unlinkPublisherDirectory($package);
    }
});

test('rolls back publication when a file is written only in part and succeeds on retry', function (string $command): void {
    writePublisherPackage('tests/translations', [], [
        'messages.php' => '{locale}/messages.php',
        'second.php'   => '{locale}/messages.php',
        'new.php'      => '{locale}/nested/new.php',
        'failure.json' => '{locale}.json',
    ], [
        'source/messages.php' => ['message' => 'From the package'],
        'source/second.php'   => ['message' => 'From the second mapping'],
        'source/new.php'      => ['message' => 'New translation'],
        'source/failure.json' => ['Failure probe' => 'From the package'],
    ]);

    $existing = lang_path('de/messages.php');
    writePublisherFiles([$existing => ['message' => 'Original']]);
    $original = File::get($existing);
    $options  = $command === 'lang:add' ? ['locales' => ['sv']] : [];

    $this->partialMock(Filesystem::class)
        ->shouldReceive('put')
        ->once()
        ->with(Mockery::type('string'), Mockery::on(static fn (string $content): bool => str_contains($content, 'Failure probe')))
        ->andReturnUsing(static fn (string $path): false|int => file_put_contents($path, 'incomplete'));

    artisan($command, $options)->expectsOutputToContain('Unable to write the complete file')->assertFailed()->run();

    expect(File::get($existing))->toBe($original)
        ->and(lang_path('de/nested'))->not->toBeDirectory()
        ->and(lang_path('de.json'))->not->toBeFile()
        ->and(lang_path('sv'))->not->toBeDirectory()
        ->and(File::glob(lang_path('de/.mona-*')))->toBe([]);

    $this->instance(Filesystem::class, new Filesystem);

    artisan($command, $options)->assertSuccessful()->run();

    expect(File::getRequire($existing))->toBe(['message' => 'From the second mapping'])
        ->and(File::getRequire(lang_path('de/nested/new.php')))->toBe(['message' => 'New translation'])
        ->and(File::json(lang_path('de.json')))->toBe(['Failure probe' => 'From the package']);

    if ($command === 'lang:add') {
        expect(File::getRequire(lang_path('sv/messages.php')))->toBe(['message' => 'From the second mapping']);
    }
})->with(['lang:update', 'lang:add']);

test('rolls back earlier writes when an existing translation cannot be read', function (): void {
    writePublisherPackage('tests/translations', [], [
        'messages.php' => '{locale}/messages.php',
        'invalid.php'  => '{locale}/invalid.php',
    ], [
        'source/messages.php' => ['message' => 'From the package'],
        'source/invalid.php'  => ['probe' => 'Ready'],
    ]);

    $existing = lang_path('de/messages.php');
    $invalid  = lang_path('de/invalid.php');
    writePublisherFiles([$existing => ['message' => 'Original']]);
    $original = File::get($existing);
    File::put($invalid, '<?php return "not an array";');

    expect(fn () => artisan('lang:add', ['locales' => ['sv']])->run())
        ->toThrow(InvalidTranslationFileContentException::class)
        ->and(File::get($existing))->toBe($original)
        ->and(File::get($invalid))->toBe('<?php return "not an array";')
        ->and(lang_path('sv'))->not->toBeDirectory()
        ->and(File::glob(lang_path('de/.mona-*')))->toBe([]);

    writePublisherFiles([$invalid => ['custom' => 'Retained']]);
    artisan('lang:add', ['locales' => ['sv']])->assertSuccessful()->run();

    expect(File::getRequire($existing))->toBe(['message' => 'From the package'])
        ->and(File::getRequire($invalid))->toBe(['custom' => 'Retained', 'probe' => 'Ready']);
});

test('preserves independent edits and reports partial rollback after a later write fails', function (): void {
    writePublisherPackage('tests/rollback', [], [
        'messages.php' => '{locale}/messages.php',
        'changed.php'  => '{locale}/changed.php',
        'new.php'      => '{locale}/nested/new.php',
        'failure.json' => '{locale}.json',
    ], [
        'source/messages.php' => ['message' => 'Updated'],
        'source/changed.php'  => ['message' => 'Updated'],
        'source/new.php'      => ['message' => 'New translation'],
        'source/failure.json' => ['Failure probe' => 'Probe'],
    ]);

    $messages = lang_path('de/messages.php');
    $changed  = lang_path('de/changed.php');
    $nested   = lang_path('de/nested');
    $kept     = "$nested/keep.txt";
    writePublisherFiles([$messages => ['message' => 'Original'], $changed => ['message' => 'Previous']]);
    $original = File::get($messages);
    $previous = File::get($changed);
    $external = '<?php return ["custom" => "An independent edit during publication"];';

    $this->partialMock(Filesystem::class)
        ->shouldReceive('put')
        ->once()
        ->with(Mockery::type('string'), Mockery::on(static fn (string $content): bool => str_contains($content, 'Failure probe')))
        ->andReturnUsing(static function () use ($changed, $external, $kept): bool {
            file_put_contents($changed, $external);
            file_put_contents($kept, 'Keep the unrelated file');

            return false;
        });

    try {
        artisan('lang:update')->run();
        $this->fail('The command must report an incomplete rollback.');
    } catch (TranslationRollbackException $exception) {
        $backups = File::glob(lang_path('de/.mona-*.tmp'));

        expect($exception->getPrevious())->toBeInstanceOf(FileWriteException::class)
            ->and($exception->getMessage())->toContain('changed.php (backup:', 'nested')
            ->and($backups)->toHaveCount(1)
            ->and(File::get($backups[0]))->toBe($previous)
            ->and(File::get($messages))->toBe($original)
            ->and(File::get($changed))->toBe($external)
            ->and(File::get($kept))->toBe('Keep the unrelated file')
            ->and("$nested/new.php")->not->toBeFile()
            ->and(lang_path('de.json'))->not->toBeFile();
    }

    $this->instance(Filesystem::class, new Filesystem);
    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($changed))->toBe(['custom' => 'An independent edit during publication', 'message' => 'Updated'])
        ->and(File::getRequire("$nested/new.php"))->toBe(['message' => 'New translation'])
        ->and(File::get($kept))->toBe('Keep the unrelated file');
});

test('preserves newly linked destinations when publication and rollback fail', function (): void {
    writePublisherPackage('tests/linked-rollback', [], [
        'messages.php' => '{locale}/messages.php',
        'failure.json' => '{locale}.json',
    ], [
        'source/messages.php' => ['message' => 'Updated'],
        'source/failure.json' => ['Failure probe' => 'Probe'],
    ]);

    $messages = lang_path('de/messages.php');
    $blocked  = lang_path('de.json');
    $shared   = $this->publisherRoot . '/shared';
    $kept     = "$shared/keep.php";
    writePublisherFiles([$messages => ['message' => 'Original'], $kept => ['message' => 'Unrelated']]);
    $original = File::get($messages);

    $this->partialMock(Filesystem::class)
        ->shouldReceive('put')
        ->once()
        ->with(Mockery::type('string'), Mockery::on(static fn (string $content): bool => str_contains($content, 'Failure probe')))
        ->andReturnUsing(static function (string $temporary, string $contents) use ($messages, $blocked, $shared): false|int {
            File::delete($messages);
            linkPublisherDirectory($messages, $shared);
            linkPublisherDirectory($blocked, $shared);

            return file_put_contents($temporary, $contents);
        });

    try {
        artisan('lang:update')->run();
        $this->fail('The command must report an incomplete rollback.');
    } catch (TranslationRollbackException $exception) {
        $backups = File::glob(lang_path('de/.mona-*.tmp'));

        expect($exception->getPrevious())->toBeInstanceOf(FileWriteException::class)
            ->and($exception->getPrevious()->getMessage())->toContain('de.json')
            ->and($exception->getMessage())->toContain('messages.php (backup:')
            ->and($backups)->toHaveCount(1)
            ->and(File::get($backups[0]))->toBe($original)
            ->and(File::getRequire("$messages/keep.php"))->toBe(['message' => 'Unrelated'])
            ->and(File::getRequire("$blocked/keep.php"))->toBe(['message' => 'Unrelated'])
            ->and(File::glob(lang_path('.mona-*.tmp')))->toBe([]);
    } finally {
        foreach ([$messages, $blocked] as $path) {
            if (is_dir($path)) {
                unlinkPublisherDirectory($path);
            }
        }
    }
});

test('preserves a replacement link when publication cannot roll back a created directory', function (): void {
    writePublisherPackage('tests/linked-rollback', [], [
        'new.php'      => '{locale}/nested/new.php',
        'failure.json' => '{locale}.json',
    ], [
        'source/new.php'      => ['message' => 'New translation'],
        'source/failure.json' => ['Failure probe' => 'Probe'],
    ]);

    $nested   = lang_path('de/nested');
    $detached = publisherPath('previous-translations');
    $outside  = sys_get_temp_dir() . '/mona-publisher-' . bin2hex(random_bytes(8));
    $messages = ['message' => 'Keep the unrelated file'];
    $linked   = false;

    try {
        writePublisherFiles(["$outside/keep.php" => $messages]);
        $this->partialMock(Filesystem::class)
            ->shouldReceive('put')
            ->once()
            ->with(Mockery::type('string'), Mockery::on(static fn (string $content): bool => str_contains($content, 'Failure probe')))
            ->andReturnUsing(static function () use ($nested, $detached, $outside, &$linked): bool {
                expect(File::moveDirectory($nested, $detached))->toBeTrue();
                linkPublisherDirectory($nested, $outside);
                $linked = true;

                return false;
            });

        expect(fn () => artisan('lang:update')->run())
            ->toThrow(TranslationRollbackException::class, '/de/nested')
            ->and(File::getRequire("$outside/keep.php"))->toBe($messages)
            ->and("$detached/new.php")->toBeFile()
            ->and($nested)->toBeDirectory()
            ->and(lang_path('de.json'))->not->toBeFile();
    } finally {
        if ($linked) {
            unlinkPublisherDirectory($nested);
        }

        File::deleteDirectory($outside);
    }
});

test('preserves translations when a backup fails and succeeds on retry', function (bool $partial): void {
    writePublisherPackage('tests/backup', [], [
        'messages.php' => '{locale}/messages.php',
        'other.php'    => '{locale}/other.php',
    ], [
        'source/messages.php' => ['message' => 'Updated'],
        'source/other.php'    => ['message' => 'Updated'],
    ]);

    $messages = lang_path('de/messages.php');
    $other    = lang_path('de/other.php');
    writePublisherFiles([$messages => ['message' => 'Original'], $other => ['message' => 'Previous']]);
    $original = File::get($messages);
    $previous = File::get($other);

    $this->partialMock(Filesystem::class)
        ->shouldReceive('copy')
        ->once()
        ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', $other)), Mockery::type('string'))
        ->andReturnUsing(static function (string $path, string $backup) use ($partial): bool {
            if ($partial) {
                file_put_contents($backup, 'Incomplete backup');
            }

            return $partial;
        });

    artisan('lang:update')->expectsOutputToContain('Unable to write the complete file')->assertFailed()->run();

    expect(File::get($messages))->toBe($original)
        ->and(File::get($other))->toBe($previous)
        ->and(File::glob(lang_path('de/.mona-*.tmp')))->toBe([]);

    $this->instance(Filesystem::class, new Filesystem);
    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($messages))->toBe(['message' => 'Updated'])
        ->and(File::getRequire($other))->toBe(['message' => 'Updated']);
})->with(['copy fails' => false, 'copy reports success with fewer bytes' => true]);

test('rolls back publication when a newly created destination directory disappears', function (): void {
    writePublisherPackage('tests/directory', [], [
        'messages.php' => '{locale}/messages.php',
        'new.php'      => '{locale}/nested/new.php',
    ], [
        'source/messages.php' => ['message' => 'Updated'],
        'source/new.php'      => ['message' => 'New translation'],
    ]);

    $messages = lang_path('de/messages.php');
    $nested   = lang_path('de/nested');
    writePublisherFiles([$messages => ['message' => 'Original']]);
    $original = File::get($messages);

    $this->partialMock(Filesystem::class)
        ->shouldReceive('makeDirectory')
        ->once()
        ->with(Mockery::on(static fn (string $path): bool => str_replace('\\', '/', $path) === str_replace('\\', '/', $nested)), 0o755, false, true)
        ->andReturnUsing(static function (string $path): bool {
            mkdir($path);
            rmdir($path);

            return true;
        });

    artisan('lang:update')->expectsOutputToContain('Unable to write the complete file')->assertFailed()->run();

    expect(File::get($messages))->toBe($original)
        ->and($nested)->not->toBeDirectory()
        ->and(File::glob(lang_path('de/.mona-*.tmp')))->toBe([]);

    $this->instance(Filesystem::class, new Filesystem);
    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($messages))->toBe(['message' => 'Updated'])
        ->and(File::getRequire("$nested/new.php"))->toBe(['message' => 'New translation']);
});

test('preserves translations when a target is an existing directory and succeeds on retry', function (string $filename): void {
    if ($filename === 'Messages.php' && PHP_OS_FAMILY !== 'Windows') {
        $this->markTestSkipped('This regression needs Windows file paths.');
    }

    writePublisherPackage('tests/translations', [], [
        'first.php'   => "{locale}/$filename",
        'second.php'  => '{locale}/messages.php',
        'blocked.php' => '{locale}/blocked.php',
    ], [
        'source/first.php'   => ['message' => 'First'],
        'source/second.php'  => ['message' => 'Second'],
        'source/blocked.php' => ['message' => 'Third'],
    ]);

    $existing = lang_path('de/messages.php');
    $kept     = lang_path('de/blocked.php/keep.php');
    writePublisherFiles([$existing => ['message' => 'Original'], $kept => ['message' => 'Unrelated']]);
    $original = File::get($existing);

    artisan('lang:update')->assertFailed()->run();

    expect(File::get($existing))->toBe($original)
        ->and(basename(realpath($existing)))->toBe('messages.php')
        ->and(File::getRequire($kept))->toBe(['message' => 'Unrelated'])
        ->and(File::glob(lang_path('de/.mona-*')))->toBe([]);

    File::deleteDirectory(dirname($kept));
    artisan('lang:update')->assertSuccessful()->run();

    expect(File::getRequire($existing))->toBe(['message' => 'Second'])
        ->and(basename(realpath($existing)))->toBe('messages.php')
        ->and(File::getRequire(lang_path('de/blocked.php')))->toBe(['message' => 'Third']);
})->with(['same file name' => 'messages.php', 'Windows case-insensitive file name' => 'Messages.php']);

function publisherTranslationPaths(string $locale): array
{
    return [
        lang_path("$locale/messages.php"),
        lang_path("$locale.json"),
        lang_path("vendor/demo/$locale/messages.php"),
        lang_path("vendor/demo/$locale.json"),
    ];
}

function publisherPath(string $relative): string
{
    return test()->publisherRoot . '/' . $relative;
}

function writePublisherPackage(string $package, array $requirements, array $targets, array $files): void
{
    $directory = installPublisherPackage($package);
    $entries   = [];

    foreach ($targets as $source => $target) {
        $entries[] = ['source' => $source, 'target' => $target];
    }

    $manifest = ['plugins' => [$requirements + ['files' => $entries]]];
    foreach (['laravel_lang.json' => $manifest] + $files as $path => $content) {
        writePublisherFiles(["$directory/$path" => $content]);
    }
}

function registerPublisherPackage(string $package, string $path): void
{
    $test      = test();
    $installed = $test->publisherComposerData;

    $installed['versions'][$package] = [
        'pretty_version'  => '1.0.0',
        'version'         => '1.0.0.0',
        'type'            => 'library',
        'install_path'    => $path,
        'aliases'         => [],
        'dev_requirement' => true,
    ];

    $test->publisherComposerData = $installed;

    InstalledVersions::reload($installed);
}

function installPublisherPackage(string $package): string
{
    $directory = publisherPath("vendor/$package");

    registerPublisherPackage($package, $directory);

    return $directory;
}

function writePublisherFiles(array $files): void
{
    foreach ($files as $path => $content) {
        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_ends_with($path, '.json')
            ? json_encode($content, JSON_THROW_ON_ERROR)
            : '<?php return ' . var_export($content, true) . ';');
    }
}

function linkPublisherDirectory(string $path, string $target): void
{
    File::ensureDirectoryExists(dirname($path));

    if (PHP_OS_FAMILY === 'Windows') {
        (new Process([
            'powershell.exe',
            '-NoProfile',
            '-NonInteractive',
            '-Command',
            'New-Item -ItemType Junction -Path $env:MONA_LOCALE_LINK -Target $env:MONA_LOCALE_TARGET -ErrorAction Stop',
        ], env: ['MONA_LOCALE_LINK' => $path, 'MONA_LOCALE_TARGET' => $target]))->mustRun();
    } elseif (! @symlink($target, $path)) {
        test()->markTestSkipped('Creating directory symlinks is unavailable on this system.');
    }
}

function unlinkPublisherDirectory(string $path): void
{
    clearstatcache(true, $path);

    if (@lstat($path) !== false) {
        PHP_OS_FAMILY === 'Windows' ? rmdir($path) : File::delete($path);
    }
}
