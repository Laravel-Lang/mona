---
title: 翻译工具包
description: 在 Mona 的本地检出副本中维护、迁移和导入翻译源文件及词典。
---

Toolkit 是维护翻译包的命令行工具。请先在本地 Mona 仓库安装根项目的 Composer 依赖，再运行此工具。要在 Laravel 应用中发布译文，请使用 [Artisan 命令](./translations.md)。

```bash
composer install
php src/Toolkit/bin/toolkit list
php src/Toolkit/bin/toolkit migrate-locales --help
```

独立的 Toolkit 接受显式指定的 Mona 工作副本之外的路径。

## 检查翻译状态 {#check-translation-status}

```bash
php src/Toolkit/bin/toolkit status src/Library
```

默认情况下，该命令在项目内写入 `locales/<locale>/_status.json`。报告会列出译文与源短语相同的条目，并按风格分组。命令会合并 `locales/_settings.json` 和 `locales/<locale>/_settings.json` 中的排除项，并删除空报告。要找出词典完全没有收录的短语，请将词典与翻译包的源文件对照。

传入 `--output-dir` 可将 `<locale>.json` 报告写入单独的目录。命令以当前工作目录为基准解析相对路径，并在有报告需要写入时创建目标目录。

```bash
php src/Toolkit/bin/toolkit status src/Library --output-dir=src/Library/statuses
```

两种输出方式都会跳过语言区域代码恰好为 `en` 的报告，并删除所选输出位置已有的对应报告。

对于有意保留原文的短语，将其加入对应 `_settings.json` 文件的 `excludes`。

```json
{
  "excludes": ["Laravel"]
}
```

## 管理语言区域目录 {#manage-locale-directories}

```bash
php src/Toolkit/bin/toolkit create-locale src/Library
php src/Toolkit/bin/toolkit delete-locale src/Library
```

`create-locale` 会为所有规范[语言区域代码](./available-locales.md)创建缺失的目录，新目录初始为空。`delete-locale` 会删除 `locales/` 下名称未列在该清单中的各个直接子目录。运行前请核对目标，尤其是其中含有语言区域别名或自定义代码时。

## 移除过时的词典条目 {#remove-obsolete-dictionary-entries}

```bash
php src/Toolkit/bin/toolkit sync:library src
php src/Toolkit/bin/toolkit sync:package path/to/translation-pack
```

- `sync:library` 收集 `src/` 下含有 `laravel_lang.json` 清单的包中的源短语，并重写 `src/Library/locales/` 中的词典。
- `sync:package` 读取一个翻译包的 `source/` 目录，清理其 `locales/` 目录中未使用的条目，并删除清理后变空的词典。

这两个命令都保留仍在使用的短语的现有译文，以及 `_settings.json` 等以下划线开头的文件。要添加新短语的译文，请直接修改词典。

省略参数时，`sync:library` 使用检出目录的 `src/`，`sync:package` 使用当前工作目录。两者都只处理以规范语言区域代码命名的目录。

如果清理移除了所有条目，`sync:library` 会写入空 JSON 对象并保留 `_settings.json`。

## 迁移旧版词典 {#migrate-legacy-dictionaries}

```bash
php src/Toolkit/bin/toolkit migrate-locales path/to/legacy-pack --target=path/to/new-pack/locales
```

传入包含 `source/` 和 `locales/` 的旧版翻译包。用 `--target` 指定存放各语言区域子目录的目录。省略该选项时，命令会将结果写入旧版项目的 `locales/` 目录。

- `json.json` 和 `json-inline.json` 分别迁移到 `default.json` 和 `inline.json`，沿用原有的源短语作为键。
- `php.json` 和 `php-inline.json` 分别迁移到 `default.json` 和 `inline.json`。命令根据 `source/` 中的 PHP 文件，把嵌套键映射为对应的源短语。
- `_excludes.json` 中的条目会移到目标语言区域的 `_settings.json` 文件的 `excludes` 下。

Toolkit 将迁移内容合并到目标词典。如果键冲突，以迁移的译文为准。如果旧版的两种格式都包含同一短语的译文，以 PHP 词典为准。

Toolkit 会保留 `source/` 中的源文件，并删除已成功迁移的旧版词典和排除列表文件，即使指定了单独的目标目录。应用或插件清单的修改请参阅[升级指南](./upgrade.md)。

`migrate-locales` 会在替换词典前检查输入并准备结果，发布新词典后才删除原文件。

如果 PHP 源文件为同一个键指定了不同的源短语，`migrate-locales` 会报告该键和两个文件的路径，并在写入或删除任何文件前停止。多个源文件可以为同一个键指定相同的短语。

## 从 ZIP 压缩包导入源文件 {#import-sources-from-a-zip-archive}

```bash
php src/Toolkit/bin/toolkit download \
  --url="$ARCHIVE_URL" \
  --sha256="$ARCHIVE_SHA256" \
  --directory=workbench/downloads/framework/12.x \
  --paths=src/Illuminate/Translation/lang/en \
  --only-copy
```

- `--directory` 设置最终目标目录。可以重复使用 `--paths`，指定相对于压缩包根目录的多个目录。
- 所选的 PHP 文件和 JSON 文件按文件名复制到目标目录。PHP 文件按原始字节复制。同名 JSON 文件将合并，以导入的值为准。
- 若未指定 `--only-copy`，Toolkit 会扫描使用字符串字面量作键的受支持的翻译调用。如果找到短语，会生成以目标目录的上一级目录命名的 JSON 源文件，例如上例中的 `framework.json`。
- 命令需要 PHP ZIP 扩展。它会先暂存更改，再发布文件。如果发布失败，会尝试恢复此前的目标目录。

`--url` 和 `--directory` 为必填选项。`--paths` 中指定的目录会递归扫描。仅查找翻译键时可省略 `--paths`。将找到的键加入翻译包前，请先检查。

将 `ARCHIVE_URL` 设为可信压缩包的 URL，并将 `ARCHIVE_SHA256` 设为从可信来源取得的预期 SHA-256。只有 `--sha256` 校验通过才会复制 PHP 文件。下载和解压均有大小限制，导入到同一目标目录的操作按顺序进行。
