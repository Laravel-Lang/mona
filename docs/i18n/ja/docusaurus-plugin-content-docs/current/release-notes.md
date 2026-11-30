---
title: リリースノート
description: Laravel-Lang のバージョン管理とプラットフォームの互換性について説明します。
---

## バージョン管理と互換性 {#versioning-and-compatibility}

Laravel-Lang はセマンティック バージョニングに従います。プラットフォームとの互換性をなくす変更を含め、互換性を破る変更はメジャーリリースで行います。公式パッケージは同じリリースバージョンを使用します。[セマンティック バージョニング](https://semver.org/)

Mona 20.x には PHP `^8.3` が必要です。Composer の依存関係の条件では、Laravel 12 または 13 と組み合わせてインストールできます。使用する Laravel のバージョンによっては、より新しい PHP が必要です。Common は依存パッケージを通じて `intl` 拡張機能と `json` 拡張機能も必要とします。

リリースタグと更新内容は [Mona のリリース](https://github.com/Laravel-Lang/mona/releases)を参照してください。

## サポートポリシー {#support-policy}

Laravel-Lang は、互換性のある Laravel バージョンを Laravel がメンテナンスしている間サポートします。セキュリティ修正のみが提供される期間も含まれます。これらの修正は Laravel-Lang のパッケージに影響することがあります。各バージョンのサポート終了日は、表の **Security Fixes Until** 列で確認できます。 [Laravel のサポートポリシー](https://laravel.com/framework/docs/releases#support-policy)

## パッケージの公開状況 {#package-availability}

Mona の `main` にプッシュすると、エクスポートワークフローが各パッケージの `main` ブランチを更新します。Mona のリリースを公開すると、そのタグを各パッケージのリポジトリにエクスポートします。

`20.x` をインストールまたはアップグレードする前に、必要な Composer パッケージのバージョンが Packagist にあることを確認してください。Mona のリリースと対応する Composer パッケージは公開時期が異なる場合があります。 [パッケージエクスポートの実行履歴](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
