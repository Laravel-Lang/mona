<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use LaravelLang\Config\Services\ModelLangConfig;
use LaravelLang\Exceptions\InvalidModelClassException;
use LaravelLang\Exceptions\InvalidModelCommandInputException;
use LaravelLang\Filesystem\Filesystem;
use LaravelLang\Models\Console\ModelsHelperCommand;
use LaravelLang\Models\Eloquent\Translation;
use LaravelLang\Models\Generators\HelperGenerator;
use Symfony\Component\Process\Process;
use Workbench\App\Models\TestModel;
use Workbench\App\Models\User;

use function Pest\Laravel\artisan;

test('generate many models', function (): void {
    $directory = base_path() . '/mona-helpers-' . Str::uuid();
    $path      = "$directory/_ide_helper_models_" . hash('xxh128', TestModel::class) . '.php';

    config(['localization_models.helpers' => $directory]);

    try {
        artisan(ModelsHelperCommand::class)->assertSuccessful()->run();

        expect($path)->toBeReadableFile();
        expect(file_get_contents($path))->toMatchSnapshot();
    } finally {
        File::deleteDirectory($directory);
    }
});

test('generate one model', function (): void {
    $path = sprintf(
        '%s/_ide_helper_models_%s.php',
        app(ModelLangConfig::class)->helpers,
        hash('xxh128', TestModel::class)
    );

    artisan(ModelsHelperCommand::class, [
        'model' => TestModel::class,
    ])->assertSuccessful()->run();

    expect($path)->toBeReadableFile();

    expect(file_get_contents($path))->toMatchSnapshot();
});

test('direct helper generation writes to the configured project directory', function (): void {
    $directory = base_path('mona-direct-helper-' . Str::uuid());
    $path      = "$directory/_ide_helper_models_" . hash('xxh128', TestModel::class) . '.php';

    config(['localization_models.helpers' => $directory]);

    try {
        (new HelperGenerator(TestModel::class, [], app(Filesystem::class)))->generate();

        expect(File::get($path))->toContain('class TestModel extends Model', '$title', '$description');
    } finally {
        File::deleteDirectory($directory);
    }
});

test('full regeneration only removes generated files directly in the helper directory', function (): void {
    $path    = base_path() . '/mona-helpers-[' . Str::uuid() . ']';
    $stale   = "$path/_ide_helper_models_stale.php";
    $current = "$path/_ide_helper_models_" . hash('xxh128', TestModel::class) . '.php';
    $kept    = [
        "$path/notes.php",
        "$path/_ide_helper_models_notes.txt",
        "$path/_ide_helper_models_directory.php/_ide_helper_models_nested.php",
    ];

    try {
        foreach ([$stale, $current, ...$kept] as $file) {
            File::ensureDirectoryExists(dirname($file));
            File::put($file, 'Existing content');
        }

        config(['localization_models.helpers' => $path]);

        artisan(ModelsHelperCommand::class)->assertSuccessful()->run();

        expect($stale)->not->toBeFile()
            ->and(File::get($current))->not->toBe('Existing content');

        foreach ($kept as $file) {
            expect($file)->toBeReadableFile()->and(File::get($file))->toBe('Existing content');
        }
    } finally {
        File::deleteDirectory($path);
    }
});

test('full regeneration rejects a file at the helper directory path', function (): void {
    $path = base_path() . '/mona-helpers-' . Str::uuid();
    File::put($path, 'Existing content');

    try {
        config(['localization_models.helpers' => $path . '/']);

        artisan(ModelsHelperCommand::class)->expectsOutputToContain('IDE helper directory')->assertFailed()->run();

        expect(File::get($path))->toBe('Existing content');
    } finally {
        File::delete($path);
    }
});

test('full regeneration preserves stale helpers if a destination is a directory', function (): void {
    $directory = base_path('mona-blocked-helper-' . Str::uuid());
    $path      = "$directory/_ide_helper_models_" . hash('xxh128', TestModel::class) . '.php';
    $stale     = "$directory/_ide_helper_models_stale.php";

    try {
        File::ensureDirectoryExists($path);
        File::put($stale, 'Existing helper');
        config(['localization_models.helpers' => $directory]);

        artisan(ModelsHelperCommand::class)->expectsOutputToContain('must be a regular file')->assertFailed()->run();

        expect($path)->toBeDirectory()
            ->and(File::get($stale))->toBe('Existing helper');
    } finally {
        File::deleteDirectory($directory);
    }
});

test('full regeneration reports a stale helper file that cannot be removed', function (): void {
    $path    = base_path() . '/mona-helpers-' . Str::uuid();
    $stale   = "$path/_ide_helper_models_stale.php";
    $windows = PHP_OS_FAMILY === 'Windows';
    $blocked = $windows ? $stale : $path;

    try {
        File::ensureDirectoryExists($path);
        File::put($stale, 'Existing content');
        expect(chmod($blocked, $windows ? 0o444 : 0o555))->toBeTrue();

        if (is_writable($blocked)) {
            test()->markTestSkipped('This environment can write to the read-only fixture.');
        }

        config(['localization_models.helpers' => $path]);

        artisan(ModelsHelperCommand::class)->expectsOutputToContain('Unable to remove the IDE helper file')->assertFailed()->run();

        expect(File::get($stale))->toBe('Existing content')
            ->and(File::files($path))->toHaveCount(1);
    } finally {
        if (file_exists($blocked)) {
            chmod($blocked, 0o755);
        }

        File::deleteDirectory($path);
    }
});

