<?php

declare(strict_types=1);

use Workbench\App\Models\TestModel;

test('replicating a model leaves its translations with the original', function (bool $quietly): void {
    $titles   = ['fr' => 'Bonjour', 'de' => 'Hallo'];
    $original = TestModel::create(['key' => 'original', 'title' => $titles])->fresh(['translationsRaw']);
    $copy     = $quietly ? $original->replicateQuietly() : $original->replicate();

    expect($copy->save())->toBeTrue()
        ->and($original->translationsRaw()->pluck('title', 'locale')->all())->toEqual($titles)
        ->and($copy->translationsRaw)->toBeEmpty()
        ->and($original->translation('fr')->item_id)->toBe($original->getKey());

    $copy->setTranslation('title', 'Salut', 'fr');

    expect($copy->save())->toBeTrue()
        ->and($copy->translationsRaw()->pluck('title', 'locale')->all())->toBe(['fr' => 'Salut'])
        ->and($original->translationsRaw()->pluck('title', 'locale')->all())->toEqual($titles);
})->with([
    'replicate'         => [false],
    'replicate quietly' => [true],
]);

test('a replicating listener can set translations on the copy', function (): void {
    $original = TestModel::create(['key' => 'original', 'title' => 'Bonjour']);

    TestModel::replicating(static function (TestModel $copy): void {
        $copy->setTranslation('title', 'Salut', 'fr');
    });

    $copy = $original->replicate();

    expect($original->getTranslation('title', 'fr'))->toBe('Bonjour')
        ->and($copy->save())->toBeTrue()
        ->and($copy->translationsRaw()->pluck('title', 'locale')->all())->toBe(['fr' => 'Salut'])
        ->and($original->translationsRaw()->where('locale', 'fr')->value('title'))->toBe('Bonjour');
});
