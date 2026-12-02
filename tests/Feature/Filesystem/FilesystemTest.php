<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem as BaseFilesystem;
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
