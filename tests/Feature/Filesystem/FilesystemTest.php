<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem as BaseFilesystem;
use Illuminate\Foundation\Application;
use LaravelLang\Exceptions\FileWriteException;
use LaravelLang\Exceptions\PathSearchException;
use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Filesystem\Filesystem;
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

test('bounds filesystem reads writes and deletion to the physical project', function (): void {
    $disk     = new BaseFilesystem;
    $fixture  = storage_path('mona-filesystem-' . bin2hex(random_bytes(8)));
    $project  = "$fixture/project[fixture]";
    $neighbor = "$project-neighbor";
    $outside  = "$neighbor/keep.txt";
    $inside   = "$project/locale/new/messages.json";
    $original = app();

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

        expect(fn () => $filesystem->fromString($outside))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->globIn($neighbor, '*'))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->store("$project/../project[fixture]-neighbor/new/file.txt", 'Denied'))->toThrow(SourcePathException::class)
            ->and(fn () => $filesystem->ensureDelete($outside))->toThrow(SourcePathException::class)
            ->and($disk->get($outside))->toBe('Fixture')
            ->and($disk->exists("$neighbor/new"))->toBeFalse();

        $filesystem->ensureDelete("$project/locale");
        expect($disk->exists($inside))->toBeFalse();
    } finally {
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
        if (PHP_OS_FAMILY === 'Windows') {
            (new Process(['powershell', '-NoProfile', '-Command', 'New-Item -ItemType Junction -Path $env:MONA_LINK -Target $env:MONA_TARGET'], env: [
                'MONA_LINK'   => $link,
                'MONA_TARGET' => $neighbor,
            ]))->mustRun();
        } elseif (! @symlink($neighbor, $link)) {
            $this->markTestSkipped('Creating directory symlinks is unavailable on this system.');
        }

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

        if (PHP_OS_FAMILY === 'Windows') {
            @rmdir($link);
        } elseif (is_link($link)) {
            $disk->delete($link);
        }

        $disk->deleteDirectory($fixture);
    }
});
