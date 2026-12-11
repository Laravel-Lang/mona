---
title: Переклад тексту за допомогою ШІ
description: Перекладайте текст за допомогою Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

Якщо Laravel AI ще не налаштовано в застосунку, опублікуйте конфігурацію й укажіть типового постачальника текстових моделей та його облікові дані. [Налаштування Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Передайте вихідний текст і назву чи код цільової мови або значення `Locale` чи `LocaleData`. Метод повертає рядок. Цільової мови може не бути серед установлених у застосунку локалей.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Автоматичний переклад моделей {#automatic-model-translations}

Після налаштування Laravel AI задайте `LOCALIZATION_AUTO_TRANSLATE=true`. Під час створення або оновлення моделі Models надсилає змінений непорожній текст постачальнику та зберігає переклади для решти встановлених локалей. Значення того самого поля, змінені вручну під час цього збереження, мають пріоритет. Якщо змінено кілька локалей, Models спочатку вибирає поточну, потім резервну, а далі першу змінену локаль із текстом. У разі помилки постачальника збереження в базі даних відкочується.

Щоб пропустити автоматичний переклад для одного збереження, передайте параметр `auto_translate`.

```php
$article->save(['auto_translate' => false]);
```
