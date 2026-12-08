---
title: 翻訳の管理
description: Mona の Publisher を使い、アプリケーションと依存パッケージの翻訳を追加、更新、削除します。
---

Publisher は公式翻訳パックに含まれています。Artisan コマンドは PHP および JSON の翻訳をアプリケーションの言語ディレクトリ（通常は `lang/`）に書き込みます。パッケージ固有のファイルは `lang/vendor/` 以下に書き込まれる場合もあります。

Artisan コマンドはアプリケーションのルートで実行してください。翻訳ディレクトリは `lang_path()` で確認できます。

プロジェクト内にあるモジュール独自の翻訳ディレクトリに公開するには、Artisan を実行する Laravel アプリケーションで `useLangPath()` を使ってそのディレクトリを指定します。そのディレクトリから翻訳を読み込むには、モジュールの名前空間を登録します。

Mona が Laravel で行うファイル操作は、`base_path()` が示す実際のディレクトリ内に限られます。アプリケーションと登録済みモジュールの翻訳ディレクトリ、および Composer のソースは、実体をプロジェクト内に配置してください。Publisher のロックは `storage_path('app/framework')` にあります。

既存の `bootstrap/app.php` で、`create()` の戻り値を `$app` に代入します。その値を返す前に、Laravel の既定のファイルローダーが読み込む PHP と JSON の翻訳パスの検査を有効にします。検査では、シンボリックリンクと Windows のジャンクションも解決します。

```php
\LaravelLang\Filesystem\TranslationLoader::protect($app);

return $app;
```

Laravel の翻訳サービスと Mona の JSON フォールバックのどちらを使う場合も、この設定を行います。既定のファイルローダーでは、`__()`、`Lang`、および `translation.loader` の直接使用が検査の対象になります。

PHP はアプリケーションプロセスの権限で翻訳ファイルを実行します。信頼できる PHP 翻訳ファイルを使い、デプロイ環境でプロセスを分離してください。独自の翻訳ローダーでは、ファイルへのアクセスを個別に制御してください。

## ロケールを追加する {#add-locales}

1 つ以上の[ロケールコード](./available-locales.md)をスペースで区切って指定します。入力には設定済みのエイリアスも使用でき、生成されるファイルには正規コードが使われます。

```bash
php artisan lang:add fr de_CH
```

このコマンドはロケール用ディレクトリを作成し、アプリケーションの現在のロケールとフォールバックロケールを含む**インストール済みのすべてのロケール**を更新します。引数がなければ、対応するすべてのロケールをインストールするかどうかを確認します。自動化ではコードを明示してください。

不明なロケールコードを渡すと、ディレクトリを作成する前にコマンドが失敗します。

## 翻訳を更新する {#update-translations}

```bash
php artisan lang:update
```

`lang:update` はインストール済みのすべてのロケールを更新します。ロケールコードを引数に取ることはできません。

Publisher は、アプリケーションの現在のロケールとフォールバックロケール、言語ディレクトリ直下のファイルまたはディレクトリ、および `lang/vendor/<package>/` 以下の JSON ファイルからロケールを検出します。依存パッケージの PHP 翻訳ディレクトリがあるだけでは、インストール済みとは見なされません。そのロケールを `lang:add` に指定して、アプリケーションの言語ディレクトリを作成してください。

