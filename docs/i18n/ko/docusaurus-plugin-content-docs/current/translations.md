---
title: 번역 관리
description: Mona Publisher로 애플리케이션과 벤더의 번역을 추가, 갱신 및 제거합니다.
---

Publisher는 공식 번역 팩에 포함됩니다. Publisher의 Artisan 명령은 보통 `lang/`인 애플리케이션 언어 디렉터리에 PHP 및 JSON 번역을 기록합니다. 패키지별 파일은 `lang/vendor/` 아래에 기록할 수도 있습니다.

Artisan 명령은 애플리케이션의 루트에서 실행하세요. 번역 디렉터리는 `lang_path()`로 확인할 수 있습니다.

프로젝트 내 모듈의 자체 번역 디렉터리에 게시하려면 Artisan을 실행하는 Laravel 애플리케이션에서 `useLangPath()`로 해당 디렉터리를 선택하세요. 그 디렉터리에서 번역을 읽으려면 모듈의 네임스페이스를 등록하세요.

Mona의 Laravel 파일 작업은 `base_path()`가 가리키는 실제 디렉터리 안에서만 이루어집니다. 애플리케이션과 등록된 모듈의 번역 디렉터리 및 Composer 소스는 실제로 프로젝트 안에 있어야 합니다. Publisher는 잠금 파일을 `storage_path('app/framework')`에 보관합니다.

기존 `bootstrap/app.php`에서 `create()`의 반환값을 `$app`에 할당하세요. 이 값을 반환하기 전에 Laravel의 기본 파일 로더가 읽는 PHP 및 JSON 번역 경로에 대한 검사를 활성화하세요. 검사 시 심볼릭 링크와 Windows 정션의 실제 경로를 확인합니다.

```php
\LaravelLang\Filesystem\TranslationLoader::protect($app);

return $app;
```

Laravel 번역 서비스를 사용하든 Mona의 JSON 대체 번역을 사용하든 이 설정을 적용하세요. 기본 파일 로더에서는 `__()`, `Lang`, `translation.loader`의 직접 사용에 검사가 적용됩니다.

PHP는 애플리케이션 프로세스의 권한으로 번역 파일을 실행합니다. 신뢰할 수 있는 PHP 번역 파일을 사용하고 배포 환경에서 프로세스 격리를 설정하세요. 사용자 정의 번역 로더는 자체 파일 접근 정책을 적용해야 합니다.

## 로캘 추가하기 {#add-locales}

하나 이상의 [로캘 코드](./available-locales.md)를 공백으로 구분해 전달합니다. 입력으로 설정된 별칭을 사용할 수 있으며, 생성 파일에는 표준 코드를 사용합니다.

```bash
php artisan lang:add fr de_CH
```

이 명령은 로캘 디렉터리를 만든 다음 애플리케이션의 현재 로캘과 대체 로캘을 포함해 **설치된 모든 로캘**을 갱신합니다. 인수가 없으면 지원 로캘 전체를 설치할지 묻습니다. 자동화에서는 코드를 명시하세요.

알 수 없는 로캘 코드를 전달하면 디렉터리를 만들기 전에 명령이 실패합니다.

## 번역 갱신하기 {#update-translations}

```bash
php artisan lang:update
```

`lang:update`는 설치된 로캘을 모두 갱신하며 로캘 코드를 인수로 받지 않습니다.

Publisher는 애플리케이션의 현재 및 대체 로캘, 언어 디렉터리 루트의 파일이나 디렉터리, `lang/vendor/<package>/`의 JSON 파일에서 로캘을 찾습니다. 벤더의 PHP 번역 디렉터리만으로는 설치된 로캘로 인식하지 않습니다. 해당 로캘에 `lang:add`를 실행하여 애플리케이션 디렉터리를 생성하세요.

