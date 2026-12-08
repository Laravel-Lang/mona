<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use LaravelLang\Exceptions\ModelGenerationException;
use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Filesystem\Filesystem as MonaFilesystem;
use LaravelLang\Filesystem\ProjectPath;
use LaravelLang\Models\Eloquent\Translation;
use LaravelLang\Models\Generators\MigrationGenerator;
use Symfony\Component\Process\Process;

use function Pest\Laravel\artisan;

class ModelGenerationTestStorage
{
    public $context;

    public static bool $accessed = false;

    public function url_stat(string $path, int $flags): false
    {
        self::$accessed = true;

        return false;
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        self::$accessed = true;

        return false;
    }
}

class ModelGenerationTestInspection extends ProjectPath
{
    public function __construct(private readonly string $directory, private readonly bool $temporary) {}

    public function resolve(string $path, ?string $within = null): string
    {
        $resolved = parent::resolve($path, $within);

        if (dirname($resolved)                                === $this->directory
            && str_starts_with(basename($resolved), '.mona-') === $this->temporary
            && is_file($resolved)
            && filesize($resolved) > 0
        ) {
            throw SourcePathException::inspectionFailed($resolved);
        }

        return $resolved;
    }
}

function withFailingGenerationFixture(string $name, Closure $scenario, string $body = ''): void
{
    $files    = new Filesystem;
    $path     = base_path() . '/mona-model-failure-' . Str::uuid();
    $database = app()->databasePath();
    $source   = "$path/models/$name.php";
    $model    = 'App\\Models\\' . $name;
    $original = "<?php\nnamespace App\\Models;\nclass $name extends \\Illuminate\\Database\\Eloquent\\Model {{$body}\n}\n";

    try {
        $files->ensureDirectoryExists($path . '/models');
        $files->ensureDirectoryExists($path . '/database/migrations');
        $files->put($source, $original);
        require $source;

        app()->useDatabasePath($path . '/database');
        config([
            'localization_models.directories' => [$path . '/models'],
            'localization_models.helpers'     => $path . '/helpers',
        ]);

        $scenario($files, $path, $source, $model, $original);
    } finally {
        app()->useDatabasePath($database);
        $files->deleteDirectory($path);
    }
}

test('generation rejects reserved or repeated column options before changing any files', function (string $name, array $columns, string $message): void {
    withFailingGenerationFixture($name, function (Filesystem $files, string $path, string $source, string $model, string $original) use ($columns, $message): void {
        expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => $columns]))->toBe(1)
            ->and(Artisan::output())->toContain($message)
            ->and($files->get($source))->toBe($original)
            ->and($files->files($path . '/models', hidden: true))->toHaveCount(1)
            ->and($files->files($path . '/database/migrations', hidden: true))->toBeEmpty()
            ->and($path . '/helpers')->not->toBeDirectory();
    });
})->with([
    'locale'                  => ['ReservedLocale', ['locale'], 'Column [locale] is reserved'],
    'primary key'             => ['ReservedId', ['id'], 'Column [id] is reserved'],
    'foreign key'             => ['ReservedItemId', ['item_id'], 'Column [item_id] is reserved'],
    'uppercase reserved name' => ['ReservedUppercase', ['LOCALE'], 'Column [LOCALE] is reserved'],
    'duplicate'               => ['RepeatedColumn', ['title', 'title'], 'Column [title] is listed more than once'],
    'mixed-case duplicate'    => ['RepeatedColumnMixedCase', ['title', 'Title'], 'Column [Title] is listed more than once'],
]);

test('generation validates columns collected through prompts before changing any files', function (): void {
    withFailingGenerationFixture('RepeatedPromptColumn', function (Filesystem $files, string $path, string $source, string $model, string $original): void {
        artisan('make:model-translation', ['model' => $model])
            ->expectsQuestion('Enter a column name or press Enter for continue', 'summary')
            ->expectsQuestion('Enter a column name or press Enter for continue', 'summary')
            ->expectsQuestion('Enter a column name or press Enter for continue', null)
            ->expectsOutputToContain('Column [summary] is listed more than once')
            ->assertFailed()
            ->run();

        expect($files->get($source))->toBe($original)
            ->and($files->files($path . '/models', hidden: true))->toHaveCount(1)
            ->and($files->files($path . '/database/migrations', hidden: true))->toBeEmpty()
            ->and($path . '/helpers')->not->toBeDirectory();
    });
});

