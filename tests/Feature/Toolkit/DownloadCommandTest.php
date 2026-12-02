<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\PumpStream;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use LaravelLang\Exceptions\DownloadArchiveException;
use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Exceptions\SourcePublicationException;
use LaravelLang\Toolkit\Commands\DownloadCommand;
use LaravelLang\Toolkit\Services\TranslationFilesService;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    $this->downloadFilesystem = new Filesystem;
    $this->downloadRoot       = sys_get_temp_dir() . '/mona-download-' . bin2hex(random_bytes(8));
    $this->downloadFilesystem->ensureDirectoryExists($this->downloadRoot);
    $this->downloadHttp = new Factory;
    $this->downloadHttp->preventStrayRequests();
});

afterEach(function (): void {
    $this->downloadFilesystem->deleteDirectory($this->downloadRoot);
});

function downloadZip(string $directory, array $files, ?Closure $configure = null): string
{
    $path = $directory . '/fixture.zip';
    $zip  = new ZipArchive;

    expect($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();

    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $configure?->__invoke($zip);
    $zip->close();

    return (new Filesystem)->get($path);
}

function downloadTester(Filesystem $filesystem, Factory $http): CommandTester
{
    $application = new Application;
    $application->addCommand(new DownloadCommand($filesystem, $http));

    return new CommandTester($application->find('download'));
}

function downloadOptions(string $root, array $options = []): array
{
    return array_replace([
        '--url'       => 'https://example.test/repository.zip?download=1',
        '--directory' => $root . '/source/framework/13.x',
    ], $options);
}

function downloadFake(Factory $http, string $body, int $status = 200): void
{
    $http->fake(fn () => Factory::response($body, $status));
}

function downloadState(string $target): string
{
    return dirname($target) . '/.laravel-lang-download/' . basename($target);
}

it('exposes only the replacement download options', function (): void {
    $application = new Application;
    $application->addCommand(new DownloadCommand($this->downloadFilesystem, $this->downloadHttp));
    $definition = $application->find('download')->getDefinition();

    foreach (['url', 'directory', 'paths', 'only-copy', 'sha256'] as $option) {
        expect($definition->hasOption($option))->toBeTrue();
    }

    expect($definition->hasOption('path'))->toBeFalse()
        ->and($definition->hasOption('ver'))->toBeFalse()
        ->and($definition->getOption('paths')->isArray())->toBeTrue();
});

it('downloads discovers and merges JSON into the exact destination', function (): void {
    $translations = new TranslationFilesService;
    $target       = $this->downloadRoot . '/source/laravel/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $translations->store($target . '/en.json', ['kept' => 'Local value', 'failed' => 'Old value']);
    $this->downloadFilesystem->put($target . '/auth.php', '<?php return ["local" => "Must be replaced"];');
    $this->downloadFilesystem->put($target . '/manual.txt', 'Keep this file');
    $lastPhp = '<?php /* Keep the last PHP file unchanged. */ return ["nested" => ["two" => "Second"]];';

    $body = downloadZip($this->downloadRoot, [
        'unexpected-archive-root/app.php'              => '<?php __("A new message"); __("Another message");',
        'unexpected-archive-root/lang/en/auth.php'     => '<?php return ["failed" => "New value", "nested" => ["one" => "First"]];',
        'unexpected-archive-root/lang/vendor/auth.php' => $lastPhp,
        'unexpected-archive-root/lang/en/en.json'      => '{"failed": "New value", "nested": {"one": "First"}}',
        'unexpected-archive-root/lang/vendor/en.json'  => '{"nested": {"two": "Second"}}',
        'unexpected-archive-root/lang/en/extra.json'   => '{"Example": "Example"}',
    ], static function (ZipArchive $zip): void {
        $zip->addEmptyDir('unexpected-archive-root/lang/empty');
    });
    downloadFake($this->downloadHttp, $body);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    $status = $tester->execute(downloadOptions($this->downloadRoot, [
        '--directory' => $target,
        '--paths'     => ['lang'],
        '--sha256'    => hash('sha256', $body),
    ]));

    expect($status)->toBe(Command::SUCCESS)
        ->and($translations->load($target . '/framework.json'))->toBe([
            'A new message'   => 'A new message',
            'Another message' => 'Another message',
        ])
        ->and($translations->load($target . '/en.json'))->toBe([
            'failed' => 'New value',
            'kept'   => 'Local value',
            'nested' => ['one' => 'First', 'two' => 'Second'],
        ])
        ->and($this->downloadFilesystem->get($target . '/auth.php'))->toBe($lastPhp)
        ->and($translations->load($target . '/extra.json'))->toBe(['Example' => 'Example'])
        ->and($this->downloadFilesystem->get($target . '/manual.txt'))->toBe('Keep this file')
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();
    $this->downloadHttp->assertSentCount(1);
});

it('copies several paths without changing discovered keys in only-copy mode', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/framework.json', '{"Original": "Original"}');
    $body = downloadZip($this->downloadRoot, [
        'repo/app.php'          => '<?php __("Do not discover this");',
        'repo/first/en.json'    => '{"First": "First", "Shared": "Old"}',
        'repo/second/en.json'   => '{"Second": "Second", "Shared": "New"}',
        'repo/first/en.php'     => '<?php return ["first" => "First"];',
        'repo/second/en.php'    => '<?php /* Last copy wins. */ return ["second" => "Second"];',
        'repo/first/README.txt' => 'Ignore files that are not translations.',
    ]);
    downloadFake($this->downloadHttp, $body);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot, [
        '--paths'     => ['first', 'second'],
        '--sha256'    => strtoupper(hash('sha256', $body)),
        '--only-copy' => true,
    ])))->toBe(Command::SUCCESS)
        ->and((new TranslationFilesService)->load($target . '/en.json'))->toBe([
            'First' => 'First', 'Second' => 'Second', 'Shared' => 'New',
        ])
        ->and($this->downloadFilesystem->get($target . '/en.php'))->toBe('<?php /* Last copy wins. */ return ["second" => "Second"];')
        ->and($this->downloadFilesystem->get($target . '/framework.json'))->toBe('{"Original": "Original"}')
        ->and($this->downloadFilesystem->exists($target . '/README.txt'))->toBeFalse();
});

