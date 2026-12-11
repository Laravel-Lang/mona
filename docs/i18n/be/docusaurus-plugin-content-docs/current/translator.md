---
title: Пераклад тэксту з дапамогай ШІ
description: Перакладайце тэкст з дапамогай Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

Калі Laravel AI яшчэ не наладжаны, апублікуйце файл канфігурацыі і задайце прадвызначанага пастаўшчыка тэкставых мадэляў і яго ўліковыя даныя. [Налады Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Перадайце зыходны тэкст і назву ці код мэтавай мовы або значэнне `Locale` ці `LocaleData`. Метад вяртае радок. Мэтавая мова можа адсутнічаць сярод усталяваных у праграме лакаляў.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Аўтаматычны пераклад мадэляў {#automatic-model-translations}

Пасля наладжвання Laravel AI задайце `LOCALIZATION_AUTO_TRANSLATE=true`. Пры стварэнні або абнаўленні мадэлі Models адпраўляе зменены непусты тэкст пастаўшчыку і захоўвае пераклады для астатніх усталяваных лакаляў. Змены таго ж поля, перададзеныя пры гэтым захаванні, маюць прыярытэт. Пры змене некалькіх лакаляў крыніцай будзе бягучая лакаль, затым рэзервовая, затым першая змененая лакаль з тэкстам. Памылка пастаўшчыка скасоўвае захаванне ў базе даных.

Каб прапусціць аўтаматычны пераклад пры адным захаванні, перадайце `auto_translate` ў параметрах захавання.

```php
$article->save(['auto_translate' => false]);
```
