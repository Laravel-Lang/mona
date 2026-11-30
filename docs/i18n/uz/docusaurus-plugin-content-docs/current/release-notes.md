---
title: "Reliz qaydlari"
description: "Laravel-Lang versiyalash tartibi va platformalar bilan mosligi."
---

## Versiyalash va moslik {#versioning-and-compatibility}

Laravel-Lang semantik versiyalashga amal qiladi. Moslikni buzuvchi o‘zgarishlar, jumladan platforma bilan moslikni bekor qilish, yirik relizlarda amalga oshiriladi. Rasmiy paketlar bir xil versiya raqamiga ega. [Semantik versiyalash](https://semver.org/)

Mona 20.x PHP `^8.3` ni talab qiladi. Composer’dagi versiya cheklovlari paketlarni Laravel 12 yoki 13 bilan o‘rnatishga imkon beradi. Laravel versiyangiz yangiroq PHP versiyasini talab qilishi mumkin. Common o‘z bog‘liqliklari orqali `intl` va `json` kengaytmalarini ham talab qiladi.

Reliz teglari va tuzatish qaydlari [Mona relizlarida](https://github.com/Laravel-Lang/mona/releases) mavjud.

## Qo‘llab-quvvatlash siyosati {#support-policy}

Laravel-Lang Laravel’ning mos versiyalarini Laravel jamoasi ularni qo‘llab-quvvatlagan davr mobaynida, shu jumladan faqat xavfsizlik tuzatishlari chiqariladigan bosqichda ham qo‘llab-quvvatlaydi. Laravel’dagi xavfsizlik tuzatishlari Laravel-Lang paketlariga ta’sir qilishi mumkin. Har bir versiyani qo‘llab-quvvatlashning tugash sanasi **Security Fixes Until** ustunida ko‘rsatilgan. [Laravel qo‘llab-quvvatlash siyosati](https://laravel.com/framework/docs/releases#support-policy)

## Paketlarning mavjudligi {#package-availability}

Mona’ning `main` tarmog‘iga o‘zgarish yuborilganda eksport jarayoni paket repozitoriylaridagi `main` tarmoqlarini yangilaydi. Mona relizi e’lon qilinganda uning tegi paket repozitoriylariga eksport qilinadi.

`20.x` ni o‘rnatish yoki unga yangilashdan oldin kerakli Composer paketi versiyasi Packagist’da mavjudligini tekshiring. Mona relizi va unga mos Composer paketlari turli vaqtda e’lon qilinishi mumkin. [Paket eksporti ishlari](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
