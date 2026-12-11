---
title: Yapay zekâyla metin çevirisi
description: Laravel AI SDK ile metin çevirin.
---

```bash
composer require laravel-lang/translator
```

Uygulamanızda Laravel AI henüz yapılandırılmadıysa yapılandırma dosyasını yayımlayın, varsayılan metin sağlayıcısını ve erişim bilgilerini ayarlayın. [Laravel AI yapılandırması](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Kaynak metni ve hedef dilin adını, yerel ayar kodunu, `Locale` ya da `LocaleData` değerini iletin. Yöntem bir dize döndürür. Hedef dil, uygulamada kurulu olan yerel ayarların dışında olabilir.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Otomatik model çevirileri {#automatic-model-translations}

Laravel AI yapılandırıldıktan sonra `LOCALIZATION_AUTO_TRANSLATE=true` değerini ayarlayın. Model oluşturulduğunda veya güncellendiğinde Models, değişen ve boş olmayan metni sağlayıcıya gönderir ve diğer kurulu yerel ayarlar için çevirileri kaydeder. Aynı kayıt işleminde aynı alan için elle yapılan değişiklikler önceliklidir. Birden fazla yerel ayar değişirse Models önce geçerli ayarı, sonra yedek ayarı, ardından metin içeren ilk değişen ayarı kullanır. Sağlayıcı hatası veritabanındaki kayıt işlemini geri alır.

Bir kayıt işleminde otomatik çeviriyi atlamak için `auto_translate` kayıt seçeneğini iletin.

```php
$article->save(['auto_translate' => false]);
```
