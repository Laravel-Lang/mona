<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

test('cached localized routes reserve locale slugs and preserve the query, method and body on redirect', function (): void {
    $files   = new Filesystem;
    $path    = sys_get_temp_dir() . '/mona-route-cache-' . Str::uuid();
    $project = dirname(__DIR__, 3);

    try {
        $files->ensureDirectoryExists($path . '/bootstrap/cache');
        $files->ensureDirectoryExists($path . '/lang/de');
        $files->copy($project . '/tests/Fixtures/Models/LaravelApp/artisan', $path . '/artisan');
        $files->ensureDirectoryExists($path . '/vendor');
        $files->copyDirectory($project . '/src/LocaleNames', $path . '/vendor/mona-locale-names');
        $files->put($path . '/vendor/autoload.php', <<<'PHP'
            <?php
            require getenv('MONA_TEST_AUTOLOAD');

            // Load the fixture's package before the checkout's optimized class map.
            $loader = new Composer\Autoload\ClassLoader(__DIR__);
            $loader->addPsr4('LaravelLang\\LocaleNames\\', __DIR__ . '/mona-locale-names/src');
            $loader->register(true);

            return $loader;
            PHP);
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

            Route::localizedGroup(static function (): void {
                Route::get('/{page?}', static fn (?string $page = null): array => [
                    'locale' => app()->getLocale(),
                    'page' => $page,
                ])->name('pages.show');
            });
            PHP);
        $files->put($path . '/exercise.php', <<<'PHP'
            <?php

            use Illuminate\Contracts\Http\Kernel;
            use Illuminate\Http\Request;

            use function LaravelLang\Routes\localizedRoute;

            require __DIR__ . '/vendor/autoload.php';
            $app = require __DIR__ . '/bootstrap/app.php';
            $kernel = $app->make(Kernel::class);
            $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_ACCEPT_LANGUAGE' => ''];
            $body = '{"label":"kept"}';

            $request = Request::create('http://localhost/account/invalid/settings/42?tag=a&tag=b', 'POST', server: $server, content: $body);
            $redirect = $kernel->handle($request);
            $destination = $redirect->headers->get('Location');
            $response = $destination === null ? null : $kernel->handle(Request::create($destination, 'POST', server: $server, content: $body));

            $getPage = static function (string $url) use ($kernel, $server): array {
                $response = $kernel->handle(Request::create('http://localhost' . $url, server: $server));

                return [$response->getStatusCode(), json_decode($response->getContent(), true)];
            };
            $pageUrl = localizedRoute('pages.show', ['locale' => 'de'], absolute: false);

            echo json_encode([
                'cached' => $app->routesAreCached(),
                'redirect' => $redirect->getStatusCode(),
                'location' => $destination,
                'response' => $response?->getStatusCode(),
                'result' => $response ? json_decode($response->getContent(), true) : null,
                'page_url' => $pageUrl,
                'ordinary_page' => $getPage('/deals'),
                'localized_page' => $getPage($pageUrl),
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
            'cached'         => true,
            'redirect'       => 307,
            'location'       => 'http://localhost/account/settings/42?tag=a&tag=b',
            'response'       => 200,
            'result'         => ['item' => '42', 'method' => 'POST', 'body' => ['label' => 'kept']],
            'page_url'       => '/de',
            'ordinary_page'  => [200, ['locale' => 'en', 'page' => 'deals']],
            'localized_page' => [200, ['locale' => 'de', 'page' => null]],
        ]);
    } finally {
        $files->deleteDirectory($path);
    }
});
