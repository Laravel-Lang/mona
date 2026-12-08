<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem as BaseFilesystem;
use Illuminate\Foundation\Application;
use LaravelLang\Exceptions\FileWriteException;
use LaravelLang\Exceptions\PathSearchException;
use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Filesystem\Filesystem;
use LaravelLang\Filesystem\Processors\JsonProcessor;
use LaravelLang\Filesystem\Processors\PhpProcessor;
use LaravelLang\Filesystem\ProjectPath;
use Symfony\Component\Finder\SplFileInfo;
use Symfony\Component\Process\Process;

test('resolves paths relative to the application and its vendor directory', function (): void {
    $filesystem = app(Filesystem::class);

    expect($filesystem->basePath())->toBe(base_path())
        ->and($filesystem->basePath('composer.json'))->toBe(base_path('composer.json'))
        ->and($filesystem->vendorPath('laravel-lang/models'))->toBe(base_path('vendor/laravel-lang/models'));
});

test('distinguishes no path matches from a failed path search', function (): void {
    $pattern = lang_path('fr/no-match*.php');
    $matched = PHP_OS_FAMILY === 'Windows' ? str_replace('\\', '/', $pattern) : $pattern;

    expect(app(Filesystem::class)->glob($pattern, GLOB_ERR))->toBe([]);

    $this->partialMock(BaseFilesystem::class)
        ->shouldReceive('glob')->once()->with($matched, GLOB_ERR)->andReturnFalse();

    expect(fn () => app(Filesystem::class)->glob($pattern, GLOB_ERR))
        ->toThrow(PathSearchException::class, "Unable to find paths matching [$matched].");
});

test('supports explicit filesystem paths in standalone mode', function (): void {
    $disk       = new BaseFilesystem;
    $filesystem = new Filesystem($disk, new JsonProcessor($disk), new PhpProcessor($disk), paths: null);
    $directory  = sys_get_temp_dir() . '/mona-filesystem-' . bin2hex(random_bytes(8));
    $file       = "$directory/messages.txt";

    try {
        $filesystem->store($file, 'Fixture');

        expect(array_map(basename(...), $filesystem->glob("$directory/*.txt")))->toBe(['messages.txt']);

        $filesystem->ensureDelete($file);
        expect($disk->exists($file))->toBeFalse();

        $filesystem->ensureDelete($directory);
        expect($disk->exists($directory))->toBeFalse();
    } finally {
        $disk->deleteDirectory($directory);
    }
});

test('preserves the original file if the staged write disappears', function (): void {
    $disk = new BaseFilesystem;
    $root = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $path = "$root/messages.txt";

    $disk->makeDirectory($root);

    $this->partialMock(BaseFilesystem::class)
        ->shouldReceive('put')->once()
        ->andReturnUsing(static function (string $temporary, string $content) use ($disk): false|int {
            $written = $disk->put($temporary, $content);
            $disk->delete($temporary);

            return $written;
        });

    try {
        $disk->put($path, 'Original content');

        expect(fn () => app(Filesystem::class)->store($path, 'New content'))
            ->toThrow(FileWriteException::class);

        expect($disk->get($path))->toBe('Original content')
            ->and($disk->glob("$root/.mona-*.tmp"))->toBe([]);
    } finally {
        $disk->deleteDirectory($root);
    }
});

test('reports a write failure when the destination directory is read-only', function (): void {
    if (PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped('This test requires POSIX directory permissions.');
    }

    $disk = new BaseFilesystem;
    $root = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $path = "$root/messages.txt";
    $disk->makeDirectory($root);

    try {
        $disk->put($path, 'Original content');
        expect(chmod($root, 0o555))->toBeTrue();

        if (is_writable($root)) {
            $this->markTestSkipped('This environment can write to the read-only fixture.');
        }

        expect(fn () => app(Filesystem::class)->store($path, 'New content'))
            ->toThrow(FileWriteException::class);

        expect($disk->get($path))->toBe('Original content')
            ->and($disk->glob("$root/.mona-*.tmp"))->toBe([]);
    } finally {
        chmod($root, 0o755);
        $disk->deleteDirectory($root);
    }
});

