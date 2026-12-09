---
title: "Tarjima vositalari to‘plami"
description: "Mona’ning mahalliy nusxasida tarjima manbalari va lug‘atlarga xizmat ko‘rsating, ularni ko‘chiring va import qiling."
---

Toolkit — tarjima paketlariga xizmat ko‘rsatadigan buyruq satri vositasi. Repozitoriy ildizidagi Composer bog‘liqliklari o‘rnatilgach, uni Mona’ning mahalliy nusxasidan ishga tushiring. Laravel ilovasida tarjima nashr qilish uchun [Artisan buyruqlaridan](./translations.md) foydalaning.

```bash
composer install
php src/Toolkit/bin/toolkit list
php src/Toolkit/bin/toolkit migrate-locales --help
```

Mustaqil Toolkit Mona ishchi nusxasidan tashqaridagi aniq ko‘rsatilgan yo‘llarni ham qabul qiladi.

## Tarjima holatini tekshirish {#check-translation-status}

```bash
php src/Toolkit/bin/toolkit status src/Library
```

Standart holatda buyruq loyiha ichiga `locales/<locale>/_status.json` faylini yozadi. Unda saqlangan tarjimasi manba iboraga mos keladigan yozuvlar uslub bo‘yicha guruhlanadi. Buyruq `locales/_settings.json` va `locales/<locale>/_settings.json` dagi istisnolarni birlashtiradi hamda bo‘sh hisobotlarni o‘chiradi. Lug‘atda umuman yo‘q iboralarni topish uchun lug‘atni paket manba fayllari bilan taqqoslang.

Hisobotlarni alohida katalogga `<locale>.json` fayllari sifatida yozish uchun `--output-dir` parametrini ko‘rsating. Joriy ish katalogi nisbiy yo‘llar uchun asos bo‘ladi. Agar belgilangan katalog hali mavjud bo‘lmasa, buyruq uni birinchi hisobotni yozayotganda yaratadi.

```bash
php src/Toolkit/bin/toolkit status src/Library --output-dir=src/Library/statuses
```

Har ikkala chiqish rejimida buyruq kodi aynan `en` bo‘lgan til uchun hisobot yaratishni o‘tkazib yuboradi va tanlangan chiqish joyida shu kodga tegishli hisobot bo‘lsa, uni o‘chiradi.

Ataylab o‘zgartirilmagan iboralarni tegishli `_settings.json` faylidagi `excludes` ro‘yxatiga qo‘shing.

```json
{
  "excludes": ["Laravel"]
}
```

## Lokal kataloglarini boshqarish {#manage-locale-directories}

```bash
php src/Toolkit/bin/toolkit create-locale src/Library
php src/Toolkit/bin/toolkit delete-locale src/Library
```

`create-locale` barcha kanonik [lokal kodlari](./available-locales.md) uchun yetishmayotgan kataloglarni yaratadi. Yangi kataloglar dastlab bo‘sh bo‘ladi. `delete-locale` `locales/` ostida bevosita joylashgan va nomi shu ro‘yxatga kirmaydigan har bir katalogni o‘chiradi. Uni bajarishdan oldin maqsad katalogni tekshiring, ayniqsa unda lokal muqobil nomlari yoki maxsus kodlar bo‘lsa.

## Eskirgan lug‘at yozuvlarini olib tashlash {#remove-obsolete-dictionary-entries}

```bash
php src/Toolkit/bin/toolkit sync:library src
php src/Toolkit/bin/toolkit sync:package path/to/translation-pack
```

- `sync:library` `src/` ostida `laravel_lang.json` manifesti bor paketlardan manba iboralarni yig‘adi va `src/Library/locales/` lug‘atlarini qayta yozadi.
- `sync:package` bitta paketning `source/` katalogini o‘qiydi va `locales/` katalogidagi ishlatilmayotgan yozuvlarni olib tashlaydi. Bu tozalashdan keyin bo‘sh qolgan lug‘atlarni o‘chiradi.

Ikkala buyruq ham faol iboralarning mavjud tarjimalarini hamda `_settings.json` singari pastki chiziq bilan boshlanadigan fayllarni saqlaydi. Yangi iboralarning tarjimasini bevosita lug‘atga qo‘shing.

Argument berilmasa, `sync:library` ishchi nusxaning `src/` katalogidan, `sync:package` joriy katalogdan foydalanadi. Ikkalasi kanonik lokal kodi bor kataloglarni qayta ishlaydi.

Tozalash barcha yozuvlarni olib tashlasa, `sync:library` bo‘sh JSON obyektini yozadi va `_settings.json` faylini saqlaydi.

