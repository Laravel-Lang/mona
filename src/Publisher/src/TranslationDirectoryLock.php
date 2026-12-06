<?php

declare(strict_types=1);

namespace LaravelLang\Publisher;

use Closure;
use LaravelLang\Exceptions\FileWriteException;
use Throwable;

use function dirname;
use function fclose;
use function flock;
use function fopen;
use function fstat;
use function is_dir;
use function is_file;
use function lang_path;
use function lstat;
use function mkdir;
use function storage_path;

/** @internal */
class TranslationDirectoryLock
{
    protected const string CLEANUP_LOCK = '.mona-publisher-cleanup.lock';

    protected bool $held = false;

    protected bool $clearAfterPublication = false;

    public function __construct(protected DirectoryRemoval $removal) {}

    /** @param Closure(): int $command */
    public function run(Closure $command): int
    {
        if ($this->held) {
            return $command();
        }

        $this->ensureDirectory(lang_path());
        $directory = $this->directory();

        // Keep the cleanup lock outside the directory it protects so all open handles can drain before deletion.
        $cleanup = $this->acquire(dirname($directory), self::CLEANUP_LOCK, LOCK_SH);

        try {
            $file       = $this->acquire($directory, '.mona-publisher.lock', LOCK_EX);
            $this->held = true;

            try {
                return $command();
            } finally {
                $this->held = false;
                fclose($file);
            }
        } finally {
            fclose($cleanup);

            if ($this->clearAfterPublication) {
                $this->clearAfterPublication = false;
                $this->clear();
            }
        }
    }

    public function clear(): void
    {
        if ($this->held) {
            $this->clearAfterPublication = true;

            return;
        }

        $directory = $this->directory();

        if (! DirectoryRemoval::exists($directory)) {
            return;
        }

        $cleanup = $this->acquire(dirname($directory), self::CLEANUP_LOCK, LOCK_EX);

        try {
            $this->removal->remove($directory, removeFile: false);

            if (DirectoryRemoval::exists($directory)) {
                throw FileWriteException::forDirectoryRemoval($directory);
            }
        } finally {
            fclose($cleanup);
        }
    }

    protected function directory(): string
    {
        return storage_path('app/framework/laravel-lang');
    }

    protected function ensureDirectory(string $root): void
    {
        TranslationPath::validateRoot($root);

        if (! is_dir($root) && ! @mkdir($root, 0o755, true) && ! is_dir($root)) {
            throw FileWriteException::forDirectory($root);
        }
    }

    /**
     * @param  LOCK_EX|LOCK_SH  $operation
     * @return resource
     */
    protected function acquire(string $root, string $filename, int $operation)
    {
        $this->ensureDirectory($root);

        $path = TranslationPath::within($root, $filename);
        $file = @lstat($path) === false || is_file($path) ? @fopen($path, 'c+b') : false;

        if ($file === false) {
            throw FileWriteException::forLock($path);
        }

        try {
            if (! @flock($file, $operation)) {
                throw FileWriteException::forLock($path);
            }

            TranslationPath::within($root, $filename);
            $opened  = fstat($file);
            $current = @lstat($path);

            if ($opened === false || $current === false || $opened['dev'] !== $current['dev'] || $opened['ino'] !== $current['ino']) {
                throw FileWriteException::forLock($path);
            }

            return $file;
        } catch (Throwable $exception) {
            fclose($file);

            throw $exception;
        }
    }
}
