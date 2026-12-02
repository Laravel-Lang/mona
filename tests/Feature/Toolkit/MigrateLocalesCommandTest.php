<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use LaravelLang\Toolkit\Commands\MigrateLocalesCommand;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;

beforeEach(function (): void {
    $this->migrationFilesystem = new Filesystem;
    $this->migrationDirectory  = sys_get_temp_dir() . '/mona-migrate-' . bin2hex(random_bytes(8));
});

afterEach(function (): void {
    $this->migrationFilesystem->deleteDirectory($this->migrationDirectory);
});

it('migrates legacy dictionaries to an explicit or default target', function (bool $explicitTarget): void {
    $filesystem = $this->migrationFilesystem;
    $project    = $this->migrationDirectory . '/Legacy project';
    $target     = $explicitTarget ? $this->migrationDirectory . '/New locales' : $project . '/locales';
    $legacy     = $project . '/locales/fr';
    $locale     = $target . '/fr';
    $jsonSource = $project . '/source/messages.json';
    $phpSource  = $project . '/source/framework/12/messages.php';
    $olderPhp   = $project . '/source/framework/11/messages.php';

    $fixtures = [
        $jsonSource                   => '{"greeting":"Hello","invalid":"Invalid :ATTRIBUTE"}',
        $phpSource                    => '<?php return ["nested" => ["name" => "Name", "status" => 403, "unsupported" => true, "invalid" => "Missing :attribute", "required" => "Required :attribute"]];',
        $olderPhp                     => '<?php return ["nested" => ["name" => "Name", "status" => "403"]];',
        $legacy . '/json.json'        => '{"Hello":"Bonjour","0":"0","Name":"Nom JSON"}',
        $legacy . '/php.json'         => '{"nested.name":"Nom","nested.status":"Interdit","nested.unsupported":"Invalide","nested.obsolete":"Ancien"}',
        $legacy . '/json-inline.json' => '{"Invalid :ATTRIBUTE":"Attribut invalide"}',
        $legacy . '/php-inline.json'  => '{"nested.invalid":"Attribut manquant","nested.required":"Attribut requis"}',
        $legacy . '/_excludes.json'   => '["Name","Hello"]',
        $locale . '/default.json'     => '{"Hello":"Ancien","Another greeting":"Bonjour"}',
        $locale . '/inline.json'      => '{"Invalid :ATTRIBUTE":"Ancien","Another :attribute":"Autre attribut"}',
        $locale . '/_settings.json'   => '{"excludes":["Already excluded","Name"],"description":"Keep"}',
    ];

    writeMigrationFixtures($filesystem, $fixtures);

    $tester = runLocaleMigration($project, $explicitTarget ? $target : null);

    expect($tester->getStatusCode())->toBe(Command::SUCCESS, $tester->getErrorOutput())
        ->and($filesystem->json($locale . '/default.json'))->toBe([
            0                  => '0',
            403                => 'Interdit',
            'Another greeting' => 'Bonjour',
            'Hello'            => 'Bonjour',
            'Name'             => 'Nom',
        ])
        ->and($filesystem->json($locale . '/inline.json'))->toBe([
            'Another :attribute'  => 'Autre attribut',
            'Invalid :ATTRIBUTE'  => 'Attribut invalide',
            'Missing :attribute'  => 'Attribut manquant',
            'Required :attribute' => 'Attribut requis',
        ])
        ->and($filesystem->json($locale . '/_settings.json'))->toBe([
            'excludes'    => ['Already excluded', 'Name', 'Hello'],
            'description' => 'Keep',
        ])
        ->and($filesystem->get($jsonSource))->toBe($fixtures[$jsonSource])
        ->and($filesystem->get($phpSource))->toBe($fixtures[$phpSource])
        ->and($filesystem->get($olderPhp))->toBe($fixtures[$olderPhp]);

    foreach (['json.json', 'php.json', 'json-inline.json', 'php-inline.json', '_excludes.json'] as $filename) {
        expect($filesystem->exists($legacy . '/' . $filename))->toBeFalse("Legacy file $filename still exists.");
    }

    $paths     = array_map(fn (string $file): string => "$locale/$file", ['default.json', 'inline.json', '_settings.json']);
    $published = array_map($filesystem->get(...), $paths);

    expect(runLocaleMigration($project, $explicitTarget ? $target : null)->getStatusCode())->toBe(Command::SUCCESS)
        ->and(array_map($filesystem->get(...), $paths))->toBe($published);
})->with(['explicit target' => [true], 'default target' => [false]]);

