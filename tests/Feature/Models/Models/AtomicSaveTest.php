<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LaravelLang\Exceptions\InvalidModelAttributeResultException;
use LaravelLang\Exceptions\InvalidTranslationsRelationException;
use LaravelLang\Models\HasTranslations;
use Workbench\App\Models\TestModel;
use Workbench\App\Models\TestModelTranslation;

class ModelReturningNoAttributeResult extends Model
{
    public function setAttribute($key, $value)
    {
        parent::setAttribute($key, $value);

        return null;
    }
}

class TranslatableModelWithCustomAttributeSetter extends ModelReturningNoAttributeResult
{
    use HasTranslations;

    public function translationModel(): string
    {
        return TestModelTranslation::class;
    }
}

class ModelSaveCancellation
{
    public bool $enabled = true;
}

test('a custom parent attribute setter must return an Eloquent model', function (): void {
    $model = new TranslatableModelWithCustomAttributeSetter;

    expect(fn (): Model => $model->setAttribute('key', 'custom setter'))
        ->toThrow(InvalidModelAttributeResultException::class, 'Setting an attribute must return an Eloquent model.');
});

test('saving without model events only persists the main row', function (bool $quietly): void {
    $model      = new TestModel(['key' => 'without-events', 'title' => 'Pending translation']);
    $dispatcher = TestModel::getEventDispatcher();

    try {
        if (! $quietly) {
            TestModel::unsetEventDispatcher();
        }

        expect($quietly ? $model->saveQuietly() : $model->save())->toBeTrue()
            ->and(TestModel::where('key', 'without-events')->exists())->toBeTrue()
            ->and($model->translationsRaw()->exists())->toBeFalse();
    } finally {
        TestModel::setEventDispatcher($dispatcher);
    }

    expect($model->save())->toBeTrue()
        ->and($model->translationsRaw()->where('locale', 'fr')->value('title'))->toBe('Pending translation');
})->with([
    'quiet save'                   => [true],
    'no Eloquent event dispatcher' => [false],
]);

test('a veto of the parent model can be retried through saveOrFail', function (): void {
    $cancellation = new ModelSaveCancellation;
    TestModel::saving(static fn (): ?bool => $cancellation->enabled ? false : null);
    $model = new TestModel(['key' => 'parent-veto', 'title' => 'Still pending']);
    $level = DB::transactionLevel();

    expect($model->saveOrFail())->toBeFalse()
        ->and(DB::transactionLevel())->toBe($level)
        ->and($model->getKey())->toBeNull()
        ->and($model->getTranslation('title'))->toBe('Still pending')
        ->and(TestModel::where('key', 'parent-veto')->exists())->toBeFalse();

    $cancellation->enabled = false;

    expect($model->saveOrFail())->toBeTrue()
        ->and($model->translationsRaw()->where('locale', 'fr')->value('title'))->toBe('Still pending');
});

test('saving rejects translations on a different connection and lets callers correct the connection', function (): void {
    config(['database.connections.separate_translation' => ['driver' => 'sqlite', 'database' => ':memory:']]);
    $separate = DB::connection('separate_translation');
    $separate->statement('CREATE TABLE test_model_translations (id INTEGER PRIMARY KEY, item_id INTEGER, title TEXT, locale TEXT)');

    $model       = new TestModel(['key' => 'split-connection', 'title' => ['fr' => 'Français', 'de' => 'Deutsch']]);
    $translation = $model->translation('de')->setConnection('separate_translation');

    expect(fn () => $model->save())->toThrow(
        InvalidTranslationsRelationException::class,
        'The model and its translations must use the same database connection.',
    )->and($model->exists)->toBeFalse()
        ->and(TestModel::where('key', 'split-connection')->exists())->toBeFalse()
        ->and($separate->table('test_model_translations')->count())->toBe(0)
        ->and(TestModelTranslation::whereIn('title', ['Français', 'Deutsch'])->exists())->toBeFalse();

    $translation->setConnection($model->getConnectionName());

    expect($model->save())->toBeTrue()
        ->and($model->translationsRaw()->pluck('title', 'locale')->all())->toEqual(['fr' => 'Français', 'de' => 'Deutsch']);
});

