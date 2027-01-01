---
title: Mona’da dosyaları çevirme
description: "Bir Laravel anahtarının karşılığı olan İngilizce ifadeyi bulup Mona’nın ortak sözlüklerinde çevirisini ekleyin veya düzeltin."
---

`validation.required` gibi bir iletinin çevirisini düzeltmek için [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) dizininde [yerel ayar kodunuza](./available-locales.md) ait JSON sözlüğünü açın. Mona hem PHP hem de JSON çevirilerinde **İngilizce ifadenin tamamını** anahtar olarak kullanır. Laravel uygulamasındaki `lang/ar/validation.php` dosyası bu çevirilerden oluşturulur.

## İngilizce ifadeyi bulma {#find-the-english-phrase}

1. Şablonu `src/<Package>/source/` dizininde bulun. Laravel ve resmî paketleri için sürümünüze hangi kaynak dosyanın karşılık geldiğini [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) dosyasından öğrenebilirsiniz.
2. Laravel 13.x sürümünde `validation.required` için [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) dosyasını açın ve `required` anahtarını arayın.

```php
'required' => 'The :attribute field is required.',
```

`The :attribute field is required.` değerini yer tutucu ve sondaki noktayla birlikte aynen kopyalayın. Kaynak [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) gibi bir JSON dosyasıysa doğrudan İngilizce ifadeyi, örneğin `Login` ifadesini kullanın.

## Sözlüğü düzenleme {#edit-the-dictionary}

İngilizce ifadeyi `src/Library/locales/<locale>/default.json` dosyasında arayın. Yalnızca çeviri değerini değiştirin. İfade eksikse aynı ifadeyi anahtar olarak kullanıp yeni bir girdi ekleyin. Kaynak metindeki yazım hatalarını ilgili projeye bildirin.

Arapça için [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) dosyasında alan adını içeren standart ileti yer alır. Bu sözlük eski `php.json` ve `json.json` dosyalarının yerini alır.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Alan adını içermeyen iletiler için [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json) dosyasında **aynı anahtarı** kullanın. Bu [çeviri stilinin](./configure.md#translation-styles) sözlüğü `php-inline.json` ve `json-inline.json` dosyalarının yerini alır. `:attribute` yer tutucusunu yalnızca çeviri değerinden çıkarın.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

`:other` ve `:count` gibi diğer yer tutucuları, çoğul biçimlerini, ayraçları ve işaretlemeyi koruyun. Testler, büyük ve küçük harf farkını ve sıralamayı dikkate almadan her yer tutucunun adını ve kaç kez geçtiğini karşılaştırır.

## Çevrilmemiş dizeleri bulma {#find-untranslated-strings}

[Çeviri durumu](./translation-status) sayfasında dilinizi seçin. Her başlık bir sözlüğün adıdır. Örneğin `default` başlığı altındaki ifadeleri `default.json` dosyasında çevirin. Raporda değeri hâlâ İngilizce anahtarla aynı olan girdiler listelenir. Eksik anahtarları bulmak veya mevcut çevirileri düzeltmek için ifadeyi doğrudan sözlükte arayın.

Çeviri bilerek İngilizce metinle aynı bırakılmışsa ifadeyi ilgili yerel ayarın `_settings.json` dosyasındaki `excludes` dizisine aynen ekleyin. Örneğin [Arapça sözlükte `Nova` hariç tutulur](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Bu dizi eski `_excludes.json` dosyasının yerini alır.

## Değişiklikleri denetleme ve gönderme {#check-and-submit-your-changes}

Değiştirdiğiniz dosyalarda [yerel sözlük denetimlerini](./contributing.md#run-local-checks) çalıştırın. [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) deposunda `main` dalına bir pull request açın. Birleştirmeden sonra **Translation Status** iş akışı `src/Library/statuses/` dizinindeki raporları günceller.