test('generation protects a companion name claimed by another model or source file', function (bool $validTranslation): void {
    $name = $validTranslation ? 'CompanionOutsideModelDirectory' : 'UnrelatedCompanionModel';

    withFailingGenerationFixture($name, function (Filesystem $files, string $path, string $source, string $model, string $original) use ($name, $validTranslation): void {
        $companion = "$path/{$name}Translation.php";
        $parent    = $validTranslation ? Translation::class : Model::class;
        $existing  = '<?php namespace App\\Models; class ' . $name . 'Translation extends \\' . $parent . ' {}';
        $files->put($companion, $existing);
        require $companion;

        expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
            ->and(Artisan::output())->toContain('already has a translation repository')
            ->and($files->get($source))->toBe($original)
            ->and($files->get($companion))->toBe($existing)
            ->and($files->files($path . '/database/migrations'))->toBeEmpty()
            ->and($path . '/helpers')->not->toBeDirectory();
    });
})->with([
    'companion class at another path'           => [true],
    'name claimed by a different kind of model' => [false],
]);

test('generation refuses ambiguous translation migrations without changing either file', function (): void {
    withFailingGenerationFixture('AmbiguousMigration', function (Filesystem $files, string $path, string $source, string $model, string $original): void {
        $migrations = [
            $path . '/database/migrations/2020_01_01_000000_create_ambiguous_migration_translations_table.php' => '<?php // First migration',
            $path . '/database/migrations/2021_01_01_000000_create_ambiguous_migration_translations_table.php' => '<?php // Second migration',
        ];

        foreach ($migrations as $file => $contents) {
            $files->put($file, $contents);
        }

        expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
            ->and(Artisan::output())->toContain('Multiple translation migrations already exist')
            ->and($files->get($source))->toBe($original)
            ->and($files->files($path . '/models'))->toHaveCount(1)
            ->and($path . '/helpers')->not->toBeDirectory();

        foreach ($migrations as $file => $contents) {
            expect($files->get($file))->toBe($contents);
        }
    });
});

test('generation preserves edits made to the model while preparing the migration', function (): void {
    $body = <<<'PHP'

        public function getTable()
        {
            file_put_contents(__FILE__, "\n// An edit made during generation\n", FILE_APPEND);

            return parent::getTable();
        }
        PHP;

    withFailingGenerationFixture('ModifiedDuringGeneration', function (Filesystem $files, string $path, string $source, string $model, string $original): void {
        expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
            ->and(Artisan::output())->toContain('changed during generation')
            ->and($files->get($source))->toBe($original . "\n// An edit made during generation\n")
            ->and($files->files($path . '/models'))->toHaveCount(1)
            ->and($files->files($path . '/database/migrations', hidden: true))->toBeEmpty();
    }, $body);
});

test('generation refuses stream storage before touching the stream or staging files', function (): void {
    withFailingGenerationFixture('StreamStorage', function (Filesystem $files, string $path, string $source, string $model, string $original): void {
        expect(stream_wrapper_register('monagen', ModelGenerationTestStorage::class))->toBeTrue();
        ModelGenerationTestStorage::$accessed = false;
        config(['localization_models.helpers' => 'monagen://helpers']);

        try {
            expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
                ->and(Artisan::output())->toContain('Unsafe relative path')
                ->and(ModelGenerationTestStorage::$accessed)->toBeFalse()
                ->and($files->get($source))->toBe($original)
                ->and($files->files($path . '/models', hidden: true))->toHaveCount(1)
                ->and($files->files($path . '/database/migrations', hidden: true))->toBeEmpty();
        } finally {
            stream_wrapper_unregister('monagen');
        }
    });
});

test('generation keeps column names literal in generated PHP', function (): void {
    withFailingGenerationFixture('LiteralColumnNames', function (Filesystem $files, string $path, string $source, string $model): void {
        $columns     = ["owner's name", '{{model}}', 'windows\title'];
        $translation = $model . 'Translation';
        config(['localization_models.directories' => [$source]]);

        expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => $columns]))->toBe(0, Artisan::output())
            ->and((new $translation)->getFillable())->toBe(['locale', ...$columns])
            ->and($files->files($path . '/database/migrations'))->toHaveCount(1);
    });
});

