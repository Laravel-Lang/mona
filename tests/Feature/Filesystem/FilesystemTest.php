<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem as BaseFilesystem;
use LaravelLang\Exceptions\FileWriteException;
use LaravelLang\Exceptions\PathSearchException;
use LaravelLang\Filesystem\Filesystem;

test('resolves paths relative to the application and its vendor directory', function (): void {
    $filesystem = app(Filesystem::class);

    expect($filesystem->basePath())->toBe(base_path())
        ->and($filesystem->basePath('composer.json'))->toBe(base_path('composer.json'))
        ->and($filesystem->vendorPath('laravel-lang/models'))->toBe(base_path('vendor/laravel-lang/models'));
});

test('distinguishes no path matches from a failed path search', function (): void {
    $pattern = lang_path('fr/no-match*.php');

    expect(app(Filesystem::class)->glob($pattern, GLOB_ERR))->toBe([]);

    $this->partialMock(BaseFilesystem::class)
        ->shouldReceive('glob')->once()->with($pattern, GLOB_ERR)->andReturnFalse();

    expect(fn () => app(Filesystem::class)->glob($pattern, GLOB_ERR))
        ->toThrow(PathSearchException::class, "Unable to find paths matching [$pattern].");
});

test('preserves the original file if the staged write disappears', function (): void {
    $disk = new BaseFilesystem;
    $root = sys_get_temp_dir() . '/mona-filesystem-' . bin2hex(random_bytes(8));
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
    $root = sys_get_temp_dir() . '/mona-filesystem-' . bin2hex(random_bytes(8));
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
