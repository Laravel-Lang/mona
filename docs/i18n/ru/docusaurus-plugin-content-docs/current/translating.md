---
title: Как переводить файлы в Mona
description: Как найти английскую фразу по ключу Laravel и добавить или исправить её перевод в общих словарях Mona.
---

Чтобы исправить перевод сообщения, например `validation.required`, откройте JSON-словарь для своего [кода локали](./available-locales.md) в [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales). И для PHP, и для JSON ключом в словаре служит **полная английская фраза**. Из этих переводов Mona собирает файлы приложения Laravel, в том числе `lang/ar/validation.php`.

## Как найти английскую фразу {#find-the-english-phrase}

1. Найдите шаблон в каталоге `src/<Package>/source/`. Для Laravel и его официальных пакетов в [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) указано, какие файлы используются в каждой версии.
2. Для `validation.required` в Laravel 13.x откройте [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) и найдите ключ `required`.

```php
'required' => 'The :attribute field is required.',
```

Скопируйте значение `The :attribute field is required.` целиком, включая подстановку и точку в конце. Если исходная строка находится в JSON-файле, например в [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), используйте саму английскую фразу, например `Login`.

## Как изменить словарь {#edit-the-dictionary}

Найдите английскую фразу в `src/Library/locales/<locale>/default.json`. Измените только перевод. Если записи ещё нет, добавьте её с этой же фразой в качестве ключа. Об опечатках в оригинале сообщите авторам исходного проекта.

Например, в арабском словаре [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) сообщение об ошибке содержит имя поля. Этот словарь заменяет прежние `php.json` и `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Для сообщения без имени поля найдите **тот же ключ** в [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). Словарь для этого [стиля перевода](./configure.md#translation-styles) заменяет прежние `php-inline.json` и `json-inline.json`. Уберите `:attribute` только из перевода.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Сохраните остальные подстановки, например `:other` и `:count`, а также формы множественного числа, разделители и разметку. Тесты сверяют имена подстановок и количество вхождений каждой из них без учёта регистра и порядка.

## Где искать непереведённые строки {#find-untranslated-strings}

Выберите язык на странице [«Статусы переводов»](./translation-status). Заголовок каждой группы указывает на словарь. Например, строки из группы `default` переводите в `default.json`. В отчёт попадают записи, в которых значение совпадает с английским ключом. Чтобы найти пропущенную запись или исправить существующий перевод, ищите фразу прямо в словаре.

Если перевод намеренно совпадает с оригиналом, добавьте точную английскую фразу в массив `excludes` файла `_settings.json` своей локали. Например, [в арабском словаре так исключили `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Этот массив заменяет прежний файл `_excludes.json`.

## Как проверить и отправить изменения {#check-and-submit-your-changes}

Запустите [локальные проверки словарей](./contributing.md#run-local-checks) для изменённых файлов. Откройте пул-реквест в ветку `main` репозитория [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). После слияния процесс **Translation Status** обновит отчёты в `src/Library/statuses/`.