it('preserves all files when a PHP key maps to different phrases across versions', function (): void {
    $filesystem = $this->migrationFilesystem;
    $project    = $this->migrationDirectory . '/project';
    $target     = $this->migrationDirectory . '/target';
    $legacy     = $project . '/locales/fr';
    $fixtures   = [
        $project . '/source/framework/11/messages.php' => '<?php return ["greeting" => "Hello"];',
        $project . '/source/framework/12/messages.php' => '<?php return ["greeting" => "Welcome"];',
        $legacy . '/php.json'                          => '{"greeting":"Bonjour"}',
        $legacy . '/json-inline.json'                  => '{"Hello":"Salut"}',
        $legacy . '/_excludes.json'                    => '["Hello"]',
        $target . '/fr/default.json'                   => '{"Welcome":"Previous"}',
    ];

    writeMigrationFixtures($filesystem, $fixtures);

    $tester = runLocaleMigration($project, $target);

    expect($tester->getStatusCode())->toBe(Command::FAILURE)
        ->and(str_replace('\\', '/', $tester->getErrorOutput()))->toContain(
            'greeting',
            'source/framework/11/messages.php',
            'source/framework/12/messages.php',
        )
        ->and($filesystem->exists($target . '/fr/inline.json'))->toBeFalse()
        ->and($filesystem->exists($target . '/fr/_settings.json'))->toBeFalse();

    foreach ($fixtures as $path => $contents) {
        expect($filesystem->get($path))->toBe($contents);
    }
});

it('keeps both dictionaries when either is invalid', function (string $legacyContents, string $targetContents): void {
    $filesystem = $this->migrationFilesystem;
    $project    = $this->migrationDirectory . '/project';
    $target     = $this->migrationDirectory . '/target';
    $legacy     = $project . '/locales/fr/json.json';
    $dictionary = $target . '/fr/default.json';

    writeMigrationFixtures($filesystem, [
        $project . '/source/messages.json' => '{"Hello":"Hello"}',
        $legacy                            => $legacyContents,
        $dictionary                        => $targetContents,
    ]);

    $tester = runLocaleMigration($project, $target);

    expect($tester->getStatusCode())->not->toBe(Command::SUCCESS)
        ->and($filesystem->get($legacy))->toBe($legacyContents)
        ->and($filesystem->get($dictionary))->toBe($targetContents);
})->with([
    'malformed legacy dictionary' => ['{broken', '{"Hello":"Salut"}'],
    'scalar target dictionary'    => ['{"Hello":"Bonjour"}', '42'],
]);

it('reports a missing source directory', function (): void {
    $project = $this->migrationDirectory . '/project';
    $target  = $this->migrationDirectory . '/target';
    $legacy  = $project . '/locales/fr/json.json';
    writeMigrationFixtures($this->migrationFilesystem, [$legacy => '{"Hello":"Bonjour"}']);

    $tester = runLocaleMigration($project, $target);

    expect($tester->getStatusCode())->toBe(Command::FAILURE)
        ->and(preg_replace('/\s+/', ' ', $tester->getErrorOutput()))->toContain('directory does not exist')
        ->and($this->migrationFilesystem->exists($target))->toBeFalse()
        ->and($this->migrationFilesystem->get($legacy))->toBe('{"Hello":"Bonjour"}');
});

