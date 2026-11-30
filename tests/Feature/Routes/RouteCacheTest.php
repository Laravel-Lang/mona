<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

test('cached localized routes preserve the query, method and body when redirecting to a named parent group', function (): void {
    $files   = new Filesystem;
    $path    = sys_get_temp_dir() . '/mona-route-cache-' . Str::uuid();
    $project = dirname(__DIR__, 3);

    try {
        $files->ensureDirectoryExists($path . '/bootstrap/cache');
        $files->copy($project . '/tests/Fixtures/Models/LaravelApp/artisan', $path . '/artisan');
        $files->ensureDirectoryExists($path . '/vendor');
        $files->put($path . '/vendor/autoload.php', '<?php return require getenv(\'MONA_TEST_AUTOLOAD\');');
        $files->put($path . '/bootstrap/app.php', <<<'PHP'
            <?php

            use Illuminate\Foundation\Application;
            use Illuminate\Foundation\Configuration\Middleware;
            use LaravelLang\Config\LangConfigServiceProvider;
            use LaravelLang\Routes\LangRoutesServiceProvider;

            return Application::configure(dirname(__DIR__))
                ->withProviders([LangConfigServiceProvider::class, LangRoutesServiceProvider::class])
                ->withRouting(web: dirname(__DIR__) . '/routes.php')
                ->withMiddleware(static function (Middleware $middleware): void {
                    $middleware->validateCsrfTokens(except: ['*']);
                })
                ->withExceptions()
                ->create();
            PHP);
        $files->put($path . '/routes.php', <<<'PHP'
            <?php

            use Illuminate\Http\Request;
            use Illuminate\Support\Facades\Route;

            Route::prefix('account')->name('account.')->group(static function (): void {
                Route::localizedGroup(static function (): void {
                    Route::post('settings/{item}', static fn (Request $request, string $item): array => [
                        'item' => $item,
                        'method' => $request->method(),
                        'body' => $request->json()->all(),
                    ])->name('save');
                });
            });
            PHP);
        $files->put($path . '/exercise.php', <<<'PHP'
            <?php

            use Illuminate\Contracts\Http\Kernel;
            use Illuminate\Http\Request;

            require __DIR__ . '/vendor/autoload.php';
            $app = require __DIR__ . '/bootstrap/app.php';
            $kernel = $app->make(Kernel::class);
            $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
            $body = '{"label":"kept"}';

            $request = Request::create('http://localhost/account/invalid/settings/42?tag=a&tag=b', 'POST', server: $server, content: $body);
            $redirect = $kernel->handle($request);
            $destination = $redirect->headers->get('Location');
            $response = $destination === null ? null : $kernel->handle(Request::create($destination, 'POST', server: $server, content: $body));

            echo json_encode([
                'cached' => $app->routesAreCached(),
                'redirect' => $redirect->getStatusCode(),
                'location' => $destination,
                'response' => $response?->getStatusCode(),
                'result' => $response ? json_decode($response->getContent(), true) : null,
            ], JSON_THROW_ON_ERROR);
            PHP);

        $run = static fn (string ...$arguments): string => (new Process([PHP_BINARY, '-d', 'opcache.enable_cli=0', ...$arguments], $path, [
            'APP_ENV'             => 'testing',
            'APP_KEY'             => 'base64:' . base64_encode(str_repeat('a', 32)),
            'APP_LOCALE'          => 'en',
            'APP_FALLBACK_LOCALE' => 'en',
            'APP_ROUTES_CACHE'    => false,
            'COMPOSER_VENDOR_DIR' => false,
            'MONA_TEST_AUTOLOAD'  => $project . '/vendor/autoload.php',
            'SESSION_DRIVER'      => 'array',
        ]))->mustRun()->getOutput();

        $run('artisan', 'route:cache');

        expect($run('exercise.php'))->json()->toBe([
            'cached'   => true,
            'redirect' => 307,
            'location' => 'http://localhost/account/settings/42?tag=a&tag=b',
            'response' => 200,
            'result'   => ['item' => '42', 'method' => 'POST', 'body' => ['label' => 'kept']],
        ]);
    } finally {
        $files->deleteDirectory($path);
    }
});
