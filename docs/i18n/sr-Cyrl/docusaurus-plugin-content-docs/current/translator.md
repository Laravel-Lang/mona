---
title: Превођење текста помоћу ВИ
description: Преводите текст помоћу Laravel AI SDK-а.
---

```bash
composer require laravel-lang/translator
```

Ако Laravel AI још није подешен у апликацији, објавите конфигурацију и подесите подразумеваног добављача за текст и његове приступне податке. [Подешавање Laravel AI-а](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Проследите изворни текст и назив или кôд циљног језика, `Locale` или `LocaleData`. Метод враћа ниску. Циљни језик може бити изван локалитета инсталираних у апликацији.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Аутоматско превођење модела {#automatic-model-translations}

После подешавања Laravel AI-а, поставите `LOCALIZATION_AUTO_TRANSLATE=true`. При креирању или ажурирању модела, Models шаље измењен непразан текст добављачу и чува преводе за остале инсталиране локалитете. Измене истог поља унете при истом чувању имају предност. Ако се промени више локалитета, Models бира текући, затим резервни, па први измењени локалитет са текстом. Грешка добављача поништава упис у базу.

Да прескочите аутоматско превођење при једном чувању, проследите `auto_translate` као опцију чувања.

```php
$article->save(['auto_translate' => false]);
```
