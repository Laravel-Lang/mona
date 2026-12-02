<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Lang;
use LaravelLang\Exceptions\InvalidTranslationValueException;
use Workbench\App\Constants\FakeLocale;

beforeEach(function (): void {
    config()->set('app.locale', FakeLocale::Incorrect1);
});
test('php', function (): void {
    expect(__('custom.failed'))->toMatchSnapshot();
    expect(__('custom.password'))->toMatchSnapshot();
});
test('json', function (): void {
    expect(__('Remember Me'))->toMatchSnapshot();
    expect(__('You are logged in!'))->toMatchSnapshot();
});

test('a missing key is returned verbatim', function (): void {
    expect(__('Missing translation'))->toBe('Missing translation');
});

test('fallback JSON replaces placeholders and respects explicit opt-out', function (): void {
    file_put_contents(lang_path('de.json'), json_encode(['Welcome :name' => 'Willkommen :name'], JSON_THROW_ON_ERROR));

    expect(__('Welcome :name', ['name' => 'Mona']))->toBe('Willkommen Mona')
        ->and(Lang::get('Welcome :name', ['name' => 'Mona'], fallback: false))->toBe('Welcome Mona');
});

test('fallback JSON takes precedence over current PHP when fallback is enabled', function (): void {
    app()->setLocale('fr');
    file_put_contents(lang_path('de.json'), json_encode(['collision.greeting' => 'JSON :name'], JSON_THROW_ON_ERROR));
    file_put_contents(lang_path('fr/collision.php'), '<?php return ["greeting" => "PHP :name"];');

    expect(__('collision.greeting', ['name' => 'Mona']))->toBe('JSON Mona')
        ->and(Lang::get('collision.greeting', ['name' => 'Mona'], fallback: false))->toBe('PHP Mona');
});

test('fallback JSON uses its own plural rules when the current PHP key exists', function (): void {
    app()->setLocale('en');
    app()->setFallbackLocale('ru');
    file_put_contents(lang_path('en/collision.php'), '<?php return ["apples" => ":count apple|:count apples"];');
    file_put_contents(lang_path('ru.json'), json_encode([
        'collision.apples' => ':count яблоко|:count яблока|:count яблок',
    ], JSON_THROW_ON_ERROR));

    expect(Lang::choice('collision.apples', 5))->toBe('5 яблок');
});

test('a PHP translation uses the requested locale for plural rules', function (?string $fallback): void {
    ensureLang('ru');
    file_put_contents(lang_path('ru/fruit.php'), '<?php return ["apples" => ":count яблоко|:count яблока|:count яблок"];');
    Lang::setFallback($fallback);

    expect(Lang::choice('fruit.apples', 5, locale: 'ru'))->toBe('5 яблок');
})->with(['with fallback' => ['de'], 'without fallback' => [null]]);

test('detects untranslated keys in fallback JSON only when fallback is enabled', function (): void {
    file_put_contents(lang_path('de.json'), json_encode(['Save' => 'Save', 'Discard' => null], JSON_THROW_ON_ERROR));

    expect(Lang::has('Save'))->toBeTrue()
        ->and(Lang::has('Save', fallback: false))->toBeFalse()
        ->and(Lang::hasForLocale('Save'))->toBeFalse()
        ->and(Lang::hasForLocale('Save', 'de'))->toBeTrue()
        ->and(Lang::has('Discard'))->toBeFalse()
        ->and(Lang::has('Missing'))->toBeFalse();
});

test('fallback JSON preserves scalar replacement and array behavior', function (): void {
    file_put_contents(lang_path('de.json'), json_encode([
        'json.numeric' => 42,
        'json.array'   => ['nested' => 'Value'],
        'json.falsy'   => '0',
    ], JSON_THROW_ON_ERROR));

    expect(Lang::get('json.numeric', ['name' => 'Mona']))->toBe('42')
        ->and(Lang::get('json.array'))->toBe(['nested' => 'Value'])
        ->and(Lang::get('json.falsy'))->toBe('json.falsy');

    expect(fn () => Lang::get('json.numeric'))
        ->toThrow(InvalidTranslationValueException::class, 'A translation must be a string or an array.');
    expect(fn () => Lang::get('json.array', ['name' => 'Mona']))->toThrow(TypeError::class);
});