it('requires a verified archive checksum before publishing original PHP bytes', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $php    = "<?php\n\n// Keep this formatting and comment.\nreturn ['greeting' => 'Hello'];\n";
    $body   = downloadZip($this->downloadRoot, ['repo/lang/en.php' => $php, 'repo/lang/en.json' => '{"Hello":"Hi"}']);
    downloadFake($this->downloadHttp, $body);
    $tester    = downloadTester($this->downloadFilesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);

    expect($tester->execute($arguments))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('requires a trusted archive SHA-256')
        ->and(is_dir($target))->toBeFalse();

    expect($tester->execute($arguments + ['--sha256' => hash('sha256', 'another archive')]))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('does not match the expected SHA-256')
        ->and(is_dir($target))->toBeFalse();

    expect($tester->execute($arguments + ['--sha256' => hash('sha256', $body)]))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->get($target . '/en.php'))->toBe($php)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'Hi']);
});

it('discovers keys without copy paths and does not create empty discovery files', function (string $content, bool $expected): void {
    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, [
        'repo/app.php' => $content,
    ]));

    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::SUCCESS)
        ->and(is_file($this->downloadRoot . '/source/framework/13.x/framework.json'))->toBe($expected);
})->with([
    'with keys'    => ['<?php __("A message");', true],
    'without keys' => ['<?php $value = 1;', false],
]);