test('preserves the original if a temporary file disappears during preparation', function (): void {
    if (PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped('This test requires POSIX file permissions.');
    }

    $disk = new BaseFilesystem;
    $root = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $file = "$root/messages.txt";
    $disk->makeDirectory($root);
    $disk->put($file, 'Original');

    app()->instance(ProjectPath::class, new class ($disk) extends ProjectPath {
        public function __construct(protected BaseFilesystem $disk) {}

        public function resolve(string $path, ?string $within = null): string
        {
            $resolved = parent::resolve($path, $within);

            if ($within !== null && str_starts_with(basename($resolved), '.mona-') && is_file($resolved)) {
                $this->disk->delete($resolved);
            }

            return $resolved;
        }
    });

    try {
        expect(fn () => app(Filesystem::class)->store($file, 'New'))->toThrow(FileWriteException::class)
            ->and($disk->get($file))->toBe('Original')
            ->and($disk->glob("$root/.mona-*.tmp"))->toBe([]);
    } finally {
        $disk->deleteDirectory($root);
    }
});

test('rejects listing and creating files when the parent cannot be inspected', function (): void {
    if (PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped('This test requires POSIX directory permissions.');
    }

    $disk       = new BaseFilesystem;
    $identifier = bin2hex(random_bytes(8));
    $root       = storage_path("mona-filesystem-[$identifier]");
    $path       = "$root/messages.txt";
    $disk->makeDirectory($root);

    try {
        expect(chmod($root, 0o111))->toBeTrue();

        if (is_readable($root)) {
            $this->markTestSkipped('This environment can inspect the restricted fixture.');
        }

        $filesystem = app(Filesystem::class);

        expect(fn () => $filesystem->globIn($root, '*.txt'))->toThrow(PathSearchException::class)
            ->and(fn () => $filesystem->store($path, 'Fixture'))->toThrow(SourcePathException::class)
            ->and($disk->exists($path))->toBeFalse();

        expect(chmod($root, 0o755))->toBeTrue();
        $disk->put($path, 'Original');
        expect(chmod($root, 0o444))->toBeTrue();

        expect(fn () => $filesystem->store($path, 'New'))->toThrow(SourcePathException::class);
        expect(chmod($root, 0o755))->toBeTrue();
        expect($disk->get($path))->toBe('Original');
    } finally {
        chmod($root, 0o755);
        $disk->deleteDirectory($root);
    }
});

test('rejects relative paths when the current directory no longer exists', function (): void {
    if (PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped('Windows keeps the current directory open.');
    }

    $cwd       = getcwd();
    $directory = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $disk      = new BaseFilesystem;
    $disk->makeDirectory($directory);

    try {
        expect(chdir($directory))->toBeTrue();
        expect(rmdir($directory))->toBeTrue();

        expect(fn () => app(Filesystem::class)->fromString('messages.txt'))
            ->toThrow(SourcePathException::class, 'Unable to resolve the current working directory.');
    } finally {
        if ($cwd !== false) {
            chdir($cwd);
        }

        $disk->deleteDirectory($directory);
    }
});

test('bounds filesystem reads writes and deletion to the physical project', function (): void {
    $disk     = new BaseFilesystem;
    $fixture  = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $project  = "$fixture/project[fixture]";
    $neighbor = "$project-neighbor";
    $outside  = "$neighbor/keep.txt";
    $inside   = "$project/locale/new/messages.json";
    $original = app();
    $cwd      = getcwd();

    $disk->ensureDirectoryExists($project);
    $disk->ensureDirectoryExists($neighbor);
    $disk->put($outside, 'Fixture');

    try {
        $application = new Application($project);
        $application->instance('files', $disk);
        $filesystem = $application->make(Filesystem::class);

        $filesystem->storeArray($inside, ['name' => 'Fixture']);
        expect($filesystem->read($inside))->toBe(['name' => 'Fixture'])
            ->and(array_map(basename(...), $filesystem->globIn("$project/locale", '*/*.json')))
            ->toBe(['messages.json']);

        expect(chdir($project))->toBeTrue();
        expect($filesystem->read('locale/new/messages.json'))->toBe(['name' => 'Fixture']);

        expect(fn () => $filesystem->fromString($outside))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->globIn($neighbor, '*'))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->store("$project/../project[fixture]-neighbor/new/file.txt", 'Denied'))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->ensureDelete($outside))->toThrow(SourcePathException::class)
            ->and($disk->get($outside))->toBe('Fixture')
            ->and($disk->exists("$neighbor/new"))->toBeFalse();

        $filesystem->ensureDelete("$project/locale");
        expect($disk->exists($inside))->toBeFalse();

        $application->setBasePath("$fixture/missing");
        expect(fn () => $filesystem->fromString($inside))->toThrow(SourcePathException::class);
    } finally {
        if ($cwd !== false) {
            chdir($cwd);
        }

        Container::setInstance($original);
        $disk->deleteDirectory($fixture);
    }
});

