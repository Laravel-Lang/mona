<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use LaravelLang\Models\Events\TranslationHasBeenForgetEvent;
use Workbench\App\Constants\FakeLocale;
use Workbench\App\Constants\FakeValue;
use Workbench\App\Models\TestModel;
use Workbench\App\Models\TestModelTranslation;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(fn () => TestModel::create([
    'key' => fake()->word(),

    FakeValue::Title => [
        FakeLocale::Default  => 'qwerty 10',
        FakeLocale::Fallback => 'qwerty 11',
    ],

    FakeValue::Description => [
        FakeLocale::Default  => 'qwerty 20',
        FakeLocale::Fallback => 'qwerty 21',
    ],
]));

test('forget locale', function (): void {
    Event::fake(TranslationHasBeenForgetEvent::class);

    $model = findFakeTestModel();

    $model->forgetTranslation(FakeLocale::Default);

    Event::assertDispatched(
        fn (TranslationHasBeenForgetEvent $event): bool => $event->model->getKey() === $model->getKey()
            && $event->locale                                                      === FakeLocale::DefaultAlias
    );
});

test('does not dispatch the forget event when deletion is cancelled', function (): void {
    Event::fake(TranslationHasBeenForgetEvent::class);
    TestModelTranslation::deleting(static fn (): bool => false);

    $model = findFakeTestModel();
    $model->setTranslation(FakeValue::Title, 'pending title', FakeLocale::Default);

    $model->forgetTranslation(FakeLocale::Default);

    assertDatabaseHas(TestModelTranslation::class, [
        'item_id' => $model->id,
        'locale'  => FakeLocale::Default,
        'title'   => 'qwerty 10',
    ]);
    Event::assertNotDispatched(TranslationHasBeenForgetEvent::class);
    expect($model->getTranslation(FakeValue::Title, FakeLocale::Default))->toBe('pending title');
});

test('discards an unsaved translation without dispatching the forget event', function (): void {
    Event::fake(TranslationHasBeenForgetEvent::class);

    $model = findFakeTestModel();
    $model->setTranslation(FakeValue::Title, 'pending title', FakeLocale::Custom);

    $model->forgetTranslation(FakeLocale::Custom);

    expect($model->getTranslation(FakeValue::Title, FakeLocale::Custom))->toBeNull();
    Event::assertNotDispatched(TranslationHasBeenForgetEvent::class);
});
