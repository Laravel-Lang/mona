---
title: "Model tarjimalari"
description: "Laravel-Lang Models bilan mahalliylashtirilgan Eloquent atributlarini saqlang, o‘qing va so‘rovlar orqali oling."
---

`laravel-lang/models` mavjud Eloquent modeliga tarjima qilinadigan atributlarni qo‘shadi. Har bir tarjima satrida lokal va shu lokalga tegishli atribut qiymatlari saqlanadi. Paket Common tarkibiga kiradi va PHP Intl’ni talab qiladi.

```bash
composer require laravel-lang/models
```

Model atributlarini [Translator](./translator.md#automatic-model-translations) bilan avtomatik tarjima qiling.

## Modelga tarjimalar qo‘shish {#add-translations-to-a-model}

Asosiy jadvali uchun migratsiyasi bor mavjud `App\Models\Article` modeli uchun quyidagini bajaring:

```bash
php artisan make:model-translation 'App\Models\Article' --columns=title --columns=description
php artisan migrate
```

Generator asosiy modelga `LaravelLang\Models\HasTranslations` treytini qo‘shadi hamda unga hamroh `ArticleTranslation` modeli, migratsiya va IDE yordamchi faylini yaratadi. Migratsiya maqolaga bog‘lovchi tashqi kalit, noyob `(item_id, locale)` juftligi va tarjima qiymatlari uchun null bo‘lishi mumkin bo‘lgan satr ustunlarini yaratadi. Bu qiymatlar asosiy jadvalda saqlanayotgan bo‘lsa, yangi model o‘qish metodlariga tayanishdan oldin ularni tarjima satrlariga ko‘chiring.

Model `app/Models` dan tashqarida bo‘lsa, generatorni ishga tushirishdan oldin uning katalogini [`localization_models.directories`](./configure.md) sozlamasiga qo‘shing.

`localization_models.directories`, `localization_models.helpers` va Laravel migratsiyalari katalogi loyiha ichidagi haqiqiy manzillarga olib borishi kerak.

Model va ustunlarni interaktiv tanlash uchun `php artisan make:model-translation` ni bajaring. Ro‘yxat bo‘sh bo‘lsa, generator `title` va `description` ni ishlatadi. Keyinroq maydon qo‘shish uchun yangi migratsiya yarating va maydonni tarjima modelining to‘ldiriladigan atributlari va o‘girish qoidalariga kiriting.

Generator ustun nomlarini katta va kichik harflarni farqlamasdan tekshiradi hamda fayllarga yozishdan oldin takroriy nomlarni va band qilingan `id`, `item_id` hamda `locale` nomlarini rad etadi.

## Tarjima qilingan atributlarni yozish va o‘qish {#write-and-read-translated-attributes}

[Fransuz tili o‘rnatilgan](./translations.md) bo‘lsa, uning kanonik kodi, muqobil nomi, `Locale` enum varianti yoki `LocaleData` obyektini uzatib tarjimani yozishingiz mumkin. O‘zgarishlarni saqlash uchun asosiy modelning `save()` metodidan foydalaning.

```php
use App\Models\Article;
use LaravelLang\LocaleList\Locale;

$article = Article::create(['title' => 'First article']);
$article->setTranslation('title', 'Premier article', Locale::French)->save();

$article->title;                         // current locale, then fallback for a null value
$article->getTranslation('title', 'fr');  // 'Premier article'
```

Lokal aniq berilsa, aynan shu lokalning qiymati o‘qiladi. Lokal argumenti berilmasa yoki `null` uzatilsa, yozish joriy lokalda bajariladi, o‘qishda esa joriy qiymat `null` bo‘lsa, Laravel’da sozlangan zaxira lokal ishlatiladi. Qidirish va saqlashda muqobil nomlar kanonik kodlarga o‘giriladi. `''` va `'0'` kabi noma’lum yoki o‘rnatilmagan lokal aniq ko‘rsatilsa, `LaravelLang\Exceptions\UnknownLocaleException` istisnosi chiqadi.

Bitta maydonning bir nechta qiymati uchun `setTranslations()` dan foydalaning. Shuningdek, har bir tarjima qilinadigan maydon uchun `create()` yoki `fill()` ga lokal kalitli xarita uzatishingiz mumkin. Misolda ingliz va fransuz tillari o‘rnatilgan deb hisoblanadi.

```php
$article->setTranslations('title', [
    'en' => 'First article',
    'fr' => 'Premier article',
])->save();
```

Modelda sozlangan maydonlarni tekshirish uchun `isTranslatable('title')` dan, qiymat bor-yo‘qligini tekshirish uchun `hasTranslated('title', 'fr')` dan foydalaning. `forgetTranslation('fr')` fransuzcha satrni, `forgetAllTranslations()` esa modelning barcha tarjima satrlarini o‘chiradi.

Mavjud bo‘lmagan tarjimani o‘qish yoki uni `hasTranslated()` bilan tekshirish tarjima satrini yaratmaydi, hatto modelni keyinroq saqlasangiz ham.

Eloquent model va tarjimalarini bitta ma’lumotlar bazasi tranzaksiyasida saqlaydi. Kuzatuvchi saqlashni bekor qilsa, amal `false` qaytaradi va o‘zgarishlar ortga qaytariladi. Istisno ham o‘zgarishlarni bekor qiladi va chaqiruvchiga uzatiladi.

`replicate()` va `replicateQuietly()` metodlari tarjimasiz nusxa yaratadi. Tarjimalar asl modelda qoladi. Nusxaga tarjima qo‘shish uchun unda `setTranslation()` yoki `setTranslations()` metodini, so‘ng `save()` metodini chaqiring.

## Tarjimalarni so‘rash {#query-translations}

`translated()`, `whereTranslation()` va `whereTranslationLike()` `translations()` munosabati orqali so‘rov yuboradi. Standart holatda bu munosabat satrlarni joriy va zaxira lokallar bilan cheklaydi. Bu so‘rov metodlari orqali boshqa lokallarni so‘rash uchun `localization_models.filter` ni `false` qilib belgilang. Bitta modelning barcha satrlarini o‘qish uchun `translationsRaw()` dan foydalaning.

Joriy lokal fransuzcha bo‘lganda, fransuzcha sarlavha bo‘yicha so‘rang va tartiblang:

```php
use App\Models\Article;

$articles = Article::query()
    ->whereTranslationLike('title', 'Premier%', 'fr')
    ->orderByTranslation('title', 'asc', 'fr')
    ->get();
```

Modellar `translations()` aloqasini oldindan yuklaydi. `orWhereTranslation()` va `orWhereTranslationLike()` muqobil shart qo‘shadi. `orderByTranslation()` bitta lokal bo‘yicha saralaydi, standart qiymat joriy lokal.

## O‘zgarishlarni kuzatish va IDE yordamchi fayllarini yangilash {#observe-changes-and-refresh-ide-helpers}

`LaravelLang\Models\Events` nomlar fazosi `TranslationHasBeenSetEvent`, `TranslationHasBeenForgetEvent` va `AllTranslationsHasBeenForgetEvent` hodisalarini o‘z ichiga oladi. Qiymat belgilash hodisasida model, ustun, ixtiyoriy lokal muqobil nomi, oldingi va yangi qiymat mavjud. Hodisa atributga qiymat berilganda, keyingi saqlashdan oldin yuz beradi. `TranslationHasBeenForgetEvent` faqat tarjima muvaffaqiyatli o‘chirilgandan so‘ng yuz beradi. Eloquent’dagi `deleting` hodisasi ishlovchisi `false` qaytarsa, satr saqlanib qoladi va o‘chirish hodisasi yuz bermaydi.

Barcha aniqlangan modellar uchun yordamchi fayllarni qayta yaratish uchun `php artisan lang:models-helper` buyrug‘ini bajaring. Standart katalog `vendor/_laravel_lang` bo‘lib, `localization_models.helpers` orqali sozlanadi.

To‘liq qayta yaratishda buyruq avval faqat sozlangan katalogning bevosita ichida joylashgan va nomi `_ide_helper_models_*.php` andozasiga mos keladigan oddiy fayllarni o‘chiradi. Agar katalog ramziy havola bo‘lsa, buyruq xato bilan yakunlanadi.