it('resolves a relative final destination from the current directory', function (): void {
    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, [
        'repo/app.php' => '<?php __("A message");',
    ]));
    $tester   = downloadTester($this->downloadFilesystem, $this->downloadHttp);
    $previous = getcwd();
    $options  = downloadOptions($this->downloadRoot, ['--directory' => 'chosen/framework/13.x']);
    chdir($this->downloadRoot);

    try {
        $status = $tester->execute($options);
    } finally {
        chdir($previous);
    }

    expect($status)->toBe(Command::SUCCESS)
        ->and(is_file($this->downloadRoot . '/chosen/framework/13.x/framework.json'))->toBeTrue()
        ->and(is_dir($this->downloadRoot . '/source'))->toBeFalse();
});

it('rejects a relative destination if the current directory has been removed', function (): void {
    if (PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped('Windows keeps the current directory open.');
    }

    $previous = getcwd();
    $current  = $this->downloadRoot . '/current';
    $this->downloadFilesystem->ensureDirectoryExists($current);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    try {
        expect(chdir($current))->toBeTrue()
            ->and(rmdir($current))->toBeTrue();

        expect($tester->execute(downloadOptions($this->downloadRoot, ['--directory' => 'chosen/framework/13.x'])))->toBe(Command::FAILURE)
            ->and($tester->getDisplay())->toContain('Unable to resolve the current working directory.');
    } finally {
        chdir($previous);
    }

    $this->downloadHttp->assertNothingSent();
});

it('refuses to replace a source path that is already a file', function (): void {
    $this->downloadFilesystem->put($this->downloadRoot . '/source', 'Existing file');
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($this->downloadFilesystem->get($this->downloadRoot . '/source'))->toBe('Existing file');
    $this->downloadHttp->assertNothingSent();
});

it('rejects missing or unsafe options before downloading', function (array $options): void {
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot, $options)))->toBe(Command::FAILURE);
    $this->downloadHttp->assertNothingSent();
})->with([
    'invalid checksum'               => [['--sha256' => 'bad']],
    'missing URL'                    => [['--url' => '']],
    'missing directory'              => [['--directory' => '']],
    'file URL'                       => [['--url' => 'file:///etc/passwd']],
    'destination traversal'          => [['--directory' => '../outside']],
    'filesystem root destination'    => [['--directory' => '/']],
    'Windows drive root destination' => [['--directory' => 'C:/']],
    'Windows drive-relative path'    => [['--directory' => 'C:outside']],
    'reserved workspace'             => [['--directory' => 'source/.laravel-lang-download/state']],
    'copy traversal'                 => [['--paths' => ['../outside']]],
    'absolute copy path'             => [['--paths' => ['/outside']]],
]);

it('preserves prior files and cleans temporary data on download or processing failures', function (string $failure, string $message): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/en.json', '{"Original": "Original"}');
    $this->downloadFilesystem->ensureDirectoryExists($this->downloadRoot . '/tmp/unrelated');
    $this->downloadFilesystem->put($this->downloadRoot . '/tmp/unrelated/keep.txt', 'Keep');

    $body = match ($failure) {
        'invalid ZIP', 'HTTP failure' => 'not a ZIP',
        'traversal'                   => downloadZip($this->downloadRoot, ['../escape.txt' => 'Escape']),
        'backslash entry'             => downloadZip($this->downloadRoot, ['repo\\escape.php' => '<?php return [];']),
        'symlink'                     => downloadZip($this->downloadRoot, ['repo/link' => '/outside'], function (ZipArchive $zip): void {
            $zip->setExternalAttributesName('repo/link', ZipArchive::OPSYS_UNIX, 0o120777 << 16);
        }),
        'invalid JSON' => downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{broken']),
        'missing path' => downloadZip($this->downloadRoot, ['repo/app.php' => '<?php __("A message");']),
    };
    downloadFake($this->downloadHttp, $body, $failure === 'HTTP failure' ? 404 : 200);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot, ['--paths' => ['lang']])))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain($message)
        ->and($this->downloadFilesystem->get($target . '/en.json'))->toBe('{"Original": "Original"}')
        ->and($this->downloadFilesystem->glob($target . '/*'))->toHaveCount(1)
        ->and($this->downloadFilesystem->get($this->downloadRoot . '/tmp/unrelated/keep.txt'))->toBe('Keep');
    expect(is_dir(downloadState($target) . '/work'))->toBeFalse();
})->with([
    'HTTP failure'    => ['HTTP failure', 'HTTP request returned status code 404'],
    'invalid ZIP'     => ['invalid ZIP', 'The downloaded file is not a readable ZIP archive.'],
    'traversal'       => ['traversal', 'Unsafe relative path: ../escape.txt.'],
    'backslash entry' => ['backslash entry', 'Invalid ZIP entry path.'],
    'symlink'         => ['symlink', 'Symbolic links are not allowed in ZIP archives: repo/link.'],
    'invalid JSON'    => ['invalid JSON', 'Unable to read translation file'],
    'missing path'    => ['missing path', 'Translation directory does not exist: lang.'],
]);

