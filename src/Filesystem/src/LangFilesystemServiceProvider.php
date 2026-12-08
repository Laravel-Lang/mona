<?php

declare(strict_types=1);

namespace LaravelLang\Filesystem;

use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use InvalidArgumentException;

class LangFilesystemServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend('translation.loader', function (mixed $loader): mixed {
            if (! $loader instanceof FileLoader || $loader::class !== FileLoader::class) {
                return $loader;
            }

            $guarded = new FileLoader(new TranslationFilesystem(new ProjectPath), $loader->paths());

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
        });
    }
}
