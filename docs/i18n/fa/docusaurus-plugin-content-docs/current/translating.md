---
title: ترجمهٔ فایل‌ها در Mona
description: "روش پیدا کردن عبارت انگلیسی متناظر با کلید Laravel و افزودن یا اصلاح ترجمهٔ آن در واژه‌نامه‌های مشترک Mona را بیاموزید."
---

برای اصلاح ترجمهٔ پیامی مانند `validation.required`، واژه‌نامهٔ JSON مربوط به [کد زبان منطقه‌ای](./available-locales.md) خود را در [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) باز کنید. در Mona، کلید ترجمه‌های PHP و JSON **عبارت کامل انگلیسی** است. فایل `lang/ar/validation.php` در برنامهٔ Laravel از روی همین ترجمه‌ها ساخته می‌شود.

## پیدا کردن عبارت انگلیسی {#find-the-english-phrase}

1. الگوی مورد نظر را در `src/<Package>/source/` پیدا کنید. برای Laravel و بسته‌های رسمی آن، در [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) ببینید کدام فایل منبع با نسخهٔ شما مطابقت دارد.
2. برای یافتن `validation.required` در Laravel 13.x، فایل [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) را باز کنید و کلید `required` را جست‌وجو کنید.

```php
'required' => 'The :attribute field is required.',
```

مقدار `The :attribute field is required.` را عیناً، همراه با جای‌نگهدار و نقطهٔ پایانی، کپی کنید. اگر منبع یک فایل JSON مانند [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) است، مستقیماً از عبارت انگلیسی، مثلاً `Login`، استفاده کنید.

## ویرایش واژه‌نامه {#edit-the-dictionary}

عبارت انگلیسی را در `src/Library/locales/<locale>/default.json` جست‌وجو کنید. فقط مقدار ترجمه را تغییر دهید. اگر عبارت وجود ندارد، مدخلی با همان عبارت به‌عنوان کلید اضافه کنید. غلط‌های املایی متن اصلی را به پروژهٔ مبدأ گزارش دهید.

در واژه‌نامهٔ عربی [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) پیام استاندارد شامل نام فیلد است. این واژه‌نامه جایگزین فایل‌های قدیمی `php.json` و `json.json` شده است.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

برای پیامی که نام فیلد را ذکر نمی‌کند، در [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json) از **همان کلید** استفاده کنید. واژه‌نامهٔ این [سبک ترجمه](./configure.md#translation-styles) جایگزین `php-inline.json` و `json-inline.json` شده است. `:attribute` را فقط از مقدار ترجمه حذف کنید.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

سایر جای‌نگهدارها مانند `:other` و `:count`، صورت‌های جمع، جداکننده‌ها و نشانه‌گذاری را حفظ کنید. آزمون‌ها نام و تعداد تکرار هر جای‌نگهدار را بدون توجه به ترتیب یا بزرگی و کوچکی حروف مقایسه می‌کنند.

## یافتن رشته‌های ترجمه‌نشده {#find-untranslated-strings}

زبان خود را در صفحهٔ [وضعیت ترجمه‌ها](./translation-status) انتخاب کنید. عنوان هر گروه نام یک واژه‌نامه است. مثلاً عبارت‌های زیر عنوان `default` را در `default.json` ترجمه کنید. گزارش، مدخل‌هایی را نشان می‌دهد که مقدارشان همچنان با کلید انگلیسی یکسان است. برای یافتن کلیدهای جاافتاده یا اصلاح ترجمه‌های موجود، عبارت را مستقیماً در واژه‌نامه جست‌وجو کنید.

اگر ترجمه عمداً با متن انگلیسی یکسان است، عین عبارت را به آرایهٔ `excludes` در فایل `_settings.json` همان زبان منطقه‌ای اضافه کنید. برای نمونه، [در واژه‌نامهٔ عربی `Nova` مستثنا شده است](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). این آرایه جایگزین فایل قدیمی `_excludes.json` شده است.

## بررسی و ارسال تغییرات {#check-and-submit-your-changes}

[بررسی‌های محلی واژه‌نامه‌ها](./contributing.md#run-local-checks) را روی فایل‌هایی که تغییر داده‌اید اجرا کنید. در مخزن [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) درخواست ادغام برای شاخهٔ `main` باز کنید. پس از ادغام، گردش کار **Translation Status** گزارش‌های `src/Library/statuses/` را به‌روز می‌کند.
