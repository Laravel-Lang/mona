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

/**
 * @return list<string>
 */
function libraryTranslationPlaceholderMismatches(string $file, bool $inline = false): array
{
    $mismatches   = [];
    $relativePath = basename(dirname($file)) . '/' . basename($file);

    foreach (app(Filesystem::class)->json($file, JSON_THROW_ON_ERROR) as $key => $value) {
        $expected = libraryTranslationPlaceholderCounts((string) $key);
        $actual   = libraryTranslationPlaceholderCounts($value);

        if ($inline) {
            unset($expected[':attribute']);
        }

        if ($actual !== $expected) {
            $mismatches[] = "$relativePath [$key] expected " . json_encode($expected) . ', found ' . json_encode($actual);
        }
    }

    return $mismatches;
}

/**
 * @return array<string, int>
 */
function libraryTranslationPlaceholderCounts(string $text): array
{
    preg_match_all('/:[a-zA-Z0-9_]+/', strtolower($text), $matches);

    $counts = array_count_values($matches[0]);
    ksort($counts);

    return $counts;
}