it('rejects an empty ZIP archive and cleans up the download', function (): void {
    // An empty ZIP consists of the end-of-central-directory record.
    $body = "PK\x05\x06" . str_repeat("\0", 18);
    downloadFake($this->downloadHttp, $body);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('The downloaded ZIP archive is empty.')
        ->and(is_dir(downloadState($this->downloadRoot . '/source/framework/13.x') . '/work'))->toBeFalse();
});

it('preserves the destination when the local ZIP extraction workspace cannot be written', function (string $blocked): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $work   = downloadState($target) . '/work';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');
    $body = downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"Hi"}'], static function (ZipArchive $zip): void {
        $zip->addEmptyDir('repo/empty');
    });
    $this->downloadHttp->fake(function () use ($body, $work, $blocked) {
        if ($blocked === 'output file') {
            $this->downloadFilesystem->ensureDirectoryExists($work . '/repository/repo/lang/en.json');
        } else {
            $directory = $work . '/repository/repo';
            $this->downloadFilesystem->ensureDirectoryExists($directory);
            $this->downloadFilesystem->put($directory . ($blocked === 'explicit directory' ? '/empty' : '/lang'), 'Occupied');
        }

        return Factory::response($body);
    });
    $tester    = downloadTester($this->downloadFilesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);
    set_error_handler(static fn (int $level, string $message): bool => str_starts_with($message, 'mkdir():')
        || str_starts_with($message, 'fopen('), E_WARNING);

    try {
        $status = $tester->execute($arguments);
    } finally {
        restore_error_handler();
    }

    expect($status)->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('Unable to extract the ZIP archive.')
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep')
        ->and(is_file($target . '/en.json'))->toBeFalse()
        ->and(is_dir($work))->toBeFalse();

    $http = (new Factory)->preventStrayRequests();
    downloadFake($http, $body);

    expect(downloadTester($this->downloadFilesystem, $http)->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'Hi']);
})->with(['explicit directory', 'parent directory', 'output file']);

it('rejects an oversized HTTP response before publication', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');
    $this->downloadHttp->fake(fn () => Factory::response('archive', headers: ['Content-Length' => '67108865']));
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('exceeds the limit')
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep')
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();
});

it('preserves the destination when the archive file cannot be opened and succeeds on retry', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $work   = downloadState($target) . '/work';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');
    $body = downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"Hi"}']);
    $this->downloadHttp->fake(function () use ($body, $work) {
        $this->downloadFilesystem->ensureDirectoryExists($work . '/repository.zip');

        return Factory::response($body);
    });
    $tester    = downloadTester($this->downloadFilesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);
    set_error_handler(static fn (int $level, string $message): bool => str_starts_with($message, 'fopen('), E_WARNING);

    try {
        $status = $tester->execute($arguments);
    } finally {
        restore_error_handler();
    }

    expect($status)->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('Unable to open the archive file for writing.')
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep')
        ->and(is_dir($work))->toBeFalse();

    $http = (new Factory)->preventStrayRequests();
    downloadFake($http, $body);

    expect(downloadTester($this->downloadFilesystem, $http)->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'Hi']);
});