it('preserves originals and all published dictionaries when a later destination cannot be staged', function (): void {
    $filesystem   = $this->migrationFilesystem;
    $project      = $this->migrationDirectory . '/project';
    $target       = $this->migrationDirectory . '/target';
    $french       = $project . '/locales/fr/json.json';
    $ukrainian    = $project . '/locales/uk/json.json';
    $frenchOutput = $target . '/fr/default.json';
    $blocked      = $target . '/uk';

    writeMigrationFixtures($filesystem, [
        $project . '/source/messages.json' => '{"Hello":"Hello"}',
        $french                            => '{"Hello":"Bonjour"}',
        $ukrainian                         => '{"Hello":"Привіт"}',
        $frenchOutput                      => '{"Hello":"Previous"}',
        $blocked                           => 'Destination blocked',
    ]);

    $failed = runLocaleMigration($project, $target);

    expect($failed->getStatusCode())->toBe(Command::FAILURE)
        ->and($failed->getErrorOutput())->toContain('Unable to create migration directory')
        ->and($filesystem->get($french))->toBe('{"Hello":"Bonjour"}')
        ->and($filesystem->get($ukrainian))->toBe('{"Hello":"Привіт"}')
        ->and($filesystem->get($frenchOutput))->toBe('{"Hello":"Previous"}');

    $filesystem->delete($blocked);

    expect(runLocaleMigration($project, $target)->getStatusCode())->toBe(Command::SUCCESS)
        ->and($filesystem->json($frenchOutput))->toBe(['Hello' => 'Bonjour'])
        ->and($filesystem->json($target . '/uk/default.json'))->toBe(['Hello' => 'Привіт'])
        ->and($filesystem->exists($french))->toBeFalse()
        ->and($filesystem->exists($ukrainian))->toBeFalse();
});

it('does not create a target when there are no legacy dictionaries', function (): void {
    $project = $this->migrationDirectory . '/project';
    $target  = $this->migrationDirectory . '/target';
    $this->migrationFilesystem->ensureDirectoryExists($project . '/source');

    $tester = runLocaleMigration($project, $target);

    expect($tester->getStatusCode())->toBe(Command::SUCCESS, $tester->getErrorOutput())
        ->and($this->migrationFilesystem->exists($target))->toBeFalse();
});

it('preserves legacy exclusions until invalid target settings are corrected', function (): void {
    $filesystem = $this->migrationFilesystem;
    $project    = $this->migrationDirectory . '/project';
    $legacy     = $project . '/locales/fr/_excludes.json';
    $target     = $this->migrationDirectory . '/target';
    $settings   = $target . '/fr/_settings.json';
    $invalid    = '{"excludes":"Hello","description":"Keep"}';
    writeMigrationFixtures($filesystem, [
        $project . '/source/messages.json' => '{"Hello":"Hello"}',
        $legacy                            => '["Hello"]',
        $settings                          => $invalid,
    ]);

    $failed = runLocaleMigration($project, $target);

    expect($failed->getStatusCode())->toBe(Command::FAILURE)
        ->and($failed->getErrorOutput())->toContain('_settings.json', 'excludes')
        ->and($filesystem->get($legacy))->toBe('["Hello"]')
        ->and($filesystem->get($settings))->toBe($invalid);

    $filesystem->put($settings, '{"excludes":["Other"],"description":"Keep"}');

    expect(runLocaleMigration($project, $target)->getStatusCode())->toBe(Command::SUCCESS)
        ->and($filesystem->json($settings))->toBe(['excludes' => ['Other', 'Hello'], 'description' => 'Keep'])
        ->and(is_file($legacy))->toBeFalse();
});

