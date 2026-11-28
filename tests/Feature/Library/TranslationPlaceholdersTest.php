<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use LaravelLang\LocaleList\Locale;

test('preserves placeholder names and counts in regular translations', function (Locale $locale): void {
    $directory = dirname(__DIR__, 3) . '/src/Library/locales/' . $locale->value;
    $files     = app(Filesystem::class)->glob($directory . '/[!_]*.json') ?: [];
    $files     = array_filter($files, fn (string $file): bool => basename($file) !== 'inline.json');

    expect($files)->not->toBeEmpty();

    $mismatches = [];

    foreach ($files as $file) {
        $mismatches = [...$mismatches, ...libraryTranslationPlaceholderMismatches($file)];
    }

    expect($mismatches)->toBe([]);
})->with('enum locales');

test('preserves placeholder names and counts without :attribute in inline translations', function (Locale $locale): void {
    $file = dirname(__DIR__, 3) . '/src/Library/locales/' . $locale->value . '/inline.json';

    expect(libraryTranslationPlaceholderMismatches($file, inline: true))->toBe([]);
})->with('enum locales');