it('enforces the ZIP per-file limit for an ordinary stored entry', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');
    $entry = 'repo/release-notes.txt';
    $body  = downloadZip($this->downloadRoot, [$entry => str_repeat('a', 16 * 1024 * 1024 + 1)], static function (ZipArchive $zip) use ($entry): void {
        expect($zip->setCompressionName($entry, ZipArchive::CM_STORE))->toBeTrue();
    });
    downloadFake($this->downloadHttp, $body);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('The ZIP archive exceeds the limits for entry count or expanded size.')
        ->and($this->downloadFilesystem->glob($target . '/*'))->toHaveCount(1)
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep')
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();
});

it('enforces the ZIP entry count limit even when the entries are empty', function (): void {
    $entries = [];

    for ($index = 1; $index <= 25_001; $index++) {
        $entries["repo/entry-$index.txt"] = '';
    }

    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, $entries));
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);
    $target = $this->downloadRoot . '/source/framework/13.x';

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('The ZIP archive exceeds the limits for entry count or expanded size.')
        ->and(is_dir($target))->toBeFalse()
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();
});

it('enforces the download size limit on a stream with no declared length', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');
    $this->downloadHttp->fake(static function () {
        $remaining = 64 * 1024 * 1024 + 1;

        return Factory::response(new PumpStream(static function (int $requested) use (&$remaining): false|string {
            if ($remaining === 0) {
                return false;
            }

            $size = min($requested, $remaining);
            $remaining -= $size;

            return str_repeat('a', $size);
        }));
    });

    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('exceeds the limit')
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep')
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();
});

it('aborts an interrupted response and accepts a complete download on retry', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $body   = downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"Hi"}']);
    $stream = Mockery::mock(StreamInterface::class);
    $stream->shouldReceive('getSize')->andReturnNull();
    $stream->shouldReceive('read')->once()->andReturn('');
    $stream->shouldReceive('eof')->once()->andReturnFalse();
    $stream->shouldReceive('close')->once();
    $this->downloadHttp->fakeSequence()->push($stream)->push($body);
    $tester    = downloadTester($this->downloadFilesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);

    expect($tester->execute($arguments))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('stopped before the end of the response')
        ->and(is_dir($target))->toBeFalse()
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();

    expect($tester->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'Hi']);
});

it('leaves an existing destination with a symbolic link untouched', function (): void {
    $target     = $this->downloadRoot . '/source/framework/13.x';
    $linkedFile = dirname($target) . '/original.txt';
    $link       = $target . '/link.txt';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($linkedFile, 'Original');

    $relativeTarget = '../' . basename($linkedFile);
    $command        = PHP_OS_FAMILY === 'Windows'
        ? ['cmd.exe', '/d', '/c', 'mklink', basename($link), str_replace('/', '\\', $relativeTarget)]
        : ['ln', '-s', $relativeTarget, basename($link)];

    (new Process($command, $target))->mustRun();

    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, [
        'repo/app.php' => '<?php __("A message");',
    ]));
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('Symbolic links are not allowed in source files:')
        ->and(is_link($link))->toBeTrue()
        ->and(realpath($link))->toBe(realpath($linkedFile))
        ->and($this->downloadFilesystem->get($linkedFile))->toBe('Original')
        ->and($this->downloadFilesystem->exists($target . '/framework.json'))->toBeFalse();
});