it('retains the input needed to preserve translation precedence after cleanup fails', function (): void {
    $files   = $this->migrationFilesystem;
    $project = $this->migrationDirectory . '/project';
    $target  = $this->migrationDirectory . '/target';
    $json    = $project . '/locales/fr/json.json';
    $php     = $project . '/locales/fr/php.json';
    $output  = $target . '/fr/default.json';

    writeMigrationFixtures($files, [
        $project . '/source/messages.php' => '<?php return ["hello" => "Hello"];',
        $json                             => '{"Hello":"Salut"}',
        $php                              => '{"hello":"Bonjour"}',
    ]);

    $filesystem = Mockery::mock(Filesystem::class)->makePartial();
    $filesystem->shouldReceive('delete')->once()->with($json)->andReturnFalse();

    $failed = runLocaleMigration($project, $target, $filesystem);

    expect($failed->getStatusCode())->toBe(Command::FAILURE)
        ->and($failed->getErrorOutput())->toContain('Unable to remove migrated legacy file')
        ->and(is_file($json))->toBeTrue()
        ->and(is_file($php))->toBeTrue()
        ->and($files->json($output))->toBe(['Hello' => 'Bonjour']);

    expect(runLocaleMigration($project, $target)->getStatusCode())->toBe(Command::SUCCESS)
        ->and($files->json($output))->toBe(['Hello' => 'Bonjour'])
        ->and(is_file($json))->toBeFalse()
        ->and(is_file($php))->toBeFalse();
});

it('preserves the original and allows a retry when publication cannot finish', function (string $operation, string $message): void {
    $files   = $this->migrationFilesystem;
    $project = $this->migrationDirectory . '/project';
    $target  = $this->migrationDirectory . '/target';
    $legacy  = $project . '/locales/fr/json.json';
    $output  = $target . '/fr/default.json';

    writeMigrationFixtures($files, [
        $project . '/source/messages.json' => '{"Hello":"Hello"}',
        $legacy                            => '{"Hello":"Bonjour"}',
    ]);

    $filesystem = Mockery::mock(Filesystem::class)->makePartial();
    $failure    = $filesystem->shouldReceive($operation)->once();

    if ($operation === 'makeDirectory') {
        // The directory disappears just after creation.
        $failure->with(dirname($output), 0o755, true, true)->andReturnTrue();
    } elseif ($operation === 'put') {
        $failure->andReturn(1);
    } else {
        $failure->andReturnFalse();
    }

    $failed = runLocaleMigration($project, $target, $filesystem);

    expect($failed->getStatusCode())->toBe(Command::FAILURE)
        ->and($failed->getErrorOutput())->toContain($message)
        ->and($files->get($legacy))->toBe('{"Hello":"Bonjour"}')
        ->and(is_file($output))->toBeFalse()
        ->and(glob(dirname($output) . '/.mona-*') ?: [])->toBe([]);

    expect(runLocaleMigration($project, $target)->getStatusCode())->toBe(Command::SUCCESS)
        ->and($files->json($output))->toBe(['Hello' => 'Bonjour'])
        ->and(is_file($legacy))->toBeFalse();
})->with([
    'cannot open temporary file' => ['makeDirectory', 'Unable to stage migrated file'],
    'incomplete write'           => ['put', 'Unable to write the complete migrated file'],
    'cannot publish result'      => ['move', 'Unable to publish migrated file'],
]);

function writeMigrationFixtures(Filesystem $filesystem, array $fixtures): void
{
    foreach ($fixtures as $path => $contents) {
        $filesystem->ensureDirectoryExists(dirname($path));
        $filesystem->put($path, $contents);
    }
}

function runLocaleMigration(string $project, ?string $target, ?Filesystem $filesystem = null): ApplicationTester
{
    $application = new Application;
    $application->setAutoExit(false);
    $application->setCatchErrors(true);
    $application->addCommand(new MigrateLocalesCommand($filesystem ?? new Filesystem));

    $arguments = ['command' => 'migrate-locales', 'project' => $project, '--no-interaction' => true];

    if ($target !== null) {
        $arguments['--target'] = $target;
    }

    $tester = new ApplicationTester($application);
    $tester->run($arguments, ['capture_stderr_separately' => true]);

    return $tester;
}
