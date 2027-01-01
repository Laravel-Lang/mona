---
title: ترجمة الملفات في Mona
description: "تعرّف على طريقة العثور على العبارة الإنجليزية المقابلة لمفتاح Laravel وإضافة ترجمتها أو تصحيحها في قواميس Mona المشتركة."
---

لتصحيح ترجمة رسالة مثل `validation.required`، افتح قاموس JSON الخاص بـ[رمز الإعداد المحلي](./available-locales.md) المطلوب في [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales). تستخدم Mona **العبارة الإنجليزية كاملةً** مفتاحًا لترجمة ملفات PHP وJSON. ومن هذه الترجمات تُنشئ ملف `lang/ar/validation.php` في تطبيق Laravel.

## العثور على العبارة الإنجليزية {#find-the-english-phrase}

1. ابحث عن القالب في `src/<Package>/source/`. لمعرفة الملف الذي يوافق إصدار Laravel أو إحدى حزمه الرسمية، راجع [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json).
2. للعثور على `validation.required` في Laravel 13.x، افتح [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) وابحث عن المفتاح `required`.

```php
'required' => 'The :attribute field is required.',
```

انسخ القيمة `The :attribute field is required.` كما هي، بما في ذلك العنصر النائب والنقطة الأخيرة. إذا كان المصدر ملف JSON مثل [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json)، فاستخدم العبارة الإنجليزية مباشرةً، مثل `Login`.

## تعديل القاموس {#edit-the-dictionary}

ابحث عن العبارة الإنجليزية في `src/Library/locales/<locale>/default.json`. عدّل الترجمة فقط. إذا لم تجد العبارة، فأضف مدخلًا جديدًا مفتاحه العبارة نفسها دون تغيير. أبلغ أصحاب المشروع الأصلي بأي خطأ إملائي في النص الإنجليزي.

في القاموس العربي [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) تجد رسالة التحقق العادية التي تذكر اسم الحقل. يحلّ هذا القاموس محل الملفين القديمين `php.json` و`json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

لترجمة الرسالة دون ذكر اسم الحقل، استخدم **المفتاح نفسه** في [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). يحلّ قاموس [أسلوب الترجمة هذا](./configure.md#translation-styles) محل `php-inline.json` و`json-inline.json`. احذف `:attribute` من الترجمة وحدها.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

حافظ على سائر العناصر النائبة مثل `:other` و`:count`، وعلى صيغ الجمع والفواصل والوسوم. تقارن الاختبارات أسماء العناصر النائبة وعدد مرات ظهور كل منها دون مراعاة حالة الأحرف أو ترتيبها.

## العثور على النصوص غير المترجمة {#find-untranslated-strings}

اختر لغتك في صفحة [حالة الترجمة](./translation-status). يحدّد عنوان كل مجموعة اسم القاموس. مثلًا، ترجم العبارات الواردة تحت `default` في ملف `default.json`. يعرض التقرير المدخلات التي ما زالت قيمها مطابقة لمفاتيحها الإنجليزية. للعثور على مفتاح مفقود أو تصحيح ترجمة موجودة، ابحث عن العبارة في القاموس مباشرةً.

إذا أبقيت الترجمة مطابقة للنص الإنجليزي عن قصد، فأضف العبارة بحذافيرها إلى المصفوفة `excludes` في ملف `_settings.json` للإعداد المحلي. مثلًا، [يستثني القاموس العربي `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). تحلّ هذه المصفوفة محل الملف القديم `_excludes.json`.

## فحص التغييرات وإرسالها {#check-and-submit-your-changes}

شغّل [فحوصات القواميس المحلية](./contributing.md#run-local-checks) على الملفات التي عدّلتها. افتح طلب سحب إلى الفرع `main` في مستودع [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). بعد الدمج، يُحدّث سير العمل **Translation Status** التقارير في `src/Library/statuses/`.
