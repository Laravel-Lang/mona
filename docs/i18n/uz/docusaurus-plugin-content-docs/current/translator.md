---
title: Matnni sun’iy intellekt yordamida tarjima qilish
description: Matnni Laravel AI SDK yordamida tarjima qiling.
---

```bash
composer require laravel-lang/translator
```

Agar dasturda Laravel AI hali sozlanmagan bo‘lsa, konfiguratsiya faylini nashr qiling va standart matn provayderi hamda uning kirish ma’lumotlarini belgilang. [Laravel AI sozlamalari](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Asl matn bilan birga maqsad tilining nomini, lokal kodini, `Locale` yoki `LocaleData` qiymatini uzating. Metod satr qaytaradi. Maqsad tili dasturda o‘rnatilgan lokallar qatorida bo‘lmasligi mumkin.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Modellarni avtomatik tarjima qilish {#automatic-model-translations}

Laravel AI sozlangach, `LOCALIZATION_AUTO_TRANSLATE=true` ni belgilang. Model yaratilganda yoki yangilanganda Models o‘zgargan bo‘sh bo‘lmagan matnni provayderga yuboradi va boshqa o‘rnatilgan lokallar uchun tarjimalarni saqlaydi. Shu saqlashda ayni maydonga qo‘lda kiritilgan o‘zgarishlar ustun turadi. Bir nechta lokal o‘zgarsa, Models joriy lokalni, keyin zaxira lokalni, so‘ng matni bor birinchi o‘zgargan lokalni tanlaydi. Provayder xatosi ma’lumotlar bazasidagi saqlashni bekor qiladi.

Bir marta saqlashda avtomatik tarjimani o‘tkazib yuborish uchun `auto_translate` parametrini uzating.

```php
$article->save(['auto_translate' => false]);
```