it('leaves an existing destination with a named pipe untouched', function (): void {
    if (function_exists('posix_mkfifo') === false) {
        $this->markTestSkipped('Creating named pipes requires POSIX support.');
    }

    $target = $this->downloadRoot . '/source/framework/13.x';
    $pipe   = $target . '/pipe';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');
    expect(posix_mkfifo($pipe, 0o600))->toBeTrue();

    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, ['repo/app.php' => '<?php __("A message");']));
    $filesystem = Mockery::mock(Filesystem::class)->makePartial();
    $filesystem->shouldNotReceive('copyDirectory');
    $tester = downloadTester($filesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('Unable to inspect source files in:')
        ->and(filetype($pipe))->toBe('fifo')
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep')
        ->and(is_dir(downloadState($target) . '/work'))->toBeFalse();
});

it('preserves existing files if preparation or either directory move fails', function (string $step, bool $throws = false): void {
    $target = str_replace('\\', '/', $this->downloadRoot) . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/en.json', '{"Hello":"Old"}');
    $state      = downloadState($target);
    $filesystem = Mockery::mock(Filesystem::class)->makePartial();

    if ($step === 'prepare') {
        $filesystem->shouldReceive('copyDirectory')->once()->with($target, $state . '/result')->andReturnFalse();
    } else {
        $from = $step === 'backup' ? $target : $state . '/result';
        $to   = $step === 'backup' ? $state . '/previous' : $target;
        $move = $filesystem->shouldReceive('moveDirectory')->once()->with($from, $to);

        if ($throws) {
            $move->andThrow(new RuntimeException('The filesystem could not move the directory.'));
        } else {
            $move->andReturnFalse();
        }
    }

    $body = downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"New"}']);
    downloadFake($this->downloadHttp, $body);
    $tester    = downloadTester($filesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);

    expect($tester->execute($arguments))->toBe(Command::FAILURE)
        ->and($this->downloadFilesystem->get($target . '/en.json'))->toBe('{"Hello":"Old"}')
        ->and(is_dir($state . '/work'))->toBeFalse()
        ->and(is_dir($state . '/previous'))->toBeFalse();

    if ($throws) {
        expect($tester->getDisplay())->toContain('The filesystem could not move the directory.');
    }

    expect(downloadTester($this->downloadFilesystem, $this->downloadHttp)->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'New']);
})->with([
    'prepare'       => ['prepare'],
    'backup'        => ['backup'],
    'backup throws' => ['backup', true],
    'publish'       => ['publish'],
]);

it('reports a failed PHP copy and preserves the previous destination until retry', function (): void {
    $target = str_replace('\\', '/', $this->downloadRoot) . '/source/framework/13.x';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $previous = '<?php return ["message" => "Old"];';
    $incoming = '<?php return ["message" => "New"];';
    $this->downloadFilesystem->put($target . '/messages.php', $previous);
    $body = downloadZip($this->downloadRoot, ['repo/lang/messages.php' => $incoming]);
    downloadFake($this->downloadHttp, $body);
    $filesystem = Mockery::mock(Filesystem::class)->makePartial();
    $filesystem->shouldReceive('copy')->once()->withArgs(
        fn (string $from, string $to): bool => str_ends_with(str_replace('\\', '/', $from), '/repo/lang/messages.php')
            && $to === downloadState($target) . '/result/messages.php',
    )->andReturnFalse();
    $arguments = downloadOptions($this->downloadRoot, [
        '--paths'     => ['lang'],
        '--only-copy' => true,
        '--sha256'    => hash('sha256', $body),
    ]);
    $tester = downloadTester($filesystem, $this->downloadHttp);

    expect($tester->execute($arguments))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('Unable to copy translation file')
        ->and($this->downloadFilesystem->get($target . '/messages.php'))->toBe($previous);

    expect(downloadTester($this->downloadFilesystem, $this->downloadHttp)->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->get($target . '/messages.php'))->toBe($incoming);
});

