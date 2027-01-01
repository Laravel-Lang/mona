---
title: Mona でファイルを翻訳する
description: "Laravel のキーから英語の原文を特定し、Mona の共有辞書で訳文を追加・修正する方法を説明します。"
---

`validation.required` などのメッセージの訳を修正するには、[`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) で対象の[ロケールコード](./available-locales.md)に対応する JSON 辞書を開きます。Mona では PHP と JSON のどちらの翻訳でも、**英語の原文全体**をキーとして使います。Laravel アプリケーションの `lang/ar/validation.php` は、これらの訳文から生成されます。

## 英語の原文を探す {#find-the-english-phrase}

1. `src/<Package>/source/` でテンプレートを探します。Laravel 本体と公式パッケージについては、[`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) で対象のバージョンに対応する原文ファイルを確認します。
2. たとえば Laravel 13.x の `validation.required` なら、[`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) を開いて `required` を探します。

```php
'required' => 'The :attribute field is required.',
```

値の `The :attribute field is required.` を、プレースホルダーと末尾のピリオドも含めてそのままコピーします。[`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) などの JSON ファイルが翻訳元の場合は、`Login` のような英語の原文をそのまま使います。

## 辞書を編集する {#edit-the-dictionary}

`src/Library/locales/<locale>/default.json` で英語の原文を検索し、値の訳文だけを変更します。該当する項目がなければ、原文をそのままキーにして追加します。原文に誤字がある場合は、元のプロジェクトに報告してください。

たとえば、アラビア語の [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) にはフィールド名を含む標準のメッセージが入っています。この辞書は従来の `php.json` と `json.json` に相当します。

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

フィールド名を含まないメッセージには、[`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json) で**同じキー**を使います。この[翻訳スタイル](./configure.md#translation-styles)の辞書は、従来の `php-inline.json` と `json-inline.json` に相当します。`:attribute` は訳文からだけ省きます。

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

`:other` や `:count` などのほかのプレースホルダーと、複数形、区切り文字、マークアップは維持してください。テストでは、大文字と小文字の違いや出現順を問わず、各プレースホルダーの名前と出現回数を比較します。

## 未翻訳の文字列を探す {#find-untranslated-strings}

「[翻訳状況](./translation-status)」で言語を選択します。各見出しは辞書の名前です。たとえば、`default` の下にある文言は `default.json` で翻訳します。レポートには値が英語のキーと同じ項目が表示されます。キーの抜けを確認したり、既存の訳を修正したりするときは、辞書で原文を直接検索してください。

意図的に英語の原文と同じ訳にする場合は、そのロケールの `_settings.json` の `excludes` 配列に原文をそのまま追加します。たとえば、[アラビア語では `Nova` を除外しています](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json)。この配列が従来の `_excludes.json` に代わります。

## 変更を確認して提出する {#check-and-submit-your-changes}

変更したファイルに対して[辞書のチェックをローカルで実行](./contributing.md#run-local-checks)します。[Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) の `main` ブランチにプルリクエストを作成します。マージ後に **Translation Status** ワークフローが `src/Library/statuses/` のレポートを更新します。
