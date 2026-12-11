---
title: Traducción de texto con IA
description: Traduce texto con el SDK de Laravel AI.
---

```bash
composer require laravel-lang/translator
```

Si Laravel AI aún no está configurado en la aplicación, publica su configuración y establece el proveedor de texto predeterminado y sus credenciales. [Configuración de Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Pasa el texto original y el idioma de destino como nombre, código de configuración regional, `Locale` o `LocaleData`. El método devuelve una cadena. El idioma de destino puede estar fuera de las configuraciones regionales instaladas en la aplicación.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Traducción automática de modelos {#automatic-model-translations}

Después de configurar Laravel AI, establece `LOCALIZATION_AUTO_TRANSLATE=true`. Al crear o actualizar un modelo, Models envía al proveedor el texto que cambió y que no está vacío, y guarda las traducciones para las demás configuraciones regionales instaladas. Los cambios del mismo campo hechos en ese guardado tienen prioridad. Si cambian varias configuraciones regionales, Models usa primero la actual, luego la de respaldo y, por último, la primera que haya cambiado y contenga texto. Un error del proveedor revierte el guardado en la base de datos.

Para omitir la traducción automática en un guardado, pasa `auto_translate` como opción de guardado.

```php
$article->save(['auto_translate' => false]);
```
