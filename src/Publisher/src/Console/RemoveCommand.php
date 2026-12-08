<?php

declare(strict_types=1);

namespace LaravelLang\Publisher\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Laravel\Prompts\Concerns\Colors;
use LaravelLang\Exceptions\DirectoryOperationException;
use LaravelLang\Exceptions\InvalidLocalesArgumentException;
use LaravelLang\Exceptions\InvalidTranslationPathException;
use LaravelLang\Exceptions\PathSearchException;
use LaravelLang\Exceptions\SourcePathException;
use LaravelLang\Filesystem\DirectoryRemoval;
use LaravelLang\Filesystem\Filesystem as ProjectFilesystem;
use LaravelLang\LocaleList\Locale;
use LaravelLang\Locales\Facades\Locales;
use LaravelLang\Publisher\PublicationLock;
use LaravelLang\Publisher\TranslationPath;

use function app;
use function is_array;
use function is_dir;
use function is_string;
use function lang_path;
use function Laravel\Prompts\confirm;

final class RemoveCommand extends Command
{
    use Colors;

    protected $signature = 'lang:rm {locales?* : Space-separated list of, eg: de tk it}';

    protected $description = 'Deleting localizations';

    public function __invoke(
        Filesystem $filesystem,
        ProjectFilesystem $projectFilesystem,
        PublicationLock $lock,
        DirectoryRemoval $removal,
    ): int {
        if (! $locales = $this->locales()) {
            return self::SUCCESS;
        }

        try {
            TranslationPath::validateRoot(lang_path());

            return is_dir(lang_path())
                ? $lock->run(fn (): int => $this->perform($filesystem, $projectFilesystem, $removal, $locales))
                : $this->perform($filesystem, $projectFilesystem, $removal, $locales, hasRoot: false);
        } catch (DirectoryOperationException|InvalidTranslationPathException|SourcePathException $exception) {
            $this->components->twoColumnDetail(lang_path(), $this->red('FAILED'));
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /** @param array<array-key, mixed> $locales */
    protected function perform(
        Filesystem $filesystem,
        ProjectFilesystem $projectFilesystem,
        DirectoryRemoval $removal,
        array $locales,
        bool $hasRoot = true,
    ): int {
        $protected = Locales::protects(false)->merge([
            app()->getLocale(),
            app()->getFallbackLocale(),
        ]);
        $pending = [];

        foreach ($locales as $locale) {
            if (! is_string($locale)) {
                throw InvalidLocalesArgumentException::expectedStrings();
            }

            $code = Locales::fromAlias($locale);

            if ($code === null || Locale::tryFrom($code) === null) {
                $this->components->twoColumnDetail($locale, $this->red('INVALID'));

                continue;
            }

            if ($protected->containsStrict($code)) {
                $this->components->twoColumnDetail($locale, $this->yellow('PROTECTED'));

                continue;
            }

            $pending[] = [$locale, $code];
        }

        $roots = $hasRoot && $pending !== [] ? $this->roots($projectFilesystem) : [];

        foreach ($pending as [, $code]) {
            foreach ($roots as $root) {
                $removal->validate("$root/$code", $root);
                $removal->validate("$root/$code.json", $root);
            }
        }

        $result = self::SUCCESS;
        foreach ($pending as [$locale, $code]) {
            $remaining = $this->remove($filesystem, $removal, $roots, $code);

            if ($remaining === null) {
                $this->components->twoColumnDetail($locale, $this->gray('SKIP'));

                continue;
            }

            if ($remaining !== []) {
                $this->components->twoColumnDetail($locale, $this->red('FAILED'));

                foreach ($remaining as $path) {
                    $this->components->error("Unable to remove translation path [$path].");
                }

                $result = self::FAILURE;

                continue;
            }

            $this->components->twoColumnDetail($locale, $this->green('DONE'));
        }

        return $result;
    }

    /** @return list<string> */
    protected function roots(ProjectFilesystem $filesystem): array
    {
        $application = lang_path();
        $vendor      = lang_path('vendor');

        try {
            TranslationPath::validateRoot($application);
        } catch (InvalidTranslationPathException) {
            throw DirectoryOperationException::forRemoval($application);
        }

        TranslationPath::validateRoot($vendor);

        try {
            $namespaces = $filesystem->globIn($vendor, '*');
        } catch (PathSearchException) {
            throw PathSearchException::forVendorTranslations();
        }

        $roots = [$application];

        foreach ($namespaces as $root) {
            TranslationPath::validateProject($root, $vendor);

            if (is_dir($root)) {
                TranslationPath::validateRoot($root);
                $roots[] = $root;
            }
        }

        return $roots;
    }

    /**
     * @param  list<string>  $roots
     * @return list<string>|null
     */
    protected function remove(Filesystem $filesystem, DirectoryRemoval $removal, array $roots, string $code): ?array
    {
        $application = lang_path();
        $vendor      = lang_path('vendor');
        $remaining   = [];
        $found       = false;

        foreach ($roots as $root) {
            try {
                TranslationPath::validateRoot($application);

                if ($root !== $application) {
                    TranslationPath::validateRoot($vendor);
                    TranslationPath::validateRoot($root);
                }
            } catch (InvalidTranslationPathException) {
                $remaining[] = $root;

                continue;
            }

            foreach (["$root/$code", "$root/$code.json"] as $path) {
                if (! DirectoryRemoval::exists($path)) {
                    continue;
                }

                $found = true;

                if ($path === "$root/$code") {
                    $removal->remove($path, removeFile: false, within: $root);
                } elseif (TranslationPath::isLink($path)) {
                    $removal->removeLink($path, $root);
                } else {
                    TranslationPath::validateProject($path, $root);
                    $filesystem->delete($path);
                }

                if (DirectoryRemoval::exists($path)) {
                    $remaining[] = $path;
                }
            }
        }

        return $found || $remaining !== [] ? $remaining : null;
    }

    /** @return array<array-key, mixed> */
    protected function locales(): array
    {
        if ($locales = $this->argument('locales')) {
            if (! is_array($locales)) {
                throw InvalidLocalesArgumentException::expectedArray();
            }

            return $locales;
        }

        if (confirm('Do you want to remove all localizations?', default: false)) {
            return Locale::values();
        }

        return [];
    }
}
