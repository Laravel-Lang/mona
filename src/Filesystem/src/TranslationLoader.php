<?php

declare(strict_types=1);

namespace LaravelLang\Filesystem;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Translation\FileLoader;
use InvalidArgumentException;

class TranslationLoader extends FileLoader
{
    public static function protect(Container $app): void
    {
        $app->extend('translation.loader', static fn (mixed $loader): mixed => $loader instanceof Loader
            ? static::guard($loader)
            : $loader);
    }

    protected static function guard(Loader $loader): Loader
    {
        if (! $loader instanceof FileLoader || $loader::class !== FileLoader::class) {
            return $loader;
        }

        $guarded = new self(new TranslationFilesystem(new ProjectPath), $loader->paths());

        foreach ($loader->namespaces() as $namespace => $path) {
            $guarded->addNamespace($namespace, $path);
        }

        foreach ($loader->jsonPaths() as $path) {
            if (! is_string($path)) {
                throw new InvalidArgumentException('Translation JSON paths must be strings.');
            }

            $guarded->addJsonPath($path);
        }

        return $guarded;
    }
}