test('checks linked directories before listing and before any recursive deletion', function (): void {
    $disk     = new BaseFilesystem;
    $fixture  = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $project  = "$fixture/project";
    $tree     = "$project/locale";
    $link     = "$tree/namespace";
    $neighbor = "$fixture/project-neighbor";
    $original = app();

    $disk->ensureDirectoryExists($tree);
    $disk->ensureDirectoryExists($neighbor);
    $disk->put("$tree/local.json", '{}');
    $disk->put("$neighbor/outside.json", '{}');

    try {
        linkFilesystemTestDirectory($link, $neighbor);

        $application = new Application($project);
        $application->instance('files', $disk);
        $filesystem = $application->make(Filesystem::class);

        expect(fn () => $filesystem->files($tree))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->globIn($tree, '*/*.json'))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->ensureDelete($tree))->toThrow(SourcePathException::class)
            ->and($disk->exists("$tree/local.json"))->toBeTrue()
            ->and($disk->exists("$neighbor/outside.json"))->toBeTrue();
    } finally {
        Container::setInstance($original);

        unlinkFilesystemTestDirectory($disk, $link);

        $disk->deleteDirectory($fixture);
    }
});

test('reads an alias of an in-project dictionary and skips linked directory cycles', function (): void {
    $disk    = new BaseFilesystem;
    $fixture = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $tree    = "$fixture/tree";
    $alias   = "$fixture/alias";
    $cycle   = "$tree/loop";

    $disk->ensureDirectoryExists($tree);
    $disk->put("$tree/messages.json", '{"message":"Fixture"}');

    try {
        linkFilesystemTestDirectory($alias, $tree);
        linkFilesystemTestDirectory($cycle, $tree);

        $filesystem = app(Filesystem::class);

        expect($filesystem->fromJson("$alias/messages.json", within: $tree))->toBe(['message' => 'Fixture'])
            ->and(array_map(static fn (SplFileInfo $file): string => $file->getRelativePathname(), $filesystem->files($tree)))
            ->toBe(['messages.json'])
            ->and(Filesystem::isLink("$alias/"))->toBeTrue()
            ->and(Filesystem::isLink("$tree/"))->toBeFalse()
            ->and(Filesystem::isLink("$tree/./"))->toBeFalse()
            ->and(Filesystem::isLink("$tree/missing/"))->toBeFalse();

        $filesystem->ensureDelete("$alias/");

        expect($disk->exists($alias))->toBeFalse()
            ->and($disk->exists("$tree/messages.json"))->toBeTrue();
    } finally {
        unlinkFilesystemTestDirectory($disk, $cycle);
        unlinkFilesystemTestDirectory($disk, $alias);
        $disk->deleteDirectory($fixture);
    }
});

function linkFilesystemTestDirectory(string $path, string $target): void
{
    if (PHP_OS_FAMILY === 'Windows') {
        (new Process(['powershell', '-NoProfile', '-Command', 'New-Item -ItemType Junction -Path $env:MONA_LINK -Target $env:MONA_TARGET -ErrorAction Stop'], env: [
            'MONA_LINK'   => $path,
            'MONA_TARGET' => $target,
        ]))->mustRun();
    } elseif (! @symlink($target, $path)) {
        test()->markTestSkipped('Creating directory symlinks is unavailable on this system.');
    }
}

function unlinkFilesystemTestDirectory(BaseFilesystem $disk, string $path): void
{
    if (PHP_OS_FAMILY === 'Windows') {
        @rmdir($path);
    } elseif (is_link($path)) {
        $disk->delete($path);
    }
}