test('full regeneration rejects a linked helper directory', function (string $suffix): void {
    $path   = base_path() . '/mona-helpers-' . Str::uuid();
    $target = "$path/target";
    $link   = "$path/helpers";
    $stale  = "$target/_ide_helper_models_stale.php";

    try {
        File::ensureDirectoryExists($target);
        File::put($stale, 'Existing content');

        if (PHP_OS_FAMILY === 'Windows') {
            (new Process([
                'powershell.exe',
                '-NoProfile',
                '-NonInteractive',
                '-Command',
                'New-Item -ItemType Junction -Path $env:MONA_HELPERS_LINK -Target $env:MONA_HELPERS_TARGET -ErrorAction Stop',
            ], env: ['MONA_HELPERS_LINK' => $link, 'MONA_HELPERS_TARGET' => $target]))->mustRun();
        } elseif (! @symlink($target, $link)) {
            test()->markTestSkipped('Creating directory symlinks is unavailable on this system.');
        }

        config(['localization_models.helpers' => $link . $suffix]);

        artisan(ModelsHelperCommand::class)->expectsOutputToContain('IDE helper directory')->assertFailed()->run();

        expect(File::get($stale))->toBe('Existing content');
    } finally {
        if (PHP_OS_FAMILY === 'Windows') {
            @rmdir($link);
        } else {
            File::delete($link);
        }

        if (realpath($link) === false && ! is_link($link)) {
            File::deleteDirectory($path);
        }
    }
})->with(['', '/', '/./']);

test('full regeneration refuses to clean a helper directory outside the project', function (): void {
    $outside = sys_get_temp_dir() . '/mona-helpers-outside-' . Str::uuid();
    $stale   = "$outside/_ide_helper_models_stale.php";

    try {
        File::ensureDirectoryExists($outside);
        File::put($stale, 'Existing content');
        config(['localization_models.helpers' => $outside]);

        artisan(ModelsHelperCommand::class)->expectsOutputToContain('escapes the project root')->assertFailed()->run();

        expect(File::get($stale))->toBe('Existing content')
            ->and(File::files($outside))->toHaveCount(1);
    } finally {
        File::deleteDirectory($outside);
    }
});

test('model discovery refuses a linked directory before cleaning or generating helpers', function (): void {
    $path    = base_path('mona-model-discovery-' . Str::uuid());
    $outside = sys_get_temp_dir() . '/mona-model-discovery-' . Str::uuid();
    $link    = "$path/models/linked";
    $stale   = "$path/helpers/_ide_helper_models_stale.php";

    try {
        File::ensureDirectoryExists($path . '/models');
        File::ensureDirectoryExists(dirname($stale));
        File::ensureDirectoryExists($outside);
        File::put($stale, 'Existing helper');
        File::put($outside . '/sentinel.php', '<?php // Outside the project');

        if (PHP_OS_FAMILY === 'Windows') {
            (new Process([
                'powershell.exe',
                '-NoProfile',
                '-NonInteractive',
                '-Command',
                'New-Item -ItemType Junction -Path $env:MONA_MODELS_LINK -Target $env:MONA_MODELS_TARGET -ErrorAction Stop',
            ], env: ['MONA_MODELS_LINK' => $link, 'MONA_MODELS_TARGET' => $outside]))->mustRun();
        } elseif (! @symlink($outside, $link)) {
            test()->markTestSkipped('Creating directory symlinks is unavailable on this system.');
        }

        config([
            'localization_models.directories' => [$path . '/models'],
            'localization_models.helpers'     => $path . '/helpers',
        ]);

        artisan(ModelsHelperCommand::class)->expectsOutputToContain('escapes the project root')->assertFailed()->run();

        expect(File::get($stale))->toBe('Existing helper')
            ->and(File::get($outside . '/sentinel.php'))->toBe('<?php // Outside the project');
    } finally {
        if (PHP_OS_FAMILY === 'Windows') {
            @rmdir($link);
        } else {
            File::delete($link);
        }

        if (realpath($link) === false && ! is_link($link)) {
            File::deleteDirectory($path);
        }

        File::deleteDirectory($outside);
    }
});

test('rejects a non-string model argument when generating helpers', function (): void {
    artisan(ModelsHelperCommand::class, ['model' => 123])->run();
})->throws(InvalidModelCommandInputException::class, 'The model argument must be a class name.');

test('rejects an invalid translation class when generating helpers', function (string $suffix): void {
    config(['localization_models.suffix' => $suffix]);

    expect(fn () => artisan(ModelsHelperCommand::class, ['model' => User::class])->run())
        ->toThrow(InvalidModelClassException::class, sprintf('Model `%s%s` must extend `%s`.', User::class, $suffix, Translation::class));
})->with([
    'class does not extend the translation model' => [''],
    'translation class is missing'                => ['MissingTranslation'],
]);
