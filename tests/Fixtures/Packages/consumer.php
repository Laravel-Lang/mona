<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use LaravelLang\Translator\TranslationAgent;
use LaravelLang\Translator\Translator;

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

    TranslationAgent::fake([['translation' => 'Guten Morgen']]);

    if ($app->make(Translator::class)->translate('Good morning', 'German') !== 'Guten Morgen') {
        throw new RuntimeException('The installed Translator package did not return the AI translation.');
    }

    $kernel->terminate($request, $response);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
