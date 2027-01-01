---
title: Mona’da fayllarni tarjima qilish
description: "Laravel kalitiga mos inglizcha iborani toping va Mona’ning umumiy lug‘atlariga tarjimasini qo‘shing yoki mavjud tarjimani tuzating."
---

`validation.required` kabi xabarning tarjimasini tuzatish uchun [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) katalogidan [lokal kodingizga](./available-locales.md) mos JSON lug‘atini oching. Mona PHP va JSON fayllari tarjimalarida **inglizcha iborani to‘liq** kalit sifatida ishlatadi. Laravel ilovasidagi `lang/ar/validation.php` fayli shu tarjimalardan yaratiladi.

## Inglizcha iborani topish {#find-the-english-phrase}

1. Andozani `src/<Package>/source/` katalogidan toping. Laravel va uning rasmiy paketlari uchun qaysi manba fayli sizdagi versiyaga mos kelishini [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) faylidan bilib olishingiz mumkin.
2. Laravel 13.x versiyasidagi `validation.required` xabarini topish uchun [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) faylini oching va `required` kalitini qidiring.

```php
'required' => 'The :attribute field is required.',
```

`The :attribute field is required.` qiymatini o‘rinbosari va oxiridagi nuqtasi bilan birga aynan ko‘chiring. Manba [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) kabi JSON fayli bo‘lsa, inglizcha iboraning o‘zini, masalan, `Login` so‘zini ishlating.

## Lug‘atni tahrirlash {#edit-the-dictionary}

Inglizcha iborani `src/Library/locales/<locale>/default.json` faylidan qidiring. Faqat tarjima qiymatini o‘zgartiring. Yozuv bo‘lmasa, inglizcha iborani o‘zgartirmay kalit sifatida ishlatib, yangi yozuv qo‘shing. Asl matndagi imlo xatolari haqida manba loyiha mualliflariga xabar bering.

Masalan, arabcha [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) lug‘atida maydon nomi ko‘rsatilgan odatiy xabar bor. Bu lug‘at avvalgi `php.json` va `json.json` fayllarining o‘rnini egallagan.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Maydon nomi ko‘rsatilmagan xabar uchun [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json) faylida **xuddi shu kalitdan** foydalaning. Bu [tarjima uslubining](./configure.md#translation-styles) lug‘ati `php-inline.json` va `json-inline.json` fayllarining o‘rnini egallagan. `:attribute` o‘rinbosarini faqat tarjima qiymatidan olib tashlang.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

`:other` va `:count` kabi qolgan o‘rinbosarlarni, ko‘plik shakllarini, ajratgichlarni va belgilash teglarini saqlang. Testlar har bir o‘rinbosarning nomi va necha marta uchrashini harflarning katta-kichikligi va tartibidan qat’i nazar taqqoslaydi.

## Tarjima qilinmagan satrlarni topish {#find-untranslated-strings}

[Tarjimalar holati](./translation-status) sahifasidan tilingizni tanlang. Har bir guruh sarlavhasida lug‘at nomi ko‘rsatiladi. Masalan, `default` guruhidagi iboralarni `default.json` faylida tarjima qiling. Hisobotda qiymati hali ham inglizcha kalit bilan bir xil bo‘lgan yozuvlar ko‘rsatiladi. Yetishmayotgan kalitni aniqlash yoki mavjud tarjimani tuzatish uchun iborani bevosita lug‘atdan qidiring.

Agar tarjima ataylab inglizcha matn bilan bir xil qoldirilgan bo‘lsa, iborani o‘zgarishsiz lokalning `_settings.json` faylidagi `excludes` massiviga qo‘shing. Masalan, [arabcha lug‘atda `Nova` istisno qilingan](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Bu massiv avvalgi `_excludes.json` faylining o‘rnini egallagan.

## O‘zgarishlarni tekshirish va yuborish {#check-and-submit-your-changes}

O‘zgartirgan fayllaringiz uchun [lug‘atlarni mahalliy tekshirish](./contributing.md#run-local-checks) buyruqlarini ishga tushiring. [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) repozitoriysining `main` tarmog‘iga pull request oching. O‘zgarishlar birlashtirilgach, **Translation Status** jarayoni `src/Library/statuses/` katalogidagi hisobotlarni yangilaydi.