번역 팩은 [플러그인 매니페스트](./plugins.md)에서 지원 패키지, 버전, 대상 파일을 선언합니다. Publisher는 공용 사전과 패키지 사전을 결합한 뒤 각 대상 파일에 번역을 병합합니다. 관계없는 키는 보존하고 숫자 키를 포함해 일치하는 키를 교체합니다. 원본에서 PHP 키의 값이 문자열에서 배열로 바뀌거나 그 반대로 바뀌면 Publisher는 기존 값 전체를 교체합니다. 사전에 문구가 없으면 원문을 기록합니다. 직접 관리하는 재정의는 별도의 번역 파일에 두거나, 직접 유지하는 생성 대상을 [제외](./configure.md#skip-files-and-force-integrations)하세요.

Publisher는 중첩된 JSON 객체를 갱신할 때 갱신 내용에 없는 속성을 유지합니다. 예를 들어 `menu` 안의 `open`을 갱신해도 사용자 지정 `tooltip`은 그대로 유지됩니다.

Publisher는 생성한 PHP 번역 파일에서 `'404'` 같은 숫자 키를 포함한 모든 키를 문자열로 명시합니다. PHP는 파일을 읽을 때 `'404'` 같은 키를 정수 키 `404`로 변환합니다. 비어 있지 않은 중첩 PHP 배열은 각 항목을 한 줄씩 작성합니다. JSON 번역 사전은 연속된 숫자 키를 사용하는 경우에도 모든 깊이에서 문자열 키를 가진 객체로 기록합니다.

애플리케이션의 `validation.php` 파일에 최상위 키인 `custom`과 `attributes`가 있으면 Publisher는 해당 키를 이 순서대로 파일 끝에 배치합니다. 나머지 최상위 키는 알파벳순으로 정렬합니다.

애플리케이션과 패키지의 `validation.php` 파일을 게시하거나 업데이트할 때, Laravel 예제 항목 `custom.attribute-name.rule-name`의 값이 `custom-message`이면 Publisher는 해당 항목을 제거합니다. 다른 사용자 정의 메시지는 유지하며, 예제를 제거한 뒤 `custom`이 비어 있으면 이 키도 생략합니다.

Composer 의존성이나 [게시 설정](./configure.md)을 바꾼 뒤에는 `lang:update`를 실행합니다. 생성된 변경 사항을 검토하세요.

프로젝트를 새로 체크아웃했다면 번역을 게시하기 전에 `composer install`을 실행하세요. 생성한 파일을 애플리케이션과 함께 배포하거나 번역 디렉터리에 쓰기 권한이 있을 때 배포 중에 생성하세요. 파일이 없으면 필요한 코드로 `php artisan lang:add fr de_CH --no-interaction`을 실행하세요. 기존 파일은 `php artisan lang:update --no-interaction`으로 갱신하세요.

Publisher는 소스를 읽거나 번역을 쓰기 전에 매니페스트의 경로를 확인합니다. 패키지의 `source/` 디렉터리와 애플리케이션의 언어 디렉터리 안에 있는 경로를 사용하세요. 게시에 실패하면 오류를 보고하고 이전 번역 파일을 유지합니다.

## 로캘 제거하기 {#remove-locales}

```bash
php artisan lang:rm de_CH
```

표준 코드 또는 설정한 별칭을 전달할 수 있습니다.

이 명령은 언어 디렉터리 루트와 `lang/vendor/<package>/` 각 디렉터리에서 표준 로캘 디렉터리와 JSON 파일 및 그 안의 사용자 파일을 삭제합니다. 현재 로캘과 대체 로캘은 보호됩니다. 인수를 생략하면 보호되지 않는 로캘을 모두 지울지 묻고 기본 응답은 아니요입니다. 로캘 디렉터리의 링크가 프로젝트 내부를 가리키면 명령은 링크를 제거합니다. 프로젝트 외부를 가리키는 링크가 있으면 파일을 삭제하기 전에 명령이 실패합니다.

이 명령은 로캘마다 `DONE`, `PROTECTED`, `INVALID`, `SKIP`, `FAILED` 중 하나를 표시합니다. 삭제를 시도한 뒤에도 파일이나 디렉터리가 남으면 해당 경로를 표시하고 실패 종료 코드를 반환합니다. `PROTECTED`, `INVALID`, `SKIP`도 성공 종료 코드와 함께 반환될 수 있으므로 각 로캘의 상태를 확인하세요.

## Artisan 명령 찾기 {#find-the-artisan-commands}

`php artisan help lang:add`를 실행해 명령이 등록되어 있는지 확인하세요. 명령이 없으면 `composer show laravel-lang/publisher`로 패키지 설치를 확인하고 `php artisan package:discover`를 실행하세요. Config와 Publisher의 자동 검색을 껐다면 `LaravelLang\Config\LangConfigServiceProvider::class`와 `LaravelLang\Publisher\LangPublisherServiceProvider::class`를 `bootstrap/providers.php`에 등록하세요.

## JSON 대체 번역 {#json-fallback}

`laravel-lang/json-fallback`은 JSON 키가 없을 때 PHP 번역을 찾기 전에 대체 로캘의 JSON에서도 조회하도록 합니다. Common에 포함된 패키지입니다. 별도로 설치하려면 `composer require laravel-lang/json-fallback`을 실행하세요.

`bootstrap/providers.php`의 애플리케이션 프로바이더 목록에 `LaravelLang\JsonFallback\LangJsonFallbackServiceProvider::class`를 추가하세요. 애플리케이션이 `Illuminate\Translation\TranslationServiceProvider`를 명시적으로 등록했다면 해당 항목을 Mona 프로바이더로 교체합니다. [Laravel 프로바이더 등록](https://laravel.com/docs/13.x/providers#registering-providers)

현재 로캘이 프랑스어이고 대체 로캘이 영어라면, 이제 `lang/fr.json`에 없는 키의 값을 `lang/en.json`에서 가져올 수 있습니다.

요청한 로캘에서만 조회하려면 `Illuminate\Support\Facades\Lang` 파사드를 통해 `Lang::get($key, fallback: false)`를 호출하세요.

`trans_choice()`가 대체 로캘의 JSON에서 번역을 찾으면 해당 로캘의 규칙에 따라 복수형을 선택합니다.
