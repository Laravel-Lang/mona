---
title: Алатке за превођење
description: Одржавајте, мигрирајте и увозите изворе превода и речнике из локалне копије Mona репозиторијума.
---

Toolkit је алатка командне линије за одржавање пакета превода. Покрените је из локалне копије Mona репозиторијума после инсталације коренских Composer зависности. За објављивање превода у Laravel апликацији користите [Artisan команде](./translations.md).

```bash
composer install
php src/Toolkit/bin/toolkit list
php src/Toolkit/bin/toolkit migrate-locales --help
```

## Провера статуса превода {#check-translation-status}

```bash
php src/Toolkit/bin/toolkit status src/Lang
```

Подразумевано команда уписује `locales/<locale>/_status.json` у пројекат. Приказује уносе чији се сачувани превод поклапа са изворним изразом и групише их по стилу. Спаја изузетке из `locales/_settings.json` и `locales/<locale>/_settings.json` и брише празне извештаје. За проналажење израза који уопште нису у речнику, упоредите речник са изворним датотекама пакета.

Наведите опцију `--output-dir` да бисте извештаје уписали као датотеке `<locale>.json` у засебан директоријум. Команда тумачи релативне путање у односу на тренутни радни директоријум и прави одредишни директоријум када има извештај за упис.

```bash
php src/Toolkit/bin/toolkit status src/Library --output-dir=src/Library/statuses
```

Када се ови извештаји промене, ток рада у GitHub Actions-у отвара или ажурира захтев за повлачење, а затим га помоћу GitHub апликације спаја у грану `main` као један комит. [Translation Status](https://github.com/Laravel-Lang/mona/actions/workflows/statuses.yml)

Додајте намерно неизмењене изразе у `excludes` одговарајуће датотеке `_settings.json`.

```json
{
  "excludes": ["Laravel"]
}
```

## Управљање директоријумима локала {#manage-locale-directories}

```bash
php src/Toolkit/bin/toolkit create-locale src/Library
php src/Toolkit/bin/toolkit delete-locale src/Library
```

`create-locale` прави директоријуме који недостају за све канонске [кодове локала](./available-locales.md). Нови директоријуми су празни. `delete-locale` брише сваки непосредни поддиректоријум у `locales/` чији назив није на том списку. Проверите одредиште пре покретања, нарочито ако садржи алијасе локала или прилагођене кодове.

## Уклањање застарелих уноса из речника {#remove-obsolete-dictionary-entries}

```bash
php src/Toolkit/bin/toolkit sync:library src
php src/Toolkit/bin/toolkit sync:package path/to/translation-pack
```

- `sync:library` прикупља изворне изразе из пакета са манифестом `laravel_lang.json` у `src/` и поново уписује речнике у `src/Library/locales/`.
- `sync:package` чита директоријум `source/` једног пакета и уклања неискоришћене уносе из његовог директоријума `locales/`. Брише речнике који после тога остану празни.

Обе команде задржавају постојеће преводе активних израза и чувају датотеке чији назив почиње доњом цртом, као што је `_settings.json`. Преводе нових израза додајте непосредно у речник.

Без аргумента `sync:library` користи директоријум `src/` радне копије, а `sync:package` тренутни радни директоријум. Обе команде обрађују директоријуме са канонским кодом локала.

## Миграција старих речника {#migrate-legacy-dictionaries}

```bash
php src/Toolkit/bin/toolkit migrate-locales path/to/legacy-pack --target=path/to/new-pack/locales
```

Проследите стари пакет који садржи директоријуме `source/` и `locales/`. Параметар `--target` задаје одредишни директоријум за поддиректоријуме локала. Без тог параметра команда аутоматски користи `locales/` изворног пакета.

- Уноси из `json.json` и `php.json` прелазе у `default.json`. Уноси из `json-inline.json` и `php-inline.json` прелазе у `inline.json`.
- Кључеви у старим JSON речницима већ су изворни изрази. За PHP речнике команда замењује угнежђене кључеве изворним изразима из PHP датотека у `source/`.
- Уноси из `_excludes.json` премештају се под `excludes` у `_settings.json` одредишног локала.

Toolkit спаја уносе у одредишне речнике. Када се кључ поклапа, предност има мигрирани превод. Ако оба стара формата имају превод истог израза, предност има PHP речник.

Команда чува датотеке у `source/` и брише успешно пренете старе речнике и датотеке са изузецима и када је задат посебан одредишни директоријум. За измене у апликацији или манифесту додатка погледајте [водич за надоградњу](./upgrade.md).

## Увоз извора из ZIP архиве {#import-sources-from-a-zip-archive}

```bash
php src/Toolkit/bin/toolkit download \
  --url=https://github.com/laravel/framework/archive/refs/heads/12.x.zip \
  --directory=workbench/downloads/framework/12.x \
  --paths=src/Illuminate/Translation/lang/en \
  --only-copy
```

- `--directory` поставља крајње одредиште. `--paths` можете поновити за директоријуме релативне у односу на корен архиве.
- Изабране PHP и JSON датотеке копирају се по називу у одредиште. PHP датотеке копирају се бајт по бајт. Истоимене JSON датотеке спајају се тако да нове вредности имају предност.
- Без `--only-copy`, Toolkit тражи подржане позиве за превод са литералним кључевима. Ако нађе изразе, уписује JSON извор чији назив одговара надређеном директоријуму одредишта, попут `framework.json` у примеру.
- Команда захтева PHP ZIP проширење. Припрема измене пре објављивања и покушава да врати претходно одредиште ако објављивање не успе.

Параметри `--url` и `--directory` су обавезни. Директоријуми из `--paths` претражују се рекурзивно. Изоставите `--paths` да бисте тражили само кључеве превода. Проверите пронађене кључеве пре додавања у пакет.
