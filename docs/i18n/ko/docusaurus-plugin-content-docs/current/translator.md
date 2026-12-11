---
title: AI 텍스트 번역
description: Laravel AI SDK로 텍스트를 번역합니다.
---

```bash
composer require laravel-lang/translator
```

애플리케이션에 Laravel AI를 아직 설정하지 않았다면 구성 파일을 게시하고 기본 텍스트 제공업체와 인증 정보를 설정하세요. [Laravel AI 설정](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

원문과 함께 대상 언어 이름, 로캘 코드, `Locale` 또는 `LocaleData`를 전달합니다. 메서드는 문자열을 반환합니다. 애플리케이션에 설치되지 않은 로캘도 지정할 수 있습니다.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## 모델 자동 번역 {#automatic-model-translations}

Laravel AI를 설정한 후 `LOCALIZATION_AUTO_TRANSLATE=true`를 지정하세요. 모델을 생성하거나 수정하면 Models가 변경된 비어 있지 않은 텍스트를 제공업체로 보내고, 설치된 나머지 로캘의 번역을 저장합니다. 같은 저장 작업에서 직접 변경한 필드 값이 우선합니다. 여러 로캘이 바뀌면 현재 로캘, 대체 로캘, 텍스트가 있는 첫 번째 변경 로캘 순으로 원문을 선택합니다. 제공업체 오류가 발생하면 데이터베이스 저장이 롤백됩니다.

한 번의 저장에서 자동 번역을 건너뛰려면 `auto_translate`를 저장 옵션으로 전달합니다.

```php
$article->save(['auto_translate' => false]);
```
