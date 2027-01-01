---
title: Як перакладаць файлы ў Mona
description: "Даведайцеся, як па ключы Laravel знайсці англійскую фразу і дадаць або выправіць яе пераклад у агульных слоўніках Mona."
---

Каб выправіць пераклад паведамлення, напрыклад `validation.required`, адкрыйце ў [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) JSON-слоўнік для свайго [кода лакалі](./available-locales.md). І для PHP, і для JSON ключом у слоўніку служыць **поўная англійская фраза**. З гэтых перакладаў Mona стварае файл `lang/ar/validation.php` у праграме Laravel.

## Як знайсці англійскую фразу {#find-the-english-phrase}

1. Знайдзіце шаблон у каталогу `src/<Package>/source/`. Для Laravel і яго афіцыйных пакетаў у [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) пазначана, які зыходны файл адпавядае вашай версіі.
2. Для `validation.required` у Laravel 13.x адкрыйце [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) і знайдзіце ключ `required`.

```php
'required' => 'The :attribute field is required.',
```

Скапіруйце значэнне `The :attribute field is required.` цалкам, разам з падстаноўкай і кропкай у канцы. Калі крыніца — файл JSON, напрыклад [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), выкарыстоўвайце саму англійскую фразу, напрыклад `Login`.

## Як змяніць слоўнік {#edit-the-dictionary}

Знайдзіце англійскую фразу ў `src/Library/locales/<locale>/default.json`. Змяніце толькі пераклад. Калі запісу няма, дадайце яго з дакладнай англійскай фразай у якасці ключа. Пра памылкі друку ў арыгінале паведаміце аўтарам зыходнага праекта.

Напрыклад, у арабскім слоўніку [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) стандартнае паведамленне змяшчае назву поля. Гэты слоўнік замяняе ранейшыя файлы `php.json` і `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Для паведамлення без назвы поля выкарыстоўвайце **той жа ключ** у [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). Слоўнік для гэтага [стылю перакладу](./configure.md#translation-styles) замяняе `php-inline.json` і `json-inline.json`. Прыбярыце `:attribute` толькі з перакладу.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Захавайце астатнія падстаноўкі, напрыклад `:other` і `:count`, а таксама формы множнага ліку, раздзяляльнікі і разметку. Тэсты параўноўваюць назвы падстановак і колькасць уваходжанняў кожнай з іх без уліку рэгістра і парадку.

## Дзе шукаць неперакладзеныя радкі {#find-untranslated-strings}

Выберыце мову на старонцы «[Стан перакладаў](./translation-status)». Загаловак кожнай групы паказвае назву слоўніка. Напрыклад, радкі з групы `default` перакладайце ў `default.json`. У справаздачу трапляюць запісы, у якіх значэнне дагэтуль супадае з англійскім ключом. Каб знайсці прапушчаны ключ або выправіць існы пераклад, шукайце фразу непасрэдна ў слоўніку.

Калі пераклад наўмысна супадае з арыгіналам, дадайце дакладную англійскую фразу ў масіў `excludes` у файле `_settings.json` сваёй лакалі. Напрыклад, [у арабскім слоўніку так выключылі `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Гэты масіў замяняе ранейшы файл `_excludes.json`.

## Як праверыць і адправіць змены {#check-and-submit-your-changes}

Запусціце [лакальныя праверкі слоўнікаў](./contributing.md#run-local-checks) для змененых файлаў. Адкрыйце запыт на зліццё ў галіну `main` рэпазіторыя [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). Пасля зліцця працэс **Translation Status** абновіць справаздачы ў `src/Library/statuses/`.
