---
title: Перевод текста через ИИ
description: Переводите текст с помощью Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

Если Laravel AI ещё не настроен в приложении, опубликуйте конфигурацию и задайте текстового провайдера по умолчанию и его учётные данные. [Настройка Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Передайте исходный текст и название или код целевого языка либо значение `Locale` или `LocaleData`. Метод возвращает строку. Целевой язык может отсутствовать среди установленных локалей приложения.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Автоперевод моделей {#automatic-model-translations}

После настройки Laravel AI задайте `LOCALIZATION_AUTO_TRANSLATE=true`. При создании или обновлении модели Models отправляет изменённый непустой текст провайдеру и сохраняет переводы для остальных установленных локалей. Значения того же поля, изменённые при этом сохранении вручную, имеют приоритет. Если изменились несколько локалей, Models выбирает исходный текст из текущей локали, затем из резервной, затем из первой изменённой локали с текстом. Ошибка провайдера приводит к откату сохранения в БД.

Чтобы пропустить автоперевод для одного сохранения, передайте параметр `auto_translate`.

```php
$article->save(['auto_translate' => false]);
```
