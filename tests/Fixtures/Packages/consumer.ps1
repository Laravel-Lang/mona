$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true

$project = Resolve-Path (Join-Path $PSScriptRoot '../../..')
$temporary = if ($env:RUNNER_TEMP) { $env:RUNNER_TEMP } else { [IO.Path]::GetTempPath() }
$application = Join-Path $temporary "mona-consumer-$([Guid]::NewGuid().ToString('N'))"
$packageVersion = $env:COMPOSER_ROOT_VERSION ?? '20.0.0'
$laravelSeries = $env:LARAVEL_SERIES ?? '13.0'
$versions = @{}

Get-ChildItem (Join-Path $project 'src/*/composer.json') | ForEach-Object {
    $package = Get-Content -LiteralPath $_.FullName -Raw | ConvertFrom-Json
    $versions[$package.name] = $packageVersion
}

$manifest = @{
    name = 'tests/mona-consumer'
    require = @{
        'laravel/framework' = "^$laravelSeries"
        'laravel-lang/lang' = $packageVersion
        'laravel-lang/models' = $packageVersion
        'laravel-lang/routes' = $packageVersion
        'laravel-lang/json-fallback' = $packageVersion
    }
    repositories = @(@{
        type = 'path'
        url = (Join-Path $project 'src/*').Replace('\', '/')
        options = @{ symlink = $false; versions = $versions }
    })
}

New-Item -ItemType Directory -Path $application | Out-Null
$previousVendorDirectory = $env:COMPOSER_VENDOR_DIR
Push-Location -LiteralPath $application
try {
    $env:COMPOSER_VENDOR_DIR = Join-Path $application 'dependencies'
    New-Item -ItemType Directory -Path @('bootstrap/cache', 'lang', 'routes', 'storage/logs') | Out-Null
    $manifest | ConvertTo-Json -Depth 10 | Set-Content -Encoding utf8 composer.json
    Copy-Item (Join-Path $PSScriptRoot '../Models/LaravelApp/artisan') artisan
    Copy-Item (Join-Path $PSScriptRoot 'consumer.php') smoke.php

    @'
<?php

use Illuminate\Foundation\Application;
use LaravelLang\Filesystem\TranslationLoader;

$app = Application::configure(dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php')
    ->withMiddleware()
    ->withExceptions()
    ->create();

TranslationLoader::protect($app);

return $app;
'@ | Set-Content -Encoding utf8 bootstrap/app.php

    @'
<?php

return [LaravelLang\JsonFallback\LangJsonFallbackServiceProvider::class];
'@ | Set-Content -Encoding utf8 bootstrap/providers.php

    @'
<?php

use Illuminate\Support\Facades\Route;

Route::localizedGroup(function (): void {
    Route::get('/catalog/{item}', fn (string $item): string => app()->getLocale() . ':' . $item)
        ->name('catalog.show');
});
'@ | Set-Content -Encoding utf8 routes/web.php

    $env:APP_KEY = 'base64:' + [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
    $env:APP_LOCALE = 'en'
    $env:APP_FALLBACK_LOCALE = 'en'
    $env:SESSION_DRIVER = 'array'
    $env:CACHE_STORE = 'array'

    composer install --no-dev --no-interaction --no-progress --no-plugins
    php artisan package:discover --no-interaction
    php artisan help make:model-translation
    php artisan lang:add de --no-interaction
    if (-not (Test-Path -LiteralPath 'lang/de/pagination.php' -PathType Leaf)) {
        throw 'Publisher did not install the package translations.'
    }

    '{"Mona package smoke test":"Fallback translation"}' | Set-Content -Encoding utf8 lang/en.json
    '{}' | Set-Content -Encoding utf8 lang/de.json

    php smoke.php
    php artisan route:cache --no-interaction
    php smoke.php
} finally {
    $env:COMPOSER_VENDOR_DIR = $previousVendorDirectory
    Pop-Location
}
