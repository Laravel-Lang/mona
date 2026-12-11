---
title: ترجمة النصوص بالذكاء الاصطناعي
description: ترجم النصوص باستخدام Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

إذا لم تكن قد أعددت Laravel AI في التطبيق، فانشر ملف الإعدادات وحدد مزود النصوص الافتراضي وبيانات اعتماده. [إعداد Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

مرّر النص الأصلي واللغة الهدف باسمها أو رمزها أو كقيمة `Locale` أو `LocaleData`. تُرجع الدالة نصًا، ويمكن اختيار لغة غير مثبّتة في التطبيق.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## الترجمة التلقائية للنماذج {#automatic-model-translations}

بعد إعداد Laravel AI، اضبط `LOCALIZATION_AUTO_TRANSLATE=true`. عند إنشاء نموذج أو تحديثه، يرسل Models النصوص المتغيرة وغير الفارغة إلى المزود ويحفظ الترجمات للغات المثبّتة الأخرى. تكون الأولوية للقيم التي تغيّرها للحقل نفسه ضمن عملية الحفظ. إذا تغيّرت عدة لغات، يُستخدم النص في اللغة الحالية، ثم اللغة الاحتياطية، ثم أول لغة متغيرة تحتوي على نص. يؤدي خطأ المزود إلى التراجع عن الحفظ في قاعدة البيانات.

لتخطي الترجمة التلقائية في عملية حفظ واحدة، مرّر `auto_translate` ضمن خيارات الحفظ.

```php
$article->save(['auto_translate' => false]);
```
