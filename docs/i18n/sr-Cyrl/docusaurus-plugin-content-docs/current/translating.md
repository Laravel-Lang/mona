---
title: Како се преводе датотеке у пројекту Mona
description: "Пронађите енглески израз на основу Laravel кључа и додајте или исправите превод у заједничким речницима пројекта Mona."
---

Да бисте исправили превод поруке као што је `validation.required`, у директоријуму [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) отворите JSON речник за свој [код локала](./available-locales.md). Mona за преводе и PHP и JSON датотека користи **цео енглески израз** као кључ. Од тих превода настаје датотека `lang/ar/validation.php` у Laravel апликацији.

## Како да пронађете енглески израз {#find-the-english-phrase}

1. Пронађите шаблон у директоријуму `src/<Package>/source/`. За Laravel и његове званичне пакете у датотеци [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) проверите која изворна датотека одговара вашој верзији.
2. За `validation.required` у верзији Laravel 13.x отворите [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) и потражите кључ `required`.

```php
'required' => 'The :attribute field is required.',
```

Копирајте вредност `The :attribute field is required.` у целини, укључујући маркер и тачку на крају. Ако је извор JSON датотека попут [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), употребите сам енглески израз, на пример `Login`.

## Како да измените речник {#edit-the-dictionary}

Потражите енглески израз у датотеци `src/Library/locales/<locale>/default.json`. Измените само преведену вредност. Ако унос недостаје, додајте га и као кључ употребите тачан енглески израз. Грешке у куцању у изворном тексту пријавите ауторима изворног пројекта.

На пример, арапски речник [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) садржи стандардну поруку с називом поља. Овај речник замењује некадашње датотеке `php.json` и `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

За поруку без назива поља употребите **исти кључ** у датотеци [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). Речник за овај [стил превода](./configure.md#translation-styles) замењује `php-inline.json` и `json-inline.json`. Изоставите `:attribute` само из преведене вредности.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Сачувајте све остале маркере, као што су `:other` и `:count`, као и облике множине, раздвајаче и ознаке за форматирање. Тестови пореде назив и број појављивања сваког маркера без обзира на редослед и разлике између великих и малих слова.

## Где да пронађете непреведене ниске {#find-untranslated-strings}

Изаберите језик на страници „[Статус превода](./translation-status)“. Наслов сваке групе је назив речника. На пример, изразе из групе `default` преведите у датотеци `default.json`. Извештај приказује уносе чија се вредност и даље поклапа са енглеским кључем. Да бисте пронашли кључ који недостаје или исправили постојећи превод, потражите израз директно у речнику.

Ако је превод намерно исти као енглески текст, додајте тачан израз у низ `excludes` у датотеци `_settings.json` за тај локал. На пример, [у арапском речнику је тако изузет назив `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Овај низ замењује некадашњу датотеку `_excludes.json`.

## Како да проверите и пошаљете измене {#check-and-submit-your-changes}

Покрените [локалне провере речника](./contributing.md#run-local-checks) за измењене датотеке. Отворите захтев за повлачење у грану `main` репозиторијума [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). Након спајања, ток рада **Translation Status** ажурира извештаје у директоријуму `src/Library/statuses/`.
