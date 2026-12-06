<?php

declare(strict_types=1);

namespace LaravelLang\Publisher\Listeners;

use LaravelLang\Publisher\TranslationDirectoryLock;

/** @internal */
readonly class ClearPublisherStorage
{
    public function __construct(protected TranslationDirectoryLock $lock) {}

    public function handle(): void
    {
        $this->lock->clear();
    }
}
