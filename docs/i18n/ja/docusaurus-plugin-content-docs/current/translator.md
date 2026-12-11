---
title: AI テキスト翻訳
description: Laravel AI SDK でテキストを翻訳します。
---

```bash
composer require laravel-lang/translator
```

アプリケーションで Laravel AI をまだ設定していない場合は、設定ファイルを公開し、既定のテキストプロバイダーと認証情報を設定してください。[Laravel AI の設定](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

原文と、対象言語の名前、ロケールコード、`Locale`、`LocaleData` のいずれかを渡します。メソッドは文字列を返します。アプリケーションにインストールされていないロケールも指定できます。

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## モデルの自動翻訳 {#automatic-model-translations}

Laravel AI の設定後に `LOCALIZATION_AUTO_TRANSLATE=true` を指定します。モデルの作成・更新時に、Models は変更された空でないテキストをプロバイダーに送信し、インストール済みの他のロケール向けの翻訳を保存します。同じ保存操作で変更したフィールドの値が優先されます。複数のロケールに変更がある場合、現在のロケール、フォールバックロケール、テキストを含む最初の変更ロケールの順で原文を選びます。プロバイダーでエラーが発生した場合、データベースへの保存はロールバックされます。

一度の保存で自動翻訳をスキップするには、保存オプションとして `auto_translate` を渡します。

```php
$article->save(['auto_translate' => false]);
```
