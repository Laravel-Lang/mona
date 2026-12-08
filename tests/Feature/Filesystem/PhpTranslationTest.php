<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem as BaseFilesystem;
use Illuminate\Support\Facades\File;
use LaravelLang\Exceptions\FileWriteException;
use LaravelLang\Exceptions\InvalidJsonEncodeException;
use LaravelLang\Exceptions\InvalidTranslationFileContentException;
use LaravelLang\Filesystem\Filesystem;
use LaravelLang\Filesystem\Processors\JsonProcessor;
use LaravelLang\Filesystem\ProjectPath;

test('replaces an existing PHP translation when merging is disabled', function (): void {
    $path       = lang_path('fr/replaced.php');
    $filesystem = app(Filesystem::class);

    $filesystem->storeArray($path, ['nested' => ['old' => 'Old translation']]);
    $filesystem->storeArray($path, ['nested' => ['new' => 'New translation']]);

    expect(require $path)->toBe(['nested' => ['new' => 'New translation']]);
});

test('quotes numeric PHP keys and formats each nested entry on its own line', function (bool $trailingKeys): void {
    $path       = lang_path('fr/statuses.php');
    $filesystem = app(Filesystem::class);

    file_put_contents($path, <<<'PHP'
        <?php return ['Unknown Error', 100 => 'Continue', 'Switching Protocols', '04' => 'Zero-padded', -5 => 'Negative'];
        PHP);

    $translations = [
        'nested' => [
            'deep' => ['label' => 'Label'],
            'list' => ['First', 'Second'],
            'text' => "An example:\n    '100' => 'Continue',",
        ],
        'z-last' => 'Last in sort order',
    ];

    if ($trailingKeys) {
        $filesystem->storePhpArrayWithTrailingKeys($path, $translations, ['nested'], merge: true);
    } else {
        $filesystem->storeArray($path, $translations, merge: true);
    }

    $content = $filesystem->fromString($path);
    $written = require $path;

    expect($written)
        ->toHaveCount(7)
        ->and($written[0])->toBe('Unknown Error')
        ->and($written[100])->toBe('Continue')
        ->and($written[101])->toBe('Switching Protocols')
        ->and($written['04'])->toBe('Zero-padded')
        ->and($written[-5])->toBe('Negative')
        ->and($written['nested'])->toEqual($translations['nested'])
        ->and(array_key_last($written))->toBe($trailingKeys ? 'nested' : 'z-last');

    expect($content)
        ->toMatch("/^    '-5'\\h*=> 'Negative',\\R/m")
        ->toMatch("/^    '0'\\h*=> 'Unknown Error',\\R/m")
        ->toMatch("/^    '100'\\h*=> 'Continue',\\R/m")
        ->toMatch("/^    '101'\\h*=> 'Switching Protocols',\\R/m")
        ->toMatch("/^    'nested'\\h*=> \\[\\R/m")
        ->toMatch("/^        'deep'\\h*=> \\[\\R            'label'\\h*=> 'Label',\\R        \\],\\R/m")
        ->toMatch("/^        'list'\\h*=> \\[\\R            '0'\\h*=> 'First',\\R            '1'\\h*=> 'Second',\\R        \\],\\R/m");
})->with([
    'normal publishing' => false,
    'trailing keys'     => true,
]);

test('writes numeric JSON keys as explicit object properties at every level', function (): void {
    $path       = lang_path('fr.json');
    $filesystem = app(Filesystem::class);
    $nested     = ['First', 'Second'];

    $filesystem->storeArray($path, ['Top-level value', $nested]);

    $json = json_decode($filesystem->fromString($path), flags: JSON_THROW_ON_ERROR);

    expect($json)->toBeInstanceOf(stdClass::class)
        ->and($json->{'0'})->toBe('Top-level value')
        ->and($json->{'1'})->toBeInstanceOf(stdClass::class)
        ->and($json->{'1'}->{'0'})->toBe('First')
        ->and($json->{'1'}->{'1'})->toBe('Second')
        ->and($filesystem->read($path))->toBe(['Top-level value', $nested]);

    expect($filesystem->fromString($path))
        ->toMatch('/^    "1": \{\R        "0": "First",\R        "1": "Second"\R    }\R/m');
});

test('rejects invalid PHP translation arrays', function (string $contents, ?string $key, string $message): void {
    $path = lang_path('fr/invalid.php');
    file_put_contents($path, $contents);

    expect(fn () => app(Filesystem::class)->fromPhp($path, $key))
        ->toThrow(InvalidTranslationFileContentException::class, sprintf($message, (new ProjectPath)->resolve($path)));
})->with([
    'validates the file'          => ['<?php return "invalid";', null, 'The file [%s] must return an array.'],
    'validates the requested key' => [
        '<?php return ["nested" => "invalid"];',
        'nested',
        'The value for key [nested] in [%s] must be an array.',
    ],
]);

test('reports JSON encoding failures through the filesystem', function (): void {
    $path = lang_path('fr/invalid.json');

    expect(fn () => app(Filesystem::class)->storeArray($path, ['invalid' => "\xFF"]))
        ->toThrow(InvalidJsonEncodeException::class, 'Malformed UTF-8');
});

test('preserves JSON translations when an encoder without throw-on-error fails', function (): void {
    $this->instance(JsonProcessor::class, new class (app(BaseFilesystem::class)) extends JsonProcessor {
        protected int $flags = JSON_PRETTY_PRINT;
    });

    $path       = lang_path('fr/encoded.json');
    $filesystem = app(Filesystem::class);
    $original   = ['valid' => 'Bonjour'];

    $filesystem->storeArray($path, $original);

    expect(fn () => $filesystem->storeArray($path, ['invalid' => "\xFF"]))
        ->toThrow(InvalidJsonEncodeException::class, 'Malformed UTF-8');

    expect($filesystem->read($path))->toBe($original);
});

