<?php

declare(strict_types=1);

use Laravel\Ai\Prompts\AgentPrompt;
use LaravelLang\Translator\TranslationAgent;
use Workbench\App\Models\TestModel;

test('automatically translates changed text on create and update', function (): void {
    config(['localization_models.auto_translate' => true]);
    TranslationAgent::fake([
        ['translation' => 'en: Bonjour'],
        ['translation' => 'de: Salut'],
        ['translation' => 'en: Salut'],
    ]);

    $model = TestModel::create([
        'key'   => 'automatic',
        'title' => ['fr' => 'Bonjour', 'de' => 'Hallo'],
    ])->fresh();

    expect($model->getTranslation('title', 'en'))->toBe('en: Bonjour')
        ->and($model->getTranslation('title', 'de'))->toBe('Hallo')
        ->and($model->getTranslation('title', 'fr'))->toBe('Bonjour');

    TranslationAgent::assertPromptedTimes(1);
    TranslationAgent::assertPrompted(static fn (AgentPrompt $prompt): bool => json_decode($prompt->prompt, true, flags: JSON_THROW_ON_ERROR) === [
        'language' => 'en',
        'text'     => 'Bonjour',
    ]);

    $model->update(['title' => 'Salut']);
    $model->refresh();

    expect($model->getTranslation('title', 'en'))->toBe('en: Salut')
        ->and($model->getTranslation('title', 'de'))->toBe('de: Salut');

    $model->update(['key' => 'untouched']);
    $model->update(['title' => 'Salut']);
    $model->update(['description' => 42]);
    TranslationAgent::assertPromptedTimes(3);
});

test('automatic translation is off by default and can be skipped for one save', function (): void {
    TranslationAgent::fake([['translation' => 'Hello'], ['translation' => 'Hallo']]);

    $model = TestModel::create(['key' => 'manual', 'title' => 'Bonjour']);

    config(['localization_models.auto_translate' => true]);

    $model->title = 'Salut';

    expect($model->saveWithoutTranslate())->toBeTrue();
    $model->refresh();

    expect($model->title)->toBe('Salut')
        ->and($model->getTranslation('title', 'en'))->toBeNull();
    TranslationAgent::assertNeverPrompted();

    $model->update(['title' => 'Bonjour encore']);

    TranslationAgent::assertPromptedTimes(2);
});

test('a new model can be saved without automatic translation', function (): void {
    config(['localization_models.auto_translate' => true]);
    TranslationAgent::fake();

    $model = new TestModel(['key' => 'manual-create', 'title' => 'Bonjour']);

    expect($model->saveWithoutTranslate())->toBeTrue()
        ->and($model->fresh()->title)->toBe('Bonjour')
        ->and($model->fresh()->getTranslation('title', 'en'))->toBeNull();
    TranslationAgent::assertNeverPrompted();
});

test('a provider failure rolls back the model save and generated translations', function (): void {
    config(['localization_models.auto_translate' => true]);
    TranslationAgent::fake([
        ['translation' => 'Hallo'],
        static fn (): never => throw new RuntimeException('Provider unavailable'),
    ]);

    $model = new TestModel(['key' => 'retry', 'title' => 'Bonjour']);

    expect(fn () => $model->save())->toThrow(RuntimeException::class, 'Provider unavailable')
        ->and($model->exists)->toBeFalse()
        ->and($model->title)->toBe('Bonjour')
        ->and(TestModel::where('key', 'retry')->exists())->toBeFalse();

    TranslationAgent::fake([['translation' => 'Guten Tag'], ['translation' => 'Hello']]);

    expect($model->save())->toBeTrue()
        ->and($model->fresh()->getTranslation('title', 'de'))->toBe('Guten Tag')
        ->and($model->fresh()->getTranslation('title', 'en'))->toBe('Hello');
});