test('generation rejects a suffix that is not a PHP class name before writing artifacts', function (): void {
    withFailingGenerationFixture('InvalidModelSuffix', function (Filesystem $files, string $path, string $source, string $model, string $original): void {
        config(['localization_models.suffix' => 'Draft!']);

        artisan('make:model-translation', ['model' => $model, '--columns' => ['title']])
            ->expectsOutputToContain('Invalid translation model name [InvalidModelSuffixDraft!]')
            ->assertFailed()
            ->run();

        expect($files->get($source))->toBe($original)
            ->and($files->files("$path/models", hidden: true))->toHaveCount(1)
            ->and($files->files("$path/database/migrations", hidden: true))->toBeEmpty()
            ->and("$path/helpers")->not->toBeDirectory();
    });
});

test('direct migration generation rejects unsupported table names before writing', function (): void {
    withFailingGenerationFixture('InvalidMigrationSuffix', function (Filesystem $files, string $path, string $source, string $model): void {
        config(['localization_models.suffix' => 'Draft!']);
        $generator = new MigrationGenerator($model, ['title'], app(MonaFilesystem::class));

        expect($generator->generate(...))->toThrow(ModelGenerationException::class, 'Invalid translation table name')
            ->and($files->files("$path/database/migrations", hidden: true))->toBeEmpty();
    });
});

test('generation leaves all files intact when an artifact directory is outside the project', function (string $area): void {
    withFailingGenerationFixture('Outside' . ucfirst($area), function (Filesystem $files, string $path, string $source, string $model, string $original) use ($area): void {
        $outside = sys_get_temp_dir() . '/mona-model-outside-' . Str::uuid();

        try {
            $files->ensureDirectoryExists($outside . '/migrations');
            $files->put($outside . '/sentinel.txt', 'Existing content');

            if ($area === 'database') {
                app()->useDatabasePath($outside);
            } else {
                config(['localization_models.helpers' => $outside]);
            }

            expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
                ->and(Artisan::output())->toContain('escapes the project root')
                ->and($files->get($source))->toBe($original)
                ->and($files->files($outside, hidden: true))->toHaveCount(1)
                ->and($files->get($outside . '/sentinel.txt'))->toBe('Existing content')
                ->and($files->files($outside . '/migrations', hidden: true))->toBeEmpty()
                ->and($files->files($path . '/models', hidden: true))->toHaveCount(1)
                ->and($files->files($path . '/database/migrations', hidden: true))->toBeEmpty()
                ->and($path . '/helpers')->not->toBeDirectory();
        } finally {
            $files->deleteDirectory($outside);
        }
    });
})->with(['database', 'helpers']);

test('generation refuses a linked helper artifact before staging any outputs', function (): void {
    withFailingGenerationFixture('LinkedHelperArtifact', function (Filesystem $files, string $path, string $source, string $model, string $original): void {
        $target = "$path/helpers/target";
        $link   = "$path/helpers/_ide_helper_models_" . hash('xxh128', $model) . '.php';

        try {
            $files->ensureDirectoryExists($target);
            $files->ensureDirectoryExists(dirname($link));
            $files->put("$target/keep.txt", 'Existing contents');

            if (PHP_OS_FAMILY === 'Windows') {
                (new Process([
                    'powershell.exe',
                    '-NoProfile',
                    '-NonInteractive',
                    '-Command',
                    'New-Item -ItemType Junction -Path $env:MONA_MODELS_LINK -Target $env:MONA_MODELS_TARGET -ErrorAction Stop',
                ], env: ['MONA_MODELS_LINK' => $link, 'MONA_MODELS_TARGET' => $target]))->mustRun();
            } elseif (! @symlink($target, $link)) {
                test()->markTestSkipped('Creating directory symlinks is unavailable on this system.');
            }

            expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
                ->and(Artisan::output())->toContain('cannot be a symbolic link')
                ->and($files->get("$target/keep.txt"))->toBe('Existing contents')
                ->and($files->get($source))->toBe($original)
                ->and($files->files("$path/models", hidden: true))->toHaveCount(1)
                ->and($files->files("$path/database/migrations", hidden: true))->toBeEmpty()
                ->and($files->glob("$path/helpers/.mona-*"))->toBe([]);
        } finally {
            if (PHP_OS_FAMILY === 'Windows') {
                @rmdir($link);
            } else {
                $files->delete($link);
            }
        }
    });
});

