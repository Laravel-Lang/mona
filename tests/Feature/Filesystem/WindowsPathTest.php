<?php

declare(strict_types=1);

use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Filesystem\WindowsPath;

test('distinguishes rooted Windows paths from ordinary relative paths', function (): void {
    expect(WindowsPath::isAbsolute('C:/project/lang/de.json'))->toBeTrue()
        ->and(WindowsPath::isAbsolute('//server/share/project/lang'))->toBeTrue()
        ->and(WindowsPath::isAbsolute('./lang/../lang/de.json'))->toBeFalse();
});

test('refuses ambiguous Windows paths and reserved names', function (string $path): void {
    expect(fn (): bool => WindowsPath::isAbsolute($path))->toThrow(SourcePathException::class);
})->with([
    'drive-relative'   => 'C:lang/de.json',
    'root-relative'    => '/lang/de.json',
    'incomplete UNC'   => '//server',
    'device name'      => 'lang/NUL .json',
    'numbered device'  => 'lang/LPT³.json',
    'trailing period'  => 'lang/de.json.',
    'trailing space'   => 'lang/de.json ',
    'alternate stream' => 'lang/de.json:stream',
]);
