<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use LaravelLang\Filesystem\TranslationLoader;

use function LaravelLang\Routes\localizedRoute;

require (getenv('COMPOSER_VENDOR_DIR') ?: __DIR__ . '/vendor') . '/autoload.php';

try {
    $app = require __DIR__ . '/bootstrap/app.php';

    $request = Request::create('http://localhost/de/catalog/book', server: ['HTTP_ACCEPT_LANGUAGE' => '']);
    $kernel  = $app->make(Kernel::class);

    $response = $kernel->handle($request);

    if ($response->getStatusCode() !== 200 || $response->getContent() !== 'de:book') {
        throw new RuntimeException('The localized route did not return its German response.');
    }

    if (localizedRoute('catalog.show', ['locale' => 'de', 'item' => 'book'], absolute: false) !== '/de/catalog/book') {
        throw new RuntimeException('The installed Routes package did not generate the correct URL.');
    }

    if ($app['translator']->get('pagination.next', locale: 'de') !== 'Weiter &raquo;') {
        throw new RuntimeException('Publisher did not translate pagination using the installed Library package.');
    }

    if ($app['translator']->get('Mona package smoke test') !== 'Fallback translation') {
        throw new RuntimeException('The registered JSON fallback provider did not return the fallback translation.');
    }

    $loader = $app['translation.loader'];

    if (! $loader instanceof TranslationLoader || $app['translator']->getLoader() !== $loader) {
        throw new RuntimeException('The translator did not use the protected Laravel loader binding.');
    }

    $kernel->terminate($request, $response);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
