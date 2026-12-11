---
title: ترجمهٔ متن با هوش مصنوعی
description: متن را با Laravel AI SDK ترجمه کنید.
---

```bash
composer require laravel-lang/translator
```

اگر Laravel AI را هنوز در برنامه تنظیم نکرده‌اید، فایل پیکربندی آن را منتشر و ارائه‌دهندهٔ پیش‌فرض متن و اطلاعات احراز هویت آن را تنظیم کنید. [پیکربندی Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

متن مبدأ و نام زبان مقصد، کد زبان، `Locale` یا `LocaleData` را بدهید. متد یک رشته برمی‌گرداند. می‌توانید زبانی را مشخص کنید که در برنامه نصب نشده است.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## ترجمهٔ خودکار مدل‌ها {#automatic-model-translations}

پس از راه‌اندازی Laravel AI، مقدار `LOCALIZATION_AUTO_TRANSLATE=true` را تنظیم کنید. هنگام ایجاد یا به‌روزرسانی مدل، Models متن تغییرکرده و غیرخالی را برای ارائه‌دهنده می‌فرستد و ترجمه‌ها را برای دیگر زبان‌های نصب‌شده ذخیره می‌کند. مقدارهایی که در همان ذخیره‌سازی برای همان فیلد تغییر داده‌اید اولویت دارند. اگر چند زبان تغییر کنند، ابتدا زبان فعلی، سپس زبان جایگزین و بعد نخستین زبان تغییرکردهٔ دارای متن به‌عنوان مبدأ انتخاب می‌شود. در صورت خطای ارائه‌دهنده، ذخیره در پایگاه داده بازگردانده می‌شود.

برای رد کردن ترجمهٔ خودکار در یک ذخیره‌سازی، `auto_translate` را به‌عنوان گزینهٔ ذخیره بدهید.

```php
$article->save(['auto_translate' => false]);
```