## Eski lug‘atlarni ko‘chirish {#migrate-legacy-dictionaries}

```bash
php src/Toolkit/bin/toolkit migrate-locales path/to/legacy-pack --target=path/to/new-pack/locales
```

Tarkibida `source/` va `locales/` kataloglari bo‘lgan eski paketni uzating. `--target` lokal quyi kataloglari yoziladigan katalogni belgilaydi. Bu parametr berilmasa, buyruq avtomatik ravishda manba paketining `locales/` katalogidan foydalanadi.

- `json.json` va `php.json` fayllaridagi yozuvlar `default.json` fayliga o‘tkaziladi. `json-inline.json` va `php-inline.json` fayllaridagi yozuvlar `inline.json` fayliga o‘tkaziladi.
- Eski JSON lug‘atlarida kalit sifatida manba iboralar ishlatilgan. PHP lug‘atlari uchun buyruq ichma-ich kalitlarni `source/` katalogidagi PHP fayllaridan olingan manba iboralar bilan almashtiradi.
- `_excludes.json` yozuvlari maqsad lokalning `_settings.json` faylidagi `excludes` ro‘yxatiga o‘tkaziladi.

Toolkit yozuvlarni maqsad lug‘atlari bilan birlashtiradi. Kalitlar to‘qnashsa, ko‘chirilgan tarjima ustun turadi. Ikkala eski format ham bitta iboraning tarjimasini bersa, PHP lug‘ati ustun turadi.

Buyruq `source/` katalogidagi fayllarni saqlaydi. Maqsad sifatida alohida katalog tanlanganida ham, buyruq muvaffaqiyatli ko‘chirilgan eski lug‘at va istisno fayllarini o‘chiradi. Ilova yoki plagin manifestidagi o‘zgarishlar haqida [yangilash qo‘llanmasiga](./upgrade.md) qarang.

`migrate-locales` lug‘atlarni almashtirishdan oldin kirish ma’lumotlarini tekshiradi va tayyorlaydi. Asl lug‘atlar yangi fayllar nashr etilgach o‘chiriladi.

Agar PHP manba fayllarida bir xil kalitga turli iboralar mos kelsa, `migrate-locales` kalit va ikkala faylning yo‘lini ko‘rsatib, fayllarni yozish yoki o‘chirishdan oldin to‘xtaydi. Bir xil ibora bilan bitta kalit bir nechta manba faylida takrorlanishi mumkin.

## ZIP arxividan manbalarni import qilish {#import-sources-from-a-zip-archive}

```bash
php src/Toolkit/bin/toolkit download \
  --url="$ARCHIVE_URL" \
  --sha256="$ARCHIVE_SHA256" \
  --directory=workbench/downloads/framework/12.x \
  --paths=src/Illuminate/Translation/lang/en \
  --only-copy
```

- `--directory` yakuniy maqsad manzilini belgilaydi. `--paths` ni arxiv ildiziga nisbatan kataloglar uchun bir necha marta uzatish mumkin.
- Tanlangan PHP va JSON fayllari katalog tuzilmasisiz, o‘z nomi bilan bevosita maqsad katalogiga nusxalanadi. PHP fayllari baytma-bayt nusxalanadi. Bir xil nomdagi JSON fayllari birlashtiriladi va kiruvchi qiymatlar ustun turadi.
- `--only-copy` berilmasa, Toolkit literal kalitli qo‘llab-quvvatlanadigan tarjima chaqiruvlarini qidiradi. Iboralarni topsa, maqsad katalogining ota katalogi nomida JSON manba faylini yozadi, masalan, yuqoridagi `framework.json`.
- Buyruq PHP’ning ZIP kengaytmasini talab qiladi. U nashr qilishdan oldin o‘zgarishlarni vaqtincha joyga tayyorlaydi va nashr muvaffaqiyatsiz bo‘lsa, oldingi maqsad katalogini tiklashga urinadi.

`--url` va `--directory` majburiy. `--paths` kataloglari ichki kataloglari bilan birga tekshiriladi. Faqat tarjima kalitlarini izlash uchun `--paths` ni tashlab keting. Kalitlarni paketga qo‘shishdan oldin tekshiring.

`ARCHIVE_URL` ga ishonchli arxiv manzilini, `ARCHIVE_SHA256` ga esa ishonchli manbadan olingan SHA-256 qiymatini kiriting. PHP fayllarini nusxalash uchun `--sha256` mos kelishi kerak. Yuklab olish va arxivni ochish hajmi cheklangan. Bir maqsadga importlar ketma-ket bajariladi.
