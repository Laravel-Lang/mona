---
title: Як перекладати файли в Mona
description: "Дізнайтеся, як за ключем Laravel знайти англійську фразу й додати або виправити її переклад у спільних словниках Mona."
---

Щоб виправити переклад повідомлення, наприклад `validation.required`, відкрийте в [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) JSON-словник для свого [коду локалі](./available-locales.md). Для файлів PHP і JSON Mona використовує як ключ **повну англійську фразу**. Із цих перекладів Mona створює файл `lang/ar/validation.php` у застосунку Laravel.

## Як знайти англійську фразу {#find-the-english-phrase}

1. Знайдіть шаблон у каталозі `src/<Package>/source/`. Для Laravel та його офіційних пакетів у [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) вказано, який вихідний файл відповідає вашій версії.
2. Для `validation.required` у Laravel 13.x відкрийте [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) і знайдіть ключ `required`.

```php
'required' => 'The :attribute field is required.',
```

Скопіюйте значення `The :attribute field is required.` повністю, разом із заповнювачем і крапкою в кінці. Якщо джерелом є файл JSON, як-от [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), використовуйте саму англійську фразу, наприклад `Login`.

## Як змінити словник {#edit-the-dictionary}

Знайдіть англійську фразу у файлі `src/Library/locales/<locale>/default.json`. Змініть лише переклад. Якщо запису немає, додайте його, використавши оригінал без змін як ключ. Про друкарські помилки в оригіналі повідомте авторам вихідного проєкту.

Наприклад, арабський словник [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) містить стандартне повідомлення з назвою поля. Цей словник замінює колишні файли `php.json` та `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Для повідомлення без назви поля використовуйте **той самий ключ** у [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). Словник для цього [стилю перекладу](./configure.md#translation-styles) замінює `php-inline.json` та `json-inline.json`. Вилучіть `:attribute` лише з перекладу.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Збережіть решту заповнювачів, зокрема `:other` і `:count`, а також форми множини, роздільники та розмітку. Тести порівнюють назви заповнювачів і кількість входжень кожного з них без урахування регістру й порядку.

## Де шукати неперекладені рядки {#find-untranslated-strings}

Виберіть мову на сторінці «[Статус перекладів](./translation-status)». Заголовок кожної групи вказує на словник. Наприклад, рядки з групи `default` перекладайте у файлі `default.json`. До звіту потрапляють записи, у яких значення досі збігається з англійським ключем. Щоб знайти відсутній ключ або виправити наявний переклад, шукайте фразу безпосередньо у словнику.

Якщо переклад навмисно збігається з оригіналом, додайте точну англійську фразу до масиву `excludes` у файлі `_settings.json` своєї локалі. Наприклад, [в арабському словнику так виключено `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Цей масив замінює колишній файл `_excludes.json`.

## Як перевірити й надіслати зміни {#check-and-submit-your-changes}

Запустіть [локальні перевірки словників](./contributing.md#run-local-checks) для змінених файлів. Відкрийте запит на злиття до гілки `main` репозиторію [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). Після злиття процес **Translation Status** оновить звіти в `src/Library/statuses/`.
