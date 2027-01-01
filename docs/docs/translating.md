---
title: Translate files in Mona
description: Find the English phrase behind a Laravel key and add or correct its translation in Mona's shared dictionaries.
---

To fix a message such as `validation.required`, edit the JSON dictionary for your [locale code](./available-locales.md) in [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales). Mona uses the **full English phrase** as the key for both PHP and JSON translations. The `lang/ar/validation.php` file in a Laravel application is generated from these translations.

## Find the English phrase

1. Find the template in `src/<Package>/source/`. For Laravel and its first-party packages, check [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) to see which source file matches your version.
2. For `validation.required` in Laravel 13.x, open [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) and look up `required`.

```php
'required' => 'The :attribute field is required.',
```

Copy `The :attribute field is required.` exactly, including the placeholder and final period. For a JSON source such as [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), use the English phrase directly, for example `Login`.

## Edit the dictionary

Search for the English phrase in `src/Library/locales/<locale>/default.json`. Change only the translated value. If the phrase is missing, add a new entry with that exact key. Report typos in the original text to the upstream project.

For Arabic, [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) contains the standard message with the field name. This dictionary replaces the old `php.json` and `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

For a message without the field name, use the **same key** in [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). This [translation style](./configure.md#translation-styles) replaces `php-inline.json` and `json-inline.json`. Omit `:attribute` only from the translated value.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Keep all other placeholders, such as `:other` and `:count`, and preserve plural forms, separators and markup. Tests compare placeholder names and occurrence counts, ignoring case and order.

## Find untranslated strings

Select your language on [Translation status](./translation-status). Each heading names a dictionary. For example, translate phrases listed under `default` in `default.json`. The report lists entries whose values still match their English keys. It cannot show missing keys or incorrect translations, so you can also look up a phrase directly.

If a translation intentionally matches the English text, add the exact phrase to the `excludes` array in the locale's `_settings.json`. For example, [Arabic excludes `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). This array replaces the old `_excludes.json`.

## Check and submit your changes

Run the [local dictionary checks](./contributing.md#run-local-checks) on the files you changed. Open a pull request against `main` in [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). The **Translation Status** workflow updates the reports in `src/Library/statuses/` after the merge.
