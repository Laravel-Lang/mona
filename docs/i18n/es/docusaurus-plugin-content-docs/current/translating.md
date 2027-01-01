---
title: Traducir archivos en Mona
description: "Encuentra la frase en inglés que corresponde a una clave de Laravel y agrega o corrige su traducción en los diccionarios compartidos de Mona."
---

Para corregir la traducción de un mensaje como `validation.required`, abre en [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) el diccionario JSON de tu [código de configuración regional](./available-locales.md). Mona usa **la frase completa en inglés** como clave tanto para archivos PHP como para archivos JSON. Con estas traducciones se genera el archivo `lang/ar/validation.php` de la aplicación Laravel.

## Encontrar la frase en inglés {#find-the-english-phrase}

1. Busca la plantilla en `src/<Package>/source/`. Para Laravel y sus paquetes oficiales, consulta [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) para saber qué archivo fuente corresponde a tu versión.
2. Para localizar `validation.required` en Laravel 13.x, abre [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) y busca la clave `required`.

```php
'required' => 'The :attribute field is required.',
```

Copia el valor `The :attribute field is required.` tal cual, con el marcador de posición y el punto final. Si el origen es un archivo JSON como [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), usa directamente la frase en inglés, por ejemplo `Login`.

## Editar el diccionario {#edit-the-dictionary}

Busca la frase en inglés en `src/Library/locales/<locale>/default.json`. Modifica solo el valor traducido. Si falta la entrada, agrégala con la frase original exacta como clave. Si encuentras errores ortográficos en el texto original, comunícalos al proyecto de origen.

En árabe, [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) contiene el mensaje estándar con el nombre del campo. Este diccionario reemplaza a los antiguos archivos `php.json` y `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Para traducir el mensaje sin el nombre del campo, usa **la misma clave** en [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). El diccionario de este [estilo de traducción](./configure.md#translation-styles) reemplaza a `php-inline.json` y `json-inline.json`. Omite `:attribute` solo en el valor traducido.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Conserva los demás marcadores, como `:other` y `:count`, así como las formas plurales, los separadores y el marcado. Las pruebas comparan el nombre y el número de apariciones de cada marcador sin tener en cuenta el orden ni las mayúsculas y minúsculas.

## Encontrar cadenas sin traducir {#find-untranslated-strings}

Selecciona tu idioma en [Estado de las traducciones](./translation-status). Cada encabezado indica el nombre de un diccionario. Por ejemplo, traduce las frases del grupo `default` en `default.json`. El informe muestra las entradas cuyo valor aún coincide con la clave en inglés. Para encontrar una clave que falta o corregir una traducción existente, busca la frase directamente en el diccionario.

Si la traducción se deja en inglés de forma intencional, agrega la frase exacta al arreglo `excludes` del archivo `_settings.json` de la configuración regional. Por ejemplo, [el diccionario de árabe excluye `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Este arreglo reemplaza al antiguo archivo `_excludes.json`.

## Comprobar y enviar los cambios {#check-and-submit-your-changes}

Ejecuta las [comprobaciones locales de los diccionarios](./contributing.md#run-local-checks) en los archivos que modificaste. Abre una solicitud de cambios dirigida a la rama `main` de [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). Después de la fusión, el flujo de trabajo **Translation Status** actualiza los informes de `src/Library/statuses/`.
