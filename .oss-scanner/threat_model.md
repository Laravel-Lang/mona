# Laravel-Lang (Mona) threat model

Mona is the source repository for Laravel-Lang's Composer packages. This model
covers publishing translation files into a Laravel application and selecting a
locale for its HTTP routes.

## Translation publishing

Application maintainers or deployment jobs run `lang:add`, `lang:update`, and
`lang:rm` through Artisan. Publisher discovers `laravel_lang.json` manifests in
installed Composer packages and applies their package and version conditions.
The manifests map PHP or JSON source files under a pack's `source/` directory to
targets under the application's Laravel language directory (`lang_path()`).
Publisher reads shared and package locale dictionaries from JSON and merges the
result into the application's PHP and JSON translation files. `lang:add` and
`lang:rm` resolve aliases to known locale codes before using them in paths.
`lang:rm` protects the current and fallback locales.

The application operator controls which packs are installed, the language root,
and the publication settings. Installed PHP sources and existing PHP translation
files read during a merge run as PHP with the Artisan process's permissions.
Treat those files as trusted code and translation keys and values as data.
Published PHP should preserve that distinction. Publisher preserves markup in
translations, so the application owns escaping for the output context.

Review whether publication confines reads to the intended sources and updates
or removals to the intended translation files, including when the filesystem
contains links or generated output already exists. The manifest's relative-path
contract and field checks describe the expected layout. Filesystem containment
is a separate invariant to verify. The main paths are
[`src/Publisher/src`](../src/Publisher/src) and
[`src/Filesystem/src`](../src/Filesystem/src).

Upstream, translation pull requests are untrusted contributions. The ordinary
PR workflow validates checked-in manifests with read-only permissions. The
write-capable package export runs for `main` or a release in the canonical Mona
repository. The release boundary is whether unreviewed changes can affect an
exported package. [PR checks](../.github/workflows/tests.yml) ·
[Package export](../.github/workflows/export-packages.yml)

## Locale selection in routes

Applications opt in through `Route::localizedGroup()`, the corresponding facade,
or individual locale middleware. Treat the URL locale, `Accept-Language` header,
and locale cookie as untrusted preferences. Session and authenticated user model
values can also carry earlier user choices. The host application controls the
route definitions, middleware order, and locale aliases. Later middleware can
override an earlier valid selection.

The middleware checks the effective installed locale set before applying a
preference. This set includes recognized locales found in the language directory
and the effective current and fallback locales. A locale change sets Laravel's
canonical locale, stores it under the configured session key, and dispatches
`LocaleHasBeenSetEvent`. The middleware removes the locale route parameter before
continuing to the handler. An unknown or uninstalled locale on a named prefixed
route redirects to its unprefixed counterpart while preserving the other route
parameters. Redirects use Laravel's named-route generator.

Locale selection controls presentation. The host application owns authentication,
authorization, tenant isolation, and session integrity on both route variants.
When passing request input to `localizedRoute()`, the caller must check
`Locales::isInstalled()` because the helper accepts locale strings for URL
generation. Prioritize unexpected route destinations, unauthorized changes to
another user's state, and request input reaching filesystem mutations. See
[`src/Routes/src`](../src/Routes/src) and [`src/Locales/src`](../src/Locales/src).

## Existing tests

The Testbench application in [`workbench`](../workbench) provides routes and a
sample translation pack. With the project's dependencies installed, run the
relevant feature tests from the repository root.

```sh
php vendor/bin/pest tests/Feature/Publisher
php vendor/bin/pest tests/Feature/Routes
```

## Severity and reporting scope

- **Critical** for arbitrary code execution through an untrusted request or
  through publication of translation data in a supported default workflow.
- **High** for unauthorized sensitive reads, writes, or deletion across the
  documented boundaries, or for an authorization bypass with comparable impact.
- **Medium** for a meaningful redirect, session-integrity, or availability issue
  with limited impact. **Low** for a security issue with narrow impact or
  substantial prerequisites.

Ordinary translation errors, expected fallback or named-route redirects,
intentional execution of trusted PHP pack code, and host-application-specific
misconfigurations are outside this model. For a security report, identify the
affected package, entry point, input the reporter can control, required settings,
and the security impact that crosses a boundary.

Send reports privately to Andrey Helldar at
[helldar@dragon-code.pro](mailto:helldar@dragon-code.pro).
[Laravel-Lang security policy](https://laravel-lang.com/security-policy)
