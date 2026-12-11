<?php

declare(strict_types=1);

use Laravel\Ai\Prompts\AgentPrompt;
use LaravelLang\Exceptions\EmptyTranslationResponseException;
use LaravelLang\Exceptions\MissingTargetLanguageException;
use LaravelLang\LocaleList\Locale;
use LaravelLang\LocaleNames\LocaleData;
use LaravelLang\Translator\TranslationAgent;
use LaravelLang\Translator\Translator;

test('translates text into the requested language with the configured provider', function (Locale|LocaleData|string $language, string $code): void {
    $translation = "  Bonjour, :name!\n";
    TranslationAgent::fake([['translation' => $translation]]);

    $text = "  Hello, :name!\n";
    expect(app(Translator::class)->translate($text, $language))->toBe($translation);

    TranslationAgent::assertPrompted(static fn (AgentPrompt $prompt): bool => json_decode($prompt->prompt, true, flags: JSON_THROW_ON_ERROR) === [
        'language' => $code,
        'text'     => $text,
    ]);
})->with([
    'arbitrary language name' => ['Klingon', 'Klingon'],
    'locale enum'             => [Locale::French, 'fr'],
    'locale data'             => [new LocaleData('fr', 'fr_alias', 'Français', 'French'), 'fr'],
]);

test('returns blank text unchanged and requires a target language', function (): void {
    TranslationAgent::fake();

    $translator = app(Translator::class);

    expect($translator->translate(" \n", 'fr'))->toBe(" \n")
        ->and(fn () => $translator->translate('Hello', ' '))->toThrow(MissingTargetLanguageException::class);

    TranslationAgent::assertNeverPrompted();
});

test('rejects a provider response with an empty translation', function (): void {
    TranslationAgent::fake([['translation' => '']]);

    expect(fn () => app(Translator::class)->translate('Hello', 'fr'))->toThrow(EmptyTranslationResponseException::class);
});
