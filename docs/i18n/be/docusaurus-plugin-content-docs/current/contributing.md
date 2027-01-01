---
title: "Удзел у праекце"
description: "Дапамагайце з перакладамі, пакетамі PHP і дакументацыяй з лакальнай копіі Mona."
---

Стварыце форк [рэпазіторыя Mona](https://github.com/Laravel-Lang/mona) і адкрыйце запыт на зліццё ў яго галіну `main`. Mona захоўвае зыходныя шаблоны, агульныя пераклады, пакеты PHP і дакументацыю. Змесціва асобных рэпазіторыяў пакетаў экспартуецца з Mona.

## Выпраўленне або даданне перакладу {#fix-or-add-a-translation}

Рэдагуйце агульныя слоўнікі ў `src/Library/locales/<locale>/`. У інструкцыі «[Як перакладаць файлы ў Mona](./translating.md)» паказана, як знайсці паведамленне па ключы `validation.required` і выбраць паміж `default.json` і `inline.json`.

Каб абнавіць назвы краін, валют або лакаляў, адрэдагуйце файл JSON патрэбнай лакалі ў `src/CountryNames/data/`, `src/CurrencyNames/data/` або `src/LocaleNames/data/`. Гл. [Лакалі і перакладзеныя назвы](./locales.md).

## Прапанова новай лакалі {#propose-a-locale}

Праверце [кананічныя коды лакаляў](./available-locales.md). Калі код ужо ў спісе, дадайце або абнавіце яго слоўнік у `src/Library/locales/`. Toolkit можа [стварыць адсутныя каталогі лакаляў](./toolkit.md#manage-locale-directories). Каб прапанаваць новы код, стварыце [абмеркаванне ў Laravel-Lang](https://github.com/orgs/Laravel-Lang/discussions/new?category=ideas&title=I%20want%20to%20add%20a%20new%20localization).

## Распрацоўка пакетаў {#develop-packages}

Выкарыстоўвайце Git, Composer 2 і PHP `^8.3` з пашырэннямі `intl`, `json` і `zip`. Уключыце `pdo_sqlite` для тэстаў, якія выкарыстоўваюць базу даных у памяці. Выконвайце каманды з кораня рэпазіторыя.

```bash
composer install
composer check-platform-reqs
```

Калі змяняеце залежнасці ў каранёвым файле `composer.json` або `package.json`, перастварыце адпаведны lock-файл з кораня рэпазіторыя камандай `composer update` або `npm install --package-lock-only`. Выкарыстоўвайце версіі інструментаў, зададзеныя ў працоўным працэсе Code Style. Скапіруйце атрыманы файл у `.github/code-style/` і дадайце яго ў запыт на зліццё.

Каранёвы праект Composer аўтаматычна загружае код з `src/<Package>/src/`. Захоўвайце залежнасці кожнага пакета, які публікуецца, у яго файле `src/<Package>/composer.json`. Для ўнутраных залежнасцяў выкарыстоўваецца абмежаванне `self.version`, таму пакеты аднаго выпуску можна ўсталяваць разам.

Для лакальнай праверкі пакетаў выкарыстоўвайце праграму Testbench у `workbench/`. Каманда `composer serve` збірае Workbench і запускае сервер распрацоўкі. Каб паглядзець маршруты або каманды Artisan, запусціце CLI Testbench з кораня рэпазіторыя.

```bash
composer serve
```

```bash
php vendor/bin/testbench route:list
php vendor/bin/testbench help lang:update
```

У CI кожны пакет усталёўваецца асобна, а астатнія пакеты падключаюцца з лакальнай копіі праз рэпазіторый Composer тыпу `path`. Калі змянілі залежнасці, праверце ўсталяванне асобнага пакета і запусціце каранёвы набор тэстаў. Налады і матрыца версій Laravel прыведзены ў [працэсе Test Dependencies](https://github.com/Laravel-Lang/mona/blob/main/.github/workflows/test-dependencies.yml).

## Лакальныя праверкі {#run-local-checks}

Пасля змен у слоўніку ўсталюйце залежнасці JavaScript у корані рэпазіторыя і запусціце праверкі Biome. Каманда Toolkit `status` захоўвае справаздачы ў `src/Library/statuses/<locale>.json`. У справаздачы трапляюць запісы, захаванае значэнне якіх супадае з зыходным ключом. Праверце зыходныя файлы пакета, каб знайсці фразы, для якіх у слоўніку яшчэ няма запісаў. Прагледзьце згенераваныя справаздачы праз `git status --short`. [Каманды Toolkit](./toolkit.md)

```bash
npm install
npx biome check src/Library/locales/fr/default.json
php src/Toolkit/bin/toolkit status src/Library --output-dir=src/Library/statuses
```

Для змен у PHP запусціце Pest і PHPStan з кораня рэпазіторыя. Запускайце функцыянальныя тэсты паслядоўна, як у CI. Тэсты генерацыі мадэляў выкарыстоўваюць агульны каталог праграмы Testbench. Архітэктурныя тэсты можна запускаць паралельна. Каб праверыць асобную функцыю, перадайце Pest шлях да файла або каталога з тэстамі.

```bash
php vendor/bin/pest --exclude-group=arch
php vendor/bin/pest --group=arch --parallel
composer test:types
```

Каб праверыць вобраз OSS Scanner для Mona, выканайце гэтыя каманды з кораня рэпазіторыя. Падчас зборкі залежнасці ўсталёўваюцца праз сетку. Затым кантэйнер запускае Pest без доступу да сеткі.

```bash
docker build -f .oss-scanner/Dockerfile -t mona-oss-scanner .
docker run --rm --network none mona-oss-scanner php vendor/bin/pest --exclude-group=arch
```

Калі тэсты маршрутаў генеруюць URL з `http://localhost:8000` з налад распрацоўкі Testbench, перад запускам Pest задайце `APP_URL` роўным `http://localhost` у працэсе тэставання.

Скрыпт `composer style` запускае нармалізацыю Composer і выпраўленні Rector і Pint. Праглядзіце яго змены перад адпраўкай запыту на зліццё. Каб праверыць пакрыццё радкоў, уключыце Xdebug і выканайце `composer run-script --timeout=0 test:coverage`.

Для змен у маніфесце выканайце тую ж праверку па схеме, што і ў CI.

```bash
npx --yes ajv-cli@5.0.0 validate --spec=draft2020 -s resources/laravel-lang.schema.json -d 'src/*/laravel_lang.json'
```

Фармат маніфеста апісаны ў раздзеле [Плагіны перакладаў](./plugins.md).

## Рэдагаванне дакументацыі {#edit-the-documentation}

Англійскія старонкі бягучага выпуску знаходзяцца ў `docs/docs/`, а іх пераклады — у `docs/i18n/<language>/docusaurus-plugin-content-docs/current/`. Калі інструкцыі змяняюцца, абнаўляйце адпаведныя старонкі і захоўвайце аднолькавыя ідэнтыфікатары загалоўкаў для спасылак на ўсіх мовах. Архіўная версія да Mona знаходзіцца ў `docs/versioned_docs/version-legacy/`, а яе пераклады — у адпаведных каталогах `version-legacy/` у `docs/i18n/`.

Выкарыстоўвайце версію Node.js, пазначаную ў `docs/package.json`. Выконвайце каманды дакументацыі з каталога `docs/`.

```bash
cd docs
npm ci
npm start
```

Каманда `npm start -- --locale fr` запускае папярэдні прагляд аднаго перакладу. Спыніце сервер распрацоўкі і запусціце зборку, каб праверыць спасылкі, якары і пошукавы індэкс для ўсіх настроеных моў.

```bash
npm run typecheck
npm run build
npm run serve
```

Адкрыйце адрас, які паказвае каманда `serve`, каб праверыць пошук і згенераваныя файлы Markdown. Статычны сайт збіраецца ў `docs/build/`.

## Публікацыя выпуску {#publish-a-release}

Зліццё ў `main` экспартуе кожны пакет у галіну `main` яго рэпазіторыя і абнаўляе чарнавік выпуску Mona. Прагледзьце чарнавік і апублікуйце выпуск Mona з агульным тэгам версіі. Працэсы выпуску запускае падзея публікацыі выпуску.

Публікацыя выпуску экспартуе яго тэг і стварае адпаведны выпуск у кожным рэпазіторыі пакета. Яна таксама запускае зборку і разгортванне сайта дакументацыі. Пасля публікацыі праверце абодва працэсы. Каб загадзя паглядзець вынік вылучэння пакетаў, уручную запусціце **Export Packages** з `main` з уключаным `dry-run`. [Export Packages](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml) · [Documentation](https://github.com/Laravel-Lang/mona/actions/workflows/docs.yml)

Экспарт прапускае састарэлыя запускі для `main` і адпраўляе тэгі ўсіх пакетаў перад стварэннем рэлізаў. Калі публікацыя рэлізу пакета не ўдалася, паўтарыце запуск, каб стварыць адсутныя рэлізы. **Test Dependencies** таксама правярае ўсталяваныя пакеты ў асобнай праграме Laravel.
