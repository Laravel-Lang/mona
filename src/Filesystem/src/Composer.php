<?php

declare(strict_types=1);

namespace LaravelLang\Filesystem;

use Composer\InstalledVersions;
use Composer\Semver\Semver;
use Composer\Semver\VersionParser;
use Illuminate\Container\Attributes\Config;
use OutOfBoundsException;

use function basename;
use function dirname;
use function in_array;
use function realpath;
use function sort;

readonly class Composer
{
    /** @param array<string> $force */
    public function __construct(
        #[Config('localization_main.force')]
        protected array $force,
    ) {}

    public function hasProject(?string $vendor): bool
    {
        if (! $vendor) {
            return true;
        }

        if ($this->isForced($vendor)) {
            return true;
        }

        return $vendor === $this->projectName();
    }

    public function hasPackage(?string $vendor): bool
    {
        if (! $vendor) {
            return true;
        }

        if ($this->isForced($vendor)) {
            return true;
        }

        return InstalledVersions::isInstalled($vendor);
    }

    public function hasVersion(?string $vendor, ?string $version): bool
    {
        if (! $vendor || ! $version) {
            return true;
        }

        if ($this->isForced($vendor)) {
            return true;
        }

        $installed = InstalledVersions::getVersion($vendor);

        if ($installed === null) {
            return InstalledVersions::satisfies(new VersionParser, $vendor, $version);
        }

        return Semver::satisfies($installed, $version);
    }

    /** @return list<string> */
    public function installedPaths(): array
    {
        $packages = InstalledVersions::getInstalledPackages();
        $project  = $this->projectName();
        $paths    = [];

        sort($packages, SORT_STRING);

        foreach ($packages as $package) {
            if ($package !== $project && ($path = self::installPath($package)) !== null) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    public static function installPath(string $package): ?string
    {
        try {
            $path = InstalledVersions::getInstallPath($package);
        } catch (OutOfBoundsException) {
            return null;
        }

        if ($path === null) {
            return null;
        }

        // Resolve Composer's relative segments while keeping the package link in skip paths.
        $parent = realpath(dirname($path));

        return $parent === false ? $path : $parent . '/' . basename($path);
    }

    protected function projectName(): ?string
    {
        return $this->root()['name'] ?? null;
    }

    /** @return array{name?: string|null, ...<string, mixed>} */
    protected function root(): array
    {
        return InstalledVersions::getRootPackage();
    }

    protected function isForced(string $name): bool
    {
        return in_array($name, $this->force, true);
    }
}
