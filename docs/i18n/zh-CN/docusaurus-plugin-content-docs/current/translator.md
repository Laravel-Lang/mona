---
title: AI 文本翻译
description: 使用 Laravel AI SDK 翻译文本。
---

```bash
composer require laravel-lang/translator
```

如果应用尚未配置 Laravel AI，请发布其配置文件，并设置默认文本提供商及其凭据。[Laravel AI 配置](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

传入原文以及目标语言名称、区域设置代码、`Locale` 或 `LocaleData`。方法返回字符串。目标语言可以不在应用已安装的区域设置中。

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## 自动翻译模型 {#automatic-model-translations}

配置 Laravel AI 后，设置 `LOCALIZATION_AUTO_TRANSLATE=true`。创建或更新模型时，Models 会将有改动的非空文本发给提供商，并保存其他已安装区域设置的译文。同次保存中手动修改的同一字段优先。若多个区域设置发生改动，依次使用当前区域设置、回退区域设置、首个有文本改动的区域设置作为来源。提供商发生错误时，数据库保存会回滚。

要在一次保存中跳过自动翻译，请将 `auto_translate` 作为保存选项传入。

```php
$article->save(['auto_translate' => false]);
```