test('generation preserves files it can no longer inspect during cleanup', function (bool $temporary): void {
    $name = $temporary ? 'UninspectableStage' : 'UninspectablePublication';

    withFailingGenerationFixture($name, function (Filesystem $files, string $path, string $source, string $model, string $original) use ($temporary): void {
        $migrations = "$path/database/migrations";
        $helpers    = "$path/helpers";
        $directory  = (new ProjectPath)->resolve($temporary ? $helpers : $migrations);
        $helper     = "$helpers/_ide_helper_models_" . hash('xxh128', $model) . '.php';

        if (! $temporary) {
            // Publishing fails here after the migration has already been published.
            $files->ensureDirectoryExists($helper);
        }

        app()->instance(ProjectPath::class, new ModelGenerationTestInspection($directory, $temporary));

        try {
            expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
                ->and(Artisan::output())->toContain($temporary ? 'Unable to inspect source files' : 'Unable to roll back generated files')
                ->and($files->get($source))->toBe($original)
                ->and($files->files("$path/models", hidden: true))->toHaveCount(1)
                ->and(is_file($helper))->toBeFalse()
                ->and($files->files($temporary ? $migrations : $helpers, hidden: true))->toBeEmpty();

            $remaining = $files->files($directory, hidden: true);

            expect($remaining)->toHaveCount(1);

            if ($temporary) {
                expect($remaining[0]->getFilename())->toStartWith('.mona-');
            } else {
                expect($remaining[0]->getFilename())->toEndWith('_create_uninspectable_publication_translations_table.php');
            }
        } finally {
            app()->forgetInstance(ProjectPath::class);
        }
    });
})->with([
    'temporary file can no longer be inspected'      => [true],
    'published migration can no longer be inspected' => [false],
]);

test('generation reports unavailable local files and cleans up earlier staging', function (string $area, string $diagnostic): void {
    if (PHP_OS_FAMILY === 'Windows') {
        test()->markTestSkipped('This test requires POSIX file permissions.');
    }

    $name = 'Unavailable' . ucfirst($area);

    withFailingGenerationFixture($name, function (Filesystem $files, string $path, string $source, string $model, string $original) use ($area, $diagnostic): void {
        $migration = "$path/database/migrations/2020_01_01_000000_create_unavailable_migration_translations_table.php";
        $blocked   = match ($area) {
            'migration' => $migration,
            'directory' => "$path/blocked",
            'stage'     => "$path/helpers",
        };

        if ($area === 'migration') {
            $files->put($blocked, '<?php // Existing migration');
        } else {
            $files->ensureDirectoryExists($blocked);
        }

        if ($area === 'directory') {
            config(['localization_models.helpers' => "$blocked/helpers"]);
        }

        try {
            expect(chmod($blocked, $area === 'migration' ? 0o000 : 0o555))->toBeTrue();
            clearstatcache(true, $blocked);

            if ($area === 'migration' ? is_readable($blocked) : is_writable($blocked)) {
                test()->markTestSkipped('This process can access the restricted fixture.');
            }

            expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
                ->and(Artisan::output())->toContain($diagnostic)
                ->and($files->get($source))->toBe($original)
                ->and($files->files("$path/models", hidden: true))->toHaveCount(1)
                ->and($files->files("$path/database/migrations", hidden: true))->toHaveCount($area === 'migration' ? 1 : 0);

            if ($area !== 'migration') {
                expect($files->files($blocked, hidden: true))->toBeEmpty();
            }
        } finally {
            chmod($blocked, $area === 'migration' ? 0o644 : 0o755);
        }

        if ($area === 'migration') {
            expect($files->get($migration))->toBe('<?php // Existing migration');
        }
    });
})->with([
    'unreadable existing migration'       => ['migration', 'Unable to read'],
    'unable to create a helper directory' => ['directory', 'Unable to create generation directory'],
    'unable to create a temporary file'   => ['stage', 'Unable to stage generated file'],
]);
