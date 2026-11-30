---
title: "ملاحظات الإصدار"
description: "ترقيم إصدارات Laravel-Lang وتوافق المنصات."
---

## ترقيم الإصدارات والتوافق {#versioning-and-compatibility}

يتبع Laravel-Lang الترقيم الدلالي للإصدارات. تندرج التغييرات غير المتوافقة، بما في ذلك إزالة التوافق مع إحدى المنصات، ضمن الإصدارات الرئيسية. تحمل الحزم الرسمية رقم الإصدار نفسه. [الترقيم الدلالي للإصدارات](https://semver.org/)

يتطلب Mona 20.x إصدار PHP `^8.3`، وتسمح متطلبات Composer بتثبيته مع Laravel 12 أو 13. قد يتطلب إصدار Laravel لديك إصدارًا أحدث من PHP. وتتطلب Common أيضًا امتدادي `intl` و`json` عبر تبعياتها.

تجد وسوم الإصدارات وملاحظات التصحيحات في [إصدارات Mona](https://github.com/Laravel-Lang/mona/releases).

## سياسة الدعم {#support-policy}

يدعم Laravel-Lang إصدارات Laravel المتوافقة معه طوال فترة صيانتها، بما في ذلك المرحلة التي يقتصر فيها دعم Laravel على إصلاحات الأمان. قد تؤثر هذه الإصلاحات في حزم Laravel-Lang. يبيّن عمود **Security Fixes Until** تاريخ انتهاء الدعم لكل إصدار. [سياسة دعم Laravel](https://laravel.com/framework/docs/releases#support-policy)

## توفر الحزم {#package-availability}

يحدّث سير عمل التصدير فرع `main` في مستودعات الحزم بعد الدفع إلى `main` في Mona. يؤدي نشر إصدار Mona إلى تصدير وسمه إلى مستودعات الحزم.

قبل تثبيت الإصدار `20.x` أو الترقية إليه، تحقّق من توفر إصدار حزمة Composer التي تحتاج إليها على Packagist. قد يتوفر إصدار Mona قبل حزم Composer المطابقة له. [تشغيل عمليات تصدير الحزم](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
