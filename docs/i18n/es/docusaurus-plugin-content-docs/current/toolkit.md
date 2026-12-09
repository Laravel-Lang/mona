---
title: Toolkit de traducción
description: Mantén, migra e importa fuentes de traducción y diccionarios desde una copia local de Mona.
---

Toolkit es la herramienta de línea de comandos para mantener paquetes de traducción. Ejecútala desde una copia local de Mona después de instalar las dependencias de Composer de la raíz. Para publicar traducciones en una aplicación de Laravel, usa los [comandos de Artisan](./translations.md).

```bash
composer install
php src/Toolkit/bin/toolkit list
php src/Toolkit/bin/toolkit migrate-locales --help
```

El Toolkit independiente acepta rutas fuera de la copia local de Mona cuando se indican explícitamente.

## Comprobar el estado de las traducciones {#check-translation-status}

```bash
php src/Toolkit/bin/toolkit status src/Library
```

Por defecto, el comando escribe `locales/<locale>/_status.json` dentro del proyecto. Enumera las entradas cuya traducción guardada coincide con la frase original y las agrupa por estilo. Combina las exclusiones de `locales/_settings.json` y `locales/<locale>/_settings.json` y elimina los informes vacíos. Para encontrar frases que falten por completo en un diccionario, compáralo con los archivos fuente del paquete.

Usa `--output-dir` para guardar los informes con el nombre `<locale>.json` en un directorio aparte. El comando resuelve las rutas relativas a partir del directorio de trabajo actual y crea el directorio de destino cuando tiene un informe que escribir.

```bash
php src/Toolkit/bin/toolkit status src/Library --output-dir=src/Library/statuses
```

En ambos modos de salida, el comando omite la configuración regional cuyo código exacto es `en` y elimina su informe de la ubicación de salida elegida si ya existe allí.

Añade las frases que dejas iguales intencionadamente a `excludes` en el archivo `_settings.json` correspondiente.

```json
{
  "excludes": ["Laravel"]
}
```

## Gestionar directorios de configuración regional {#manage-locale-directories}

```bash
php src/Toolkit/bin/toolkit create-locale src/Library
php src/Toolkit/bin/toolkit delete-locale src/Library
```

`create-locale` crea los directorios que falten para todos los [códigos de configuración regional](./available-locales.md) canónicos. Los directorios nuevos están vacíos. `delete-locale` elimina cada directorio inmediato de `locales/` cuyo nombre no figura en la lista. Comprueba el destino antes de ejecutarlo, sobre todo si contiene alias o códigos personalizados.

## Eliminar entradas obsoletas de los diccionarios {#remove-obsolete-dictionary-entries}

```bash
php src/Toolkit/bin/toolkit sync:library src
php src/Toolkit/bin/toolkit sync:package path/to/translation-pack
```

- `sync:library` recopila las frases originales de los paquetes con un manifiesto `laravel_lang.json` en `src/` y reescribe los diccionarios en `src/Library/locales/`.
- `sync:package` lee el directorio `source/` de un paquete y elimina las entradas sin usar de su directorio `locales/`. Elimina los diccionarios que queden vacíos.

Ambos conservan las traducciones existentes de las frases activas y los archivos que empiezan por un guion bajo, como `_settings.json`. Agrega directamente al diccionario las traducciones de frases nuevas.

Sin argumento, `sync:library` usa `src/` de la copia del repositorio y `sync:package` el directorio de trabajo actual. Ambos procesan directorios con códigos canónicos de configuración regional.

Si la limpieza elimina todas las entradas, `sync:library` escribe un objeto JSON vacío y conserva `_settings.json`.

## Migrar diccionarios de versiones anteriores {#migrate-legacy-dictionaries}

```bash
php src/Toolkit/bin/toolkit migrate-locales path/to/legacy-pack --target=path/to/new-pack/locales
```

Pasa un paquete de una versión anterior que contenga `source/` y `locales/`. Con `--target` indicas el directorio que debe contener los subdirectorios por configuración regional. Por defecto, Toolkit usa el directorio `locales/` del paquete anterior.

- Las entradas de `php.json` y `json.json` se combinan en `default.json`.
- Las entradas de `php-inline.json` y `json-inline.json` se combinan en `inline.json`.
- Las entradas de `_excludes.json` se trasladan a `excludes` en `_settings.json` de la configuración regional de destino.

Toolkit traslada directamente las entradas JSON, que ya usan las frases originales como claves. Para los diccionarios PHP, busca las claves anidadas en los archivos PHP de `source/` y usa las frases originales correspondientes como claves. Si coincide una clave, prevalece la traducción migrada. Si ambos formatos anteriores proporcionan una traducción para la misma frase, prevalece el diccionario PHP.

Toolkit conserva los archivos de `source/`. Elimina los archivos de diccionario antiguos y los archivos `_excludes.json` de los que ha trasladado entradas, incluso si el destino es independiente. Consulta la [guía de actualización](./upgrade.md) para ver los cambios en tu aplicación o en el manifiesto del complemento.

`migrate-locales` valida y prepara las entradas antes de sustituir los diccionarios. Elimina los originales tras publicar los reemplazos.

Si los archivos fuente PHP asignan frases distintas a la misma clave, `migrate-locales` indica la clave y las rutas de ambos archivos y se detiene antes de escribir o eliminar archivos. La misma clave puede aparecer en varios archivos fuente con la misma frase.

## Importar archivos fuente de un ZIP {#import-sources-from-a-zip-archive}

```bash
php src/Toolkit/bin/toolkit download \
  --url="$ARCHIVE_URL" \
  --sha256="$ARCHIVE_SHA256" \
  --directory=workbench/downloads/framework/12.x \
  --paths=src/Illuminate/Translation/lang/en \
  --only-copy
```

- `--directory` establece el destino final. Puedes repetir `--paths` para indicar directorios relativos a la raíz del archivo.
- Los archivos PHP y JSON seleccionados se copian al destino por nombre de archivo. Los archivos PHP se copian byte a byte. Los archivos JSON con el mismo nombre se combinan y prevalecen los valores entrantes.
- Sin `--only-copy`, Toolkit busca las llamadas de traducción compatibles con claves literales. Si encuentra frases, escribe un archivo fuente JSON con el nombre del directorio padre del destino, como `framework.json` en el ejemplo.
- El comando requiere la extensión ZIP de PHP. Prepara los cambios antes de publicarlos e intenta restaurar el destino anterior si falla la publicación.

`--url` y `--directory` son obligatorios. Los directorios de `--paths` se recorren de forma recursiva. Omite `--paths` para buscar solo claves de traducción. Revisa las claves antes de incorporarlas al paquete.

Asigna a `ARCHIVE_URL` la URL de un archivo de confianza y a `ARCHIVE_SHA256` su suma SHA-256 obtenida de una fuente de confianza. Para copiar PHP, `--sha256` debe coincidir. La descarga y la extracción tienen límites de tamaño. Las importaciones al mismo destino se ejecutan en serie.
