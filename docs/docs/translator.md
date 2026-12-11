---
title: AI text translation
description: Translate text with the Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

If Laravel AI is new to your application, publish its configuration and set the default text provider and its credentials. [Laravel AI configuration](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Pass the source text and a target language name, locale code, `Locale`, or `LocaleData`. The method returns a string. The target language can be outside the application's installed locales.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Automatic model translations {#automatic-model-translations}

Set `LOCALIZATION_AUTO_TRANSLATE=true` after configuring Laravel AI. Models sends changed, nonempty text to the provider when a model is created or updated, then writes the results to the other installed locales. Changes supplied for the same field in that save take precedence over generated values. When several locales change, Models uses the current locale, then the fallback locale, then the first changed locale with text. A provider failure rolls back the database save.

To skip automatic translation for one save, pass `auto_translate` as a save option.

```php
$article->save(['auto_translate' => false]);
```