test('preserves the original file when a write fails or is incomplete', function (string $variant, bool $partial): void {
    $path     = lang_path($variant === 'json' ? 'fr.json' : 'fr/written.php');
    $original = 'Original bytes';
    file_put_contents($path, $original);

    $disk = new class extends BaseFilesystem {
        public ?bool $partial = null;

        public function put($path, $contents, $lock = false): false|int
        {
            return match ($this->partial) {
                true    => parent::put($path, substr($contents, 0, -1), $lock),
                false   => false,
                default => parent::put($path, $contents, $lock),
            };
        }
    };
    $this->instance(BaseFilesystem::class, $disk);
    $filesystem = app(Filesystem::class);
    $values     = ['message' => 'Updated'];
    $write      = match ($variant) {
        'raw'      => fn () => $filesystem->store($path, '0'),
        'trailing' => fn () => $filesystem->storePhpArrayWithTrailingKeys($path, $values, ['message']),
        default    => fn () => $filesystem->storeArray($path, $values),
    };
    $disk->partial = $partial;

    expect($write)->toThrow(FileWriteException::class, $path)
        ->and(file_get_contents($path))->toBe($original)
        ->and(glob(dirname($path) . '/.mona-*'))->toBe([]);

    $disk->partial = null;
    $write();

    expect($variant === 'raw' ? $filesystem->fromString($path) : $filesystem->read($path))
        ->toBe($variant === 'raw' ? '0' : $values);
})->with(['raw', 'trailing', 'php', 'json'])->with(['writes only some bytes' => true, 'write returns false' => false]);

test('preserves existing translations and avoids creating directories for empty writes', function (): void {
    $filesystem = app(Filesystem::class);
    $existing   = lang_path('fr/unchanged.php');
    $missing    = lang_path('fr/unused/messages.php');

    $filesystem->storeArray($existing, ['message' => 'Original']);
    $original = $filesystem->fromString($existing);

    foreach ([$existing, $missing] as $path) {
        $filesystem->storeArray($path, []);
        $filesystem->store($path, '');
    }

    expect($filesystem->fromString($existing))->toBe($original)
        ->and(dirname($missing))->not->toBeDirectory();
});

test('lists and removes individual translations and directories through the filesystem', function (): void {
    $filesystem = app(Filesystem::class);
    $directory  = lang_path('fr/obsolete');
    $php        = "$directory/nested/messages.php";
    $json       = "$directory/messages.json";

    $filesystem->storeArray($php, ['message' => 'Obsolete']);
    $filesystem->storeArray($json, ['message' => 'Obsolete']);

    expect(array_map(static fn (SplFileInfo $file): string => $file->getFilename(), $filesystem->files($directory)))
        ->toEqualCanonicalizing(['messages.php', 'messages.json']);

    $filesystem->ensureDelete($json);

    expect($json)->not->toBeFile()->and($php)->toBeFile();

    $filesystem->ensureDelete($directory);
    $filesystem->ensureDelete($directory);

    expect($directory)->not->toBeDirectory()
        ->and(lang_path('fr'))->toBeDirectory();
});

test('reports a filesystem warning and can retry the write', function (bool $duringWrite): void {
    $path    = lang_path('fr/temporary-failure/messages.php');
    $failure = new ErrorException('Temporary filesystem error');
    $disk    = $this->partialMock(BaseFilesystem::class);
    $method  = $duringWrite ? 'put' : 'ensureDirectoryExists';
    $disk->shouldReceive($method)->once()->andThrow($failure);

    try {
        app(Filesystem::class)->store($path, 'Original');
        $this->fail('The write must report the filesystem warning.');
    } catch (FileWriteException $exception) {
        expect($exception->getPrevious())->toBe($failure)
            ->and($path)->not->toBeFile()
            ->and(glob(dirname($path) . '/.mona-*.tmp'))->toBe([]);
    }

    $this->instance(BaseFilesystem::class, new BaseFilesystem);
    $filesystem = app(Filesystem::class);
    $filesystem->store($path, 'Retry');

    expect($filesystem->fromString($path))->toBe('Retry');
})->with(['directory setup' => false, 'staged write' => true]);

test('preserves a directory occupying the destination when writing a translation', function (bool $duringWrite): void {
    $path   = lang_path('fr/new-translation.php');
    $occupy = static function () use ($path): void {
        mkdir($path);
        file_put_contents("$path/keep.txt", 'Existing contents');
    };

    if ($duringWrite) {
        $this->partialMock(BaseFilesystem::class)
            ->shouldReceive('put')
            ->once()
            ->andReturnUsing(static function (string $temporary, string $content) use ($occupy): false|int {
                $occupy();

                return file_put_contents($temporary, $content);
            });
    } else {
        $occupy();
    }

    $filesystem = app(Filesystem::class);

    expect(fn () => $filesystem->store($path, 'Translation'))->toThrow(FileWriteException::class, $path)
        ->and(file_get_contents("$path/keep.txt"))->toBe('Existing contents')
        ->and(glob(dirname($path) . '/.mona-*.tmp'))->toBe([]);

    File::delete("$path/keep.txt");
    rmdir($path);
    $this->instance(BaseFilesystem::class, new BaseFilesystem);
    app(Filesystem::class)->store($path, 'Retry');

    expect($filesystem->fromString($path))->toBe('Retry');
})->with(['before staging' => false, 'while staging' => true]);
