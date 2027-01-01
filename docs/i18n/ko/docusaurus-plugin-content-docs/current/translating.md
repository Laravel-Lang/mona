---
title: Mona에서 파일 번역하기
description: "Laravel 키로 영어 원문을 찾고 Mona 공용 사전에서 번역을 추가하거나 수정하는 방법을 알아봅니다."
---

`validation.required` 같은 메시지의 번역을 수정하려면 [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales)에서 해당 [로캘 코드](./available-locales.md)에 맞는 JSON 사전을 엽니다. Mona는 PHP와 JSON 번역 모두에서 **영어 원문 전체**를 키로 사용합니다. Laravel 애플리케이션의 `lang/ar/validation.php` 파일은 이 번역을 바탕으로 생성됩니다.

## 영어 원문 찾기 {#find-the-english-phrase}

1. `src/<Package>/source/` 디렉터리에서 템플릿을 찾습니다. Laravel과 공식 패키지는 [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) 파일에서 사용하는 버전에 맞는 소스 파일을 확인합니다.
2. 예를 들어 Laravel 13.x의 `validation.required` 메시지는 [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) 파일을 열고 `required` 키를 검색하면 찾을 수 있습니다.

```php
'required' => 'The :attribute field is required.',
```

자리표시자와 마지막 마침표까지 포함해 `The :attribute field is required.` 값을 그대로 복사합니다. [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) 같은 JSON 파일이 소스라면 `Login`처럼 영어 원문을 그대로 사용합니다.

## 사전 편집하기 {#edit-the-dictionary}

`src/Library/locales/<locale>/default.json`에서 영어 원문을 검색합니다. 번역된 값만 변경합니다. 항목이 없으면 원문을 그대로 키로 사용해 새 항목을 추가합니다. 원문의 오탈자는 해당 원문을 제공하는 프로젝트에 알려 주세요.

아랍어 사전 [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json)에는 필드 이름이 들어가는 기본 메시지가 있습니다. 이 사전은 기존의 `php.json` 및 `json.json`을 대체합니다.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

필드 이름을 쓰지 않는 메시지는 [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json)에서 **같은 키**를 사용합니다. 이 [번역 스타일](./configure.md#translation-styles)의 사전은 기존의 `php-inline.json` 및 `json-inline.json`을 대체합니다. `:attribute`는 번역된 값에서만 생략합니다.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

`:other`와 `:count` 등 나머지 자리표시자와 복수형, 구분 기호, 마크업은 그대로 유지합니다. 테스트는 대소문자와 순서에 관계없이 각 자리표시자의 이름과 등장 횟수를 비교합니다.

## 미번역 문자열 찾기 {#find-untranslated-strings}

[번역 상태](./translation-status) 페이지에서 언어를 선택합니다. 각 그룹의 제목은 사전 이름입니다. 예를 들어 `default` 아래의 문구는 `default.json`에서 번역합니다. 보고서에는 값이 여전히 영어 키와 같은 항목이 표시됩니다. 누락된 키를 찾거나 기존 번역을 수정하려면 사전에서 원문을 직접 검색합니다.

번역문을 의도적으로 영어 원문과 같게 두었다면 해당 로캘의 `_settings.json` 파일에 있는 `excludes` 배열에 원문을 그대로 추가합니다. 예를 들어 [아랍어 사전에서는 `Nova`를 제외합니다](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). 이 배열이 기존의 `_excludes.json` 파일을 대체합니다.

## 변경 사항 확인 및 제출하기 {#check-and-submit-your-changes}

수정한 파일에 대해 [로컬 사전 검사](./contributing.md#run-local-checks)를 실행합니다. [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) 저장소의 `main` 브랜치로 풀 리퀘스트를 엽니다. 병합 후 **Translation Status** 워크플로가 `src/Library/statuses/`의 보고서를 업데이트합니다.