test('a failed creation rolls back both rows and can be retried on the same model', function (): void {
    $failure      = new RuntimeException('Unable to save the German translation.');
    $cancellation = new ModelSaveCancellation;

    TestModelTranslation::saving(static function (TestModelTranslation $translation) use ($cancellation, $failure): void {
        if ($cancellation->enabled && $translation->locale === 'de') {
            throw $failure;
        }
    });

    $attributes = ['key' => 'retry-creation', 'title' => ['fr' => 'Français', 'de' => 'Deutsch']];

    expect(fn () => TestModel::create($attributes))->toThrow($failure)
        ->and(TestModel::where('key', 'retry-creation')->exists())->toBeFalse()
        ->and(TestModelTranslation::where('title', 'Français')->exists())->toBeFalse();

    $model = new TestModel($attributes);
    expect(fn () => $model->save())->toThrow($failure)
        ->and($model->exists)->toBeFalse()
        ->and($model->wasRecentlyCreated)->toBeFalse()
        ->and($model->getKey())->toBeNull()
        ->and($model->translation('fr')->exists)->toBeFalse()
        ->and($model->getTranslation('title', 'fr'))->toBe('Français');

    $cancellation->enabled = false;

    expect($model->save())->toBeTrue()
        ->and($model->fresh()->translationsRaw()->pluck('title', 'locale')->all())
        ->toEqual(['fr' => 'Français', 'de' => 'Deutsch']);
});

test('a vetoed translation update returns false and keeps the surrounding transaction and pending values', function (): void {
    $model  = TestModel::create(['key' => 'before', 'title' => ['fr' => 'Avant', 'de' => 'Vorher']]);
    $reject = true;

    TestModelTranslation::saving(static function (TestModelTranslation $translation) use (&$reject): ?bool {
        return $reject && $translation->locale === 'de' ? false : null;
    });

    DB::transaction(function () use ($model): void {
        TestModel::create(['key' => 'survives-savepoint']);
        $level = DB::transactionLevel();

        expect($model->update(['key' => 'after', 'title' => ['fr' => 'Après', 'de' => 'Nachher']]))->toBeFalse()
            ->and(DB::transactionLevel())->toBe($level)
            ->and(TestModel::where('key', 'survives-savepoint')->exists())->toBeTrue()
            ->and($model->fresh()->key)->toBe('before')
            ->and($model->fresh()->getTranslation('title', 'fr'))->toBe('Avant')
            ->and($model->getTranslation('title', 'fr'))->toBe('Après')
            ->and($model->getTranslation('title', 'de'))->toBe('Nachher');
    });

    $reject = false;

    expect($model->save())->toBeTrue()
        ->and($model->fresh()->key)->toBe('after')
        ->and($model->fresh()->translationsRaw()->pluck('title', 'locale')->all())
        ->toEqual(['fr' => 'Après', 'de' => 'Nachher']);
});

test('create returns an unsaved model when a translation vetoes persistence', function (): void {
    TestModelTranslation::saving(static fn (): bool => false);

    $model = TestModel::create(['key' => 'vetoed-creation', 'title' => 'Pending translation']);

    expect($model->exists)->toBeFalse()
        ->and($model->getKey())->toBeNull()
        ->and(TestModel::where('key', 'vetoed-creation')->exists())->toBeFalse();
});

test('translation saves use the model connection and preserve state at the actual commit boundary', function (bool $deferredConstraint): void {
    config(['database.connections.atomic_save' => [
        'driver'                  => 'sqlite',
        'database'                => ':memory:',
        'foreign_key_constraints' => true,
    ]]);

    $connection = DB::connection('atomic_save');
    $connection->statement('CREATE TABLE test_models (id INTEGER PRIMARY KEY, "key" TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)');
    $connection->statement('CREATE TABLE supported_locales (code TEXT PRIMARY KEY)');
    $connection->statement('CREATE TABLE test_model_translations (id INTEGER PRIMARY KEY, item_id INTEGER, title TEXT, locale TEXT REFERENCES supported_locales(code) DEFERRABLE INITIALLY DEFERRED)');

    $model = (new TestModel(['key' => 'commit-boundary']))->setConnection('atomic_save');
    $model->setTranslation('title', 'Deutsch', 'de');

    if ($deferredConstraint) {
        expect(fn () => $model->save())->toThrow(PDOException::class, 'FOREIGN KEY constraint failed')
            ->and($connection->transactionLevel())->toBe(0)
            ->and($connection->table('test_models')->count())->toBe(0)
            ->and($connection->table('test_model_translations')->count())->toBe(0)
            ->and($model->exists)->toBeFalse()
            ->and($model->translation('de')->exists)->toBeFalse();
    }

    $connection->table('supported_locales')->insert(['code' => 'de']);

    if ($deferredConstraint) {
        expect($model->save())->toBeTrue();
    } else {
        $failure = new RuntimeException('An after-commit callback failed.');
        TestModelTranslation::saved(static function () use ($connection, $failure): void {
            $connection->afterCommit(static fn (): never => throw $failure);
        });

        expect(fn () => $model->save())->toThrow($failure);
    }

    expect($model->exists)->toBeTrue()
        ->and($model->translation('de')->exists)->toBeTrue()
        ->and($connection->table('test_models')->count())->toBe(1)
        ->and($connection->table('test_model_translations')->value('title'))->toBe('Deutsch');
})->with([
    'deferred constraint rejects the commit' => [true],
    'callback throws after the commit'       => [false],
]);