it('retains the old directory if publication and recovery both fail', function (bool $throws): void {
    $target = str_replace('\\', '/', $this->downloadRoot) . '/source/framework/13.x';
    $state  = downloadState($target);
    $backup = $state . '/previous';
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/en.json', '{"Hello":"Old"}');
    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"New"}']));
    $filesystem = Mockery::mock(Filesystem::class)->makePartial();
    $filesystem->shouldReceive('moveDirectory')->once()->with($state . '/result', $target)->andReturnFalse();
    $restore = $filesystem->shouldReceive('moveDirectory')->twice()->with($backup, $target);

    if ($throws) {
        $restore->andThrow(new RuntimeException('The filesystem could not restore the directory.'));
    } else {
        $restore->andReturnFalse();
    }
    $tester    = downloadTester($filesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);

    for ($run = 0; $run < 2; $run++) {
        expect($tester->execute($arguments))->toBe(Command::FAILURE)
            ->and($tester->getDisplay())->toContain('The previous files are preserved at ' . $backup)
            ->and($this->downloadFilesystem->get($backup . '/en.json'))->toBe('{"Hello":"Old"}')
            ->and(is_dir($target))->toBeFalse();
    }

    $this->downloadHttp->assertSentCount(1);

    expect(downloadTester($this->downloadFilesystem, $this->downloadHttp)->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'New'])
        ->and(is_dir($backup))->toBeFalse();
})->with(['unsuccessful move' => false, 'move throws' => true]);

it('preserves the published directory when workspace cleanup fails', function (bool $backupCleanup): void {
    $target   = str_replace('\\', '/', $this->downloadRoot) . '/source/framework/13.x';
    $leftover = downloadState($target) . ($backupCleanup ? '/previous' : '/work');
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/en.json', '{"Hello":"Old"}');
    downloadFake($this->downloadHttp, downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"New"}']));
    $filesystem = Mockery::mock(Filesystem::class)->makePartial();
    $filesystem->shouldReceive('deleteDirectory')->twice()->with($leftover)->andReturnFalse();
    $tester    = downloadTester($filesystem, $this->downloadHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);

    expect($tester->execute($arguments))->toBe($backupCleanup ? Command::FAILURE : Command::SUCCESS)
        ->and($tester->getDisplay())->toContain($leftover)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'New'])
        ->and(is_dir($leftover))->toBeTrue();

    expect($tester->execute($arguments))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain('Unable to remove the download workspace')
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'New']);
    $this->downloadHttp->assertSentCount(1);

    expect(downloadTester($this->downloadFilesystem, $this->downloadHttp)->execute($arguments))->toBe(Command::SUCCESS)
        ->and(is_dir($leftover))->toBeFalse();
})->with(['previous snapshot' => true, 'temporary download' => false]);

it('rejects occupied lock and recovery paths before downloading', function (string $name, string $message): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $state  = downloadState($target);
    $this->downloadFilesystem->ensureDirectoryExists($state);
    $this->downloadFilesystem->ensureDirectoryExists($target);
    $this->downloadFilesystem->put($target . '/keep.txt', 'Keep');

    if ($name === 'lock') {
        $this->downloadFilesystem->ensureDirectoryExists($state . '/lock');
    } else {
        $this->downloadFilesystem->put($state . '/work', 'Keep this file too');
    }

    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($tester->getDisplay())->toContain($message)
        ->and($this->downloadFilesystem->get($target . '/keep.txt'))->toBe('Keep');
    $this->downloadHttp->assertNothingSent();
})->with([
    'lock path occupied by a directory' => ['lock', 'Unable to lock the download destination'],
    'work path occupied by a file'      => ['work', 'Expected a directory without symbolic links'],
]);

