<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;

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
