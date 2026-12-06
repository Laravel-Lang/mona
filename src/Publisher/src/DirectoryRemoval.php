<?php

declare(strict_types=1);

namespace LaravelLang\Publisher;

use FilesystemIterator;
use Illuminate\Filesystem\Filesystem;
use UnexpectedValueException;

use function clearstatcache;
use function lstat;
use function rmdir;

/** @internal */
readonly class DirectoryRemoval
{
    public function __construct(protected Filesystem $filesystem) {}

    /** @phpstan-impure */
    public static function exists(string $path): bool
    {
        clearstatcache(true, $path);

        return @lstat($path) !== false;
    }

    public function remove(string $path, bool $removeFile): void
    {
        if (TranslationPath::isLink($path)) {
            $this->removeLink($path);

            return;
        }

        if (! $this->filesystem->isDirectory($path)) {
            if ($removeFile) {
                $this->filesystem->delete($path);
            }

            return;
        }

        try {
            $entries = new FilesystemIterator($path);
        } catch (UnexpectedValueException) {
            return;
        }

        foreach ($entries as $entryPath => $_entry) {
            $this->remove($entryPath, removeFile: true);
        }

        unset($entries);
        @rmdir($path);
    }

    public function removeLink(string $path): void
    {
        if (! $this->filesystem->delete($path) && TranslationPath::isLink($path)) {
            // Windows removes directory symlinks and junctions with rmdir().
            @rmdir($path);
        }
    }
}