翻訳パックは[プラグインマニフェスト](./plugins.md)で、対応するパッケージとバージョン、出力先ファイルを宣言します。Publisher は共有辞書とパッケージ辞書を組み合わせ、翻訳を各出力先ファイルにマージします。無関係なキーは保持し、数値キーを含め、一致するキーは置き換えます。ソースで PHP キーの値が文字列から配列に、または配列から文字列に変わった場合、Publisher は既存の値全体を置き換えます。辞書に文言がなければ原文を書き込みます。独自の上書きは別の翻訳ファイルに保存するか、自分で管理する生成先を[除外](./configure.md#skip-files-and-force-integrations)してください。

入れ子の JSON オブジェクトを更新するとき、Publisher は更新に含まれないプロパティを保持します。たとえば、`menu` 内の `open` を更新しても、独自の `tooltip` はそのまま残ります。

生成される PHP 翻訳ファイルでは、Publisher は `'404'` のような数値キーも含め、すべてのキーを明示的に文字列として書き出します。PHP はファイルを読み込むと、`'404'` のようなキーを整数の `404` に変換します。空でない入れ子の PHP 配列では、各要素が個別の行に書き出されます。JSON 翻訳辞書は、連番の数値キーを持つ場合も含め、どの階層でも文字列キーを持つオブジェクトとして書き出されます。

アプリケーションの `validation.php` では、トップレベルに `custom` や `attributes` があれば、Publisher はそれらをこの順でファイルの末尾に配置します。その他のトップレベルのキーはアルファベット順に並びます。

アプリケーションやパッケージの `validation.php` を公開または更新するとき、Laravel のサンプル項目 `custom.attribute-name.rule-name` の値が `custom-message` なら、Publisher はその項目を削除します。ほかのカスタムメッセージは保持され、サンプルを削除した結果 `custom` が空になった場合は、そのキーも省略されます。

Composer の依存関係や[公開設定](./configure.md)を変更した後は、`lang:update` を実行して生成された差分を確認します。

チェックアウト直後は、翻訳を公開する前に `composer install` を実行してください。生成したファイルをアプリケーションと一緒にデプロイするか、翻訳ディレクトリが書き込み可能な状態でデプロイ時に生成します。ファイルがない場合は、必要なロケールコードを指定して `php artisan lang:add fr de_CH --no-interaction` を実行します。既存のファイルは `php artisan lang:update --no-interaction` で更新します。

Publisher は原文の読み込みや翻訳の書き込みの前に、マニフェストのパスを検証します。パッケージの `source/` ディレクトリとアプリケーションの言語ディレクトリ内のパスを指定してください。公開に失敗した場合はエラーを報告し、既存の翻訳ファイルを保持します。

## ロケールを削除する {#remove-locales}

```bash
php artisan lang:rm de_CH
```

正規コードまたは設定済みのエイリアスを渡せます。

このコマンドは言語ディレクトリのルートと直下の各 `lang/vendor/<package>/` ディレクトリから、正規コードに対応するディレクトリと JSON ファイルを削除します。そこに含まれる独自ファイルも削除されます。現在のロケールとフォールバックロケールは保護されます。引数を省略すると保護されていないロケールをすべて削除するかどうかを確認し、既定では削除しません。ロケールディレクトリのリンク先がプロジェクト内であれば、コマンドはリンクを削除します。プロジェクト外を指すリンクがある場合は、ファイルを削除する前にコマンドがエラーで終了します。

コマンドはロケールごとに `DONE`、`PROTECTED`、`INVALID`、`SKIP`、`FAILED` のいずれかを報告します。削除を試みた後もファイルやディレクトリが残っている場合は、そのパスを表示し、失敗を示す終了コードを返します。`PROTECTED`、`INVALID`、`SKIP` でも成功を示す終了コードが返るため、ロケールごとの結果を確認してください。

## Artisan コマンドを確認する {#find-the-artisan-commands}

`php artisan help lang:add` を実行してコマンドの登録を確認します。コマンドが表示されない場合は、`composer show laravel-lang/publisher` でパッケージのインストールを確認し、`php artisan package:discover` を実行します。Config と Publisher の自動検出を無効にしている場合は、`LaravelLang\Config\LangConfigServiceProvider::class` と `LaravelLang\Publisher\LangPublisherServiceProvider::class` を `bootstrap/providers.php` に登録します。

## JSON フォールバック {#json-fallback}

JSON にキーが見つからない場合、`laravel-lang/json-fallback` は PHP の翻訳を探す前にフォールバックロケールの JSON を検索します。このパッケージは Common に含まれます。個別にインストールするには `composer require laravel-lang/json-fallback` を実行してください。

`bootstrap/providers.php` のアプリケーションプロバイダーに `LaravelLang\JsonFallback\LangJsonFallbackServiceProvider::class` を追加します。`Illuminate\Translation\TranslationServiceProvider` を明示的に登録している場合は、そのエントリを Mona のプロバイダーに置き換えます。[Laravel のプロバイダー登録](https://laravel.com/docs/13.x/providers#registering-providers)

現在のロケールがフランス語で、フォールバックが英語の場合、`lang/fr.json` にないキーの値を `lang/en.json` から取得できます。

指定したロケールのみに検索を限定するには、`Illuminate\Support\Facades\Lang` ファサードで `Lang::get($key, fallback: false)` を呼び出します。

`trans_choice()` がフォールバックロケールの JSON で翻訳を見つけた場合、そのロケールの規則に従って複数形を選びます。
