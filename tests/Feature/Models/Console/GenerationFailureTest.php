<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use LaravelLang\Models\Eloquent\Translation;

use function Pest\Laravel\artisan;

class ModelGenerationTestStorage
{
    public $context;

    public static string $failure = '';

    public static array $temporaryFiles = [];

    public static ?Closure $editPublishedMigration = null;

    public function url_stat(string $path, int $flags): array|false
    {
        return match (true) {
            $path === 'monagen://helpers' => stat(__DIR__),
            isset(self::$temporaryFiles[$path]),
            self::$failure === 'read' && str_ends_with($path, '.php') => stat(__FILE__),
            default                                                   => false,
        };
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        if ($mode !== 'xb' || self::$failure === 'open') {
            return false;
        }

        self::$temporaryFiles[$path] = true;

        return true;
    }

    public function stream_write(string $contents): int
    {
        return self::$failure === 'write' ? 0 : strlen($contents);
    }

    public function stream_close(): void {}

    public function stream_metadata(string $path, int $option, mixed $value): bool
    {
        return self::$failure !== 'chmod';
    }

    public function rename(string $from, string $to): bool
    {
        (self::$editPublishedMigration)();

        return false;
    }

    public function unlink(string $path): bool
    {
        unset(self::$temporaryFiles[$path]);

        return true;
    }
}

function withFailingGenerationFixture(string $name, Closure $scenario, string $body = ''): void
{
    $files    = new Filesystem;
    $path     = sys_get_temp_dir() . '/mona-model-failure-' . Str::uuid();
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

test('generation reports unavailable artifact storage and preserves existing files', function (string $mode, string $diagnostic): void {
    withFailingGenerationFixture('Storage' . ucfirst($mode) . 'Failure', function (Filesystem $files, string $path, string $source, string $model, string $original) use ($mode, $diagnostic): void {
        expect(stream_wrapper_register('monagen', ModelGenerationTestStorage::class))->toBeTrue();
        ModelGenerationTestStorage::$failure = $mode;
        config(['localization_models.helpers' => 'monagen://helpers']);

        try {
            ModelGenerationTestStorage::$editPublishedMigration = static function () use ($files, $path): void {
                $migration = $files->files($path . '/database/migrations')[0];
                $files->put($migration->getPathname(), '<?php // Saved by another process during generation');
            };

            expect(Artisan::call('make:model-translation', ['model' => $model, '--columns' => ['title']]))->toBe(1)
                ->and(Artisan::output())->toContain($diagnostic)
                ->and($files->get($source))->toBe($original)
                ->and($files->files($path . '/models', hidden: true))->toHaveCount(1)
                ->and(ModelGenerationTestStorage::$temporaryFiles)->toBeEmpty();

            $migrations = $files->files($path . '/database/migrations', hidden: true);

            if ($mode === 'rollback') {
                expect($migrations)->toHaveCount(1)
                    ->and($files->get($migrations[0]->getPathname()))->toBe('<?php // Saved by another process during generation');
            } else {
                expect($migrations)->toBeEmpty();
            }
        } finally {
            stream_wrapper_unregister('monagen');
            ModelGenerationTestStorage::$temporaryFiles         = [];
            ModelGenerationTestStorage::$editPublishedMigration = null;
        }
    });
})->with([
    'existing file cannot be read'        => ['read', 'Unable to read'],
    'exclusive creation fails'            => ['open', 'Unable to stage generated file'],
    'staged write is incomplete'          => ['write', 'Unable to stage generated file'],
    'staged permissions cannot be set'    => ['chmod', 'Unable to stage generated file'],
    'rollback protects a concurrent edit' => ['rollback', 'Unable to roll back generated files'],
]);
