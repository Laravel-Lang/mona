<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use LaravelLang\Models\Events\TranslationHasBeenSetEvent;
use Workbench\App\Constants\FakeLocale;
use Workbench\App\Constants\FakeValue;

beforeEach(
    fn () => Event::fake(TranslationHasBeenSetEvent::class)
);

test('default locale', function (): void {
    $oldText = fake()->paragraph();
    $newText = fake()->paragraph();

    $model = fakeTestModel(main: $oldText);

    $model->setTranslation(FakeValue::Title, $newText);

    Event::assertDispatched(
        fn (TranslationHasBeenSetEvent $event): bool => $event->model->getKey() === $model->getKey()
            && $event->column                                                   === FakeValue::Title
            && $event->locale                                                   === null
            && $event->oldValue                                                 === $oldText
            && $event->newValue                                                 === $newText
    );
});

test('main locale', function (): void {
    $oldText = fake()->paragraph();
    $newText = fake()->paragraph();

    $model = fakeTestModel(main: $oldText);

    $model->setTranslation(FakeValue::Title, $newText, FakeLocale::Default);

    Event::assertDispatched(
        fn (TranslationHasBeenSetEvent $event): bool => $event->model->getKey() === $model->getKey()
            && $event->column                                                   === FakeValue::Title
            && $event->locale                                                   === FakeLocale::DefaultAlias
            && $event->oldValue                                                 === $oldText
            && $event->newValue                                                 === $newText
    );
});

test('fallback locale', function (): void {
    $oldText = fake()->paragraph();
    $newText = fake()->paragraph();

    $model = fakeTestModel(fallback: $oldText);

    $model->setTranslation(FakeValue::Title, $newText, FakeLocale::Fallback);

    Event::assertDispatched(
        fn (TranslationHasBeenSetEvent $event): bool => $event->model->getKey() === $model->getKey()
            && $event->column                                                   === FakeValue::Title
            && $event->locale                                                   === FakeLocale::Fallback
            && $event->oldValue                                                 === $oldText
            && $event->newValue                                                 === $newText
    );
});

test('custom locale', function (): void {
    $oldText = fake()->paragraph();
    $newText = fake()->paragraph();

    $model = fakeTestModel(custom: $oldText);

    $model->setTranslation(FakeValue::Title, $newText, FakeLocale::Custom);

    Event::assertDispatched(
        fn (TranslationHasBeenSetEvent $event): bool => $event->model->getKey() === $model->getKey()
            && $event->column                                                   === FakeValue::Title
            && $event->locale                                                   === FakeLocale::English
            && $event->oldValue                                                 === $oldText
            && $event->newValue                                                 === $newText
    );
});

test('setting a translation reports the value added after an earlier lookup missed', function (): void {
    config()->set('localization_models.filter', true);

    $writer = fakeTestModel();
    $writer->setTranslation(FakeValue::Title, 'Hallo', FakeLocale::Fallback)->save();
    $reader = $writer->fresh();

    expect($reader->getTranslation(FakeValue::Title, FakeLocale::Custom))->toBeNull();

    $writer->setTranslation(FakeValue::Title, 'Hello', FakeLocale::Custom)->save();
    expect($reader->setTranslation(FakeValue::Title, 'Hi', FakeLocale::Custom)->save())->toBeTrue();

    Event::assertDispatched(
        fn (TranslationHasBeenSetEvent $event): bool => $event->model === $reader
            && $event->oldValue                                       === 'Hello'
            && $event->newValue                                       === 'Hi'
    );

    expect($reader->translationsRaw()->where('locale', FakeLocale::Custom)->sole()->title)->toBe('Hi');
});
