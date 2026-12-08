<?php

declare(strict_types=1);

namespace LaravelLang\Filesystem;

use Illuminate\Filesystem\Filesystem as BaseFilesystem;
use LaravelLang\Exceptions\SourcePathException;

/** @internal Filesystem used by Laravel's translation file loader. */
class TranslationFilesystem extends BaseFilesystem
{
    public function __construct(protected readonly ProjectPath $project) {}

    public function exists($path): bool
    {
        try {
            return parent::exists($this->project->resolve($path));
        } catch (SourcePathException $exception) {
            // Laravel also probes for a PHP file when a literal JSON key is missing.
            if ($exception->isUnsafeRelativePath()) {
                return false;
            }

            throw $exception;
        }
    }

    public function get($path, $lock = false): string
    {
        return parent::get($this->project->resolve($path), $lock);
    }

    /** @param array<array-key, mixed> $data */
    public function getRequire($path, array $data = []): mixed
    {
        return parent::getRequire($this->project->resolve($path), $data);
    }
}