it('recovers the previous directory at the start of the next download', function (): void {
    $target = $this->downloadRoot . '/source/framework/13.x';
    $state  = downloadState($target);
    $this->downloadFilesystem->ensureDirectoryExists($state . '/previous');
    $this->downloadFilesystem->put($state . '/previous/original.txt', 'Original');
    $this->downloadFilesystem->ensureDirectoryExists($state . '/result');
    $this->downloadFilesystem->put($state . '/result/interrupted.txt', 'Staged');

    downloadFake($this->downloadHttp, 'unavailable', 503);
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute(downloadOptions($this->downloadRoot)))->toBe(Command::FAILURE)
        ->and($this->downloadFilesystem->get($target . '/original.txt'))->toBe('Original')
        ->and(is_file($target . '/interrupted.txt'))->toBeFalse()
        ->and(is_dir($state . '/previous'))->toBeFalse()
        ->and(is_dir($state . '/result'))->toBeFalse();
});

it('rejects a second download while the destination is locked', function (): void {
    $target     = $this->downloadRoot . '/source/framework/13.x';
    $body       = downloadZip($this->downloadRoot, ['repo/lang/en.json' => '{"Hello":"Hi"}']);
    $secondHttp = new Factory;
    $secondHttp->preventStrayRequests();
    $second    = downloadTester($this->downloadFilesystem, $secondHttp);
    $arguments = downloadOptions($this->downloadRoot, ['--paths' => ['lang'], '--only-copy' => true]);

    $this->downloadHttp->fake(function () use ($arguments, $body, $second) {
        expect($second->execute($arguments))->toBe(Command::FAILURE)
            ->and($second->getDisplay())->toContain('Unable to lock the download destination');

        return Factory::response($body);
    });
    $tester = downloadTester($this->downloadFilesystem, $this->downloadHttp);

    expect($tester->execute($arguments))->toBe(Command::SUCCESS)
        ->and($this->downloadFilesystem->json($target . '/en.json'))->toBe(['Hello' => 'Hi']);
    $secondHttp->assertNothingSent();
});

it('retains the public download diagnostic factories for callers', function (Closure $factory, string $type, string $message): void {
    $exception = $factory();

    expect($exception)->toBeInstanceOf($type)
        ->and($exception->getMessage())->toBe($message);
})->with([
    'missing ZIP extension' => [
        DownloadArchiveException::zipExtensionRequired(...),
        DownloadArchiveException::class,
        'The PHP zip extension is required.',
    ],
    'unreadable entry attributes' => [
        static fn (): DownloadArchiveException => DownloadArchiveException::entryAttributesUnavailable('repo/lang/en.json'),
        DownloadArchiveException::class,
        'Unable to inspect ZIP entry attributes: repo/lang/en.json.',
    ],
    'unavailable working directory' => [
        SourcePathException::workingDirectoryUnavailable(...),
        SourcePathException::class,
        'Unable to resolve the current working directory.',
    ],
    'destination normalization failure' => [
        SourcePathException::destinationNormalizationFailed(...),
        SourcePathException::class,
        'Unable to normalize the destination directory.',
    ],
    'resolved destination outside the project' => [
        static fn (): SourcePathException => SourcePathException::outsideProjectRoot('project/source'),
        SourcePathException::class,
        'Directory escapes the project root: project/source.',
    ],
]);

it('preserves the path and original cause when cleaning up an incomplete file fails', function (): void {
    $cause     = new RuntimeException('Disk is read-only.', 17);
    $exception = SourcePublicationException::incompleteFileRemovalFailed('source/en.json', $cause);

    expect($exception->getMessage())->toBe('Unable to remove incomplete file: source/en.json.')
        ->and($exception->getCode())->toBe(17)
        ->and($exception->getPrevious())->toBe($cause);
});

it('reports the affected destination when no backup is available', function (): void {
    $cause     = new RuntimeException('The destination could not be restored.');
    $exception = SourcePublicationException::restoreFailed('source/framework/13.x', null, $cause);

    expect($exception->getMessage())->toBe('Unable to restore source files. Incomplete files may remain at source/framework/13.x.')
        ->and($exception->getPrevious())->toBe($cause);
});
