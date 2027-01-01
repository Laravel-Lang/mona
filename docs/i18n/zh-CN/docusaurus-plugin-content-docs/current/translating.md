---
title: 在 Mona 中翻译文件
description: "了解如何根据 Laravel 键找到英文原文，并在 Mona 的共享词典中添加或修正译文。"
---

要修正 `validation.required` 等消息的译文，请在 [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) 中打开与[语言区域代码](./available-locales.md)对应的 JSON 词典。无论源文件是 PHP 还是 JSON，Mona 都使用**完整的英文原文**作为键。Laravel 应用中的 `lang/ar/validation.php` 文件就是根据这些译文生成的。

## 查找英文原文 {#find-the-english-phrase}

1. 在 `src/<Package>/source/` 中查找模板。如果要翻译 Laravel 或其官方包，请查看 [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json)，找到与你使用的版本对应的源文件。
2. 以 Laravel 13.x 的 `validation.required` 为例，打开 [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php)，查找 `required` 键。

```php
'required' => 'The :attribute field is required.',
```

完整复制 `The :attribute field is required.`，保留占位符和末尾的英文句点。如果源文件是 [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) 这样的 JSON 文件，直接使用英文原文即可，例如 `Login`。

## 编辑词典 {#edit-the-dictionary}

在 `src/Library/locales/<locale>/default.json` 中搜索英文原文。只修改译文。如果找不到该条目，请以原文为键添加一条记录。原文中如有拼写错误，请向上游项目报告。

以阿拉伯语为例，[`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) 中的标准验证消息包含字段名。这个词典取代了原来的 `php.json` 和 `json.json`。

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

如果消息不包含字段名，请在 [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json) 中使用**相同的键**。这种[翻译风格](./configure.md#translation-styles)的词典取代了 `php-inline.json` 和 `json-inline.json`。只在译文中省略 `:attribute`。

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

保留 `:other` 和 `:count` 等其他占位符，以及复数形式、分隔符和标记。测试会比较每个占位符的名称和出现次数，忽略字母大小写和出现顺序。

## 查找未翻译的字符串 {#find-untranslated-strings}

在「[翻译状态](./translation-status)」页面选择语言。每个分组的标题都是词典名。例如，`default` 下列出的短语应在 `default.json` 中翻译。报告会列出值仍与英文键相同的条目。要查找缺失的键或修正现有译文，请直接在词典中搜索原文。

如果有意让译文与英文原文保持一致，请将完整原文加入该语言区域的 `_settings.json` 文件中的 `excludes` 数组。例如，[阿拉伯语词典排除了 `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json)。该数组取代了原来的 `_excludes.json` 文件。

## 检查并提交更改 {#check-and-submit-your-changes}

对修改过的文件运行[本地词典检查](./contributing.md#run-local-checks)。向 [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) 仓库的 `main` 分支提交拉取请求。合并后，**Translation Status** 工作流会更新 `src/Library/statuses/` 中的报告。
