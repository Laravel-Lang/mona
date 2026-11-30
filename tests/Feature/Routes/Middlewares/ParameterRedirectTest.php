<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Workbench\App\Constants\FakeLocale;
use Workbench\App\Constants\FakeTranslation;

use function Pest\Laravel\getJson;

test('main locale', function (string $locale, string $translation): void {
    setCustomLocale();

    $foo = 'test';

    getJson(route('via.parameter.redirect', ['key' => $foo, 'locale' => $locale]))
        ->assertSuccessful()
        ->assertJsonPath($foo, $translation);

    assertEventDispatched();
})->with('direct locales');

test('aliased locale', function (string $locale): void {
    $foo = 'test';

    setCustomLocale();

    getJson(route('via.parameter.redirect', ['key' => $foo, 'locale' => $locale]))
        ->assertSuccessful()
        ->assertJsonPath($foo, FakeTranslation::French);

    assertEventDispatched();
})->with('aliased locales');

test('empty locale', function (int|string|null $locale): void {
    $foo = 'test';

    getJson(route('via.parameter.redirect', ['key' => $foo, 'locale' => $locale]))
        ->assertRedirectToRoute('via.parameter.redirect', [
            'locale' => FakeLocale::DefaultAlias,
            'key'    => $foo,
        ]);

    assertEventNotDispatched();
})->with('incorrect locales');

test('uninstalled locale', function (string $locale): void {
    $foo = 'test';

    getJson(route('via.parameter.redirect', ['key' => $foo, 'locale' => $locale]))
        ->assertRedirectToRoute('via.parameter.redirect', [
            'locale' => FakeLocale::DefaultAlias,
            'key'    => $foo,
        ]);

    assertEventNotDispatched();
})->with('uninstalled locales');

test('unknown locale', function (int|string $locale): void {
    $foo = 'test';

    getJson(route('via.parameter.redirect', ['key' => $foo, 'locale' => $locale]))
        ->assertRedirectToRoute('via.parameter.redirect', [
            'locale' => FakeLocale::DefaultAlias,
            'key'    => $foo,
        ]);

    assertEventNotDispatched();
})->with('unknown locales');

test('not named', function (int|string|null $locale): void {
    $foo = 'test';

    getJson(url('not-named/redirect/' . $foo . '/' . $locale))
        ->assertSuccessful()
        ->assertJsonPath($foo, FakeTranslation::French);

    assertEventNotDispatched();
})->with('incorrect locales');

test('localizing redirects preserve the raw query and the method and body when needed', function (
    string $method,
    int $status,
): void {
    Route::localizedGroup(function (): void {
        Route::match(['GET', 'POST', 'PATCH'], 'submit/{item}', fn (Request $request, string $item): array => [
            'item'   => $item,
            'method' => $request->method(),
            'value'  => $request->json('value'),
        ])->name('submit');
    });

    $query   = '?tag=first&locale=keep&tag=second&text=a%20b';
    $payload = $method === 'GET' ? [] : ['value' => 'retained'];

    $redirect = $this->json($method, '/invalid/submit/42' . $query, $payload)
        ->assertStatus($status)
        ->assertRedirect(route('submit', ['item' => 42]) . $query);

    $this->json($method, $redirect->headers->get('Location'), $payload)
        ->assertOk()
        ->assertJsonPath('item', '42')
        ->assertJsonPath('method', $method)
        ->assertJsonPath('value', $payload['value'] ?? null);
})->with([
    'GET'   => ['GET', 302],
    'POST'  => ['POST', 307],
    'PATCH' => ['PATCH', 307],
]);
