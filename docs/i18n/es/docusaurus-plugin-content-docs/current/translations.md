---
title: Gestionar traducciones
description: Agrega, actualiza y elimina traducciones de la aplicación y de sus dependencias con Publisher de Mona.
---

Publisher se incluye en los paquetes de traducción oficiales. Sus comandos de Artisan escriben traducciones PHP y JSON en el directorio de idiomas de la aplicación, normalmente `lang/`. También pueden escribir archivos específicos de un paquete en `lang/vendor/`.

Ejecuta los comandos de Artisan desde la raíz de la aplicación. `lang_path()` determina el directorio de traducciones.

Para publicar en el directorio de traducciones propio de un módulo dentro del proyecto, selecciónalo con `useLangPath()` en la aplicación Laravel que ejecuta Artisan. Registra el espacio de nombres del módulo para leer las traducciones de ese directorio.

Mona limita sus operaciones con archivos en Laravel al directorio real de `base_path()`. Mantén los directorios de traducción de la aplicación y de los módulos registrados, así como las fuentes de Composer, físicamente dentro del proyecto. Publisher conserva los bloqueos en `storage_path('app/framework')`.

En el archivo `bootstrap/app.php` existente, asigna el resultado de `create()` a `$app`. Antes de devolverlo, activa las comprobaciones de rutas para las traducciones PHP y JSON que lee el cargador de archivos predeterminado de Laravel. Las comprobaciones resuelven enlaces simbólicos y uniones de directorios de Windows.

```php
\LaravelLang\Filesystem\TranslationLoader::protect($app);

return $app;
```

Usa esta configuración tanto con el traductor de Laravel como con el mecanismo de reserva JSON de Mona. Con el cargador de archivos predeterminado, las comprobaciones se aplican a `__()`, `Lang` y al uso directo de `translation.loader`.

PHP ejecuta los archivos de traducción con los permisos del proceso de la aplicación. Usa archivos de traducción PHP de confianza y configura el aislamiento del proceso durante el despliegue. Los cargadores de traducción personalizados aplican su propia política de acceso a archivos.

## Agregar configuraciones regionales {#add-locales}

Pasa uno o más [códigos de configuración regional](./available-locales.md) separados por espacios. El comando acepta los alias configurados y genera archivos con los códigos canónicos.

```bash
php artisan lang:add fr de_CH
```

El comando crea los directorios de las configuraciones regionales y luego actualiza **todas las configuraciones regionales instaladas**, incluidas la actual y la de reserva de la aplicación. Sin argumentos, pregunta si debe instalar todas las configuraciones regionales compatibles. En las automatizaciones, especifica los códigos.

Si un código es desconocido, el comando falla antes de crear directorios.

## Actualizar traducciones {#update-translations}

```bash
php artisan lang:update
```

`lang:update` actualiza todas las configuraciones regionales instaladas y no acepta códigos como argumentos.

Publisher detecta las configuraciones regionales a partir de la actual y la de reserva de la aplicación, los archivos y directorios en la raíz del directorio de idiomas y los archivos JSON de `lang/vendor/<package>/`. Un directorio de traducciones PHP de una dependencia por sí solo no marca una configuración regional como instalada. Usa `lang:add` con esa configuración regional para crear su directorio en la aplicación.

Los paquetes de traducción declaran los paquetes, las versiones y los archivos de destino compatibles en los [manifiestos de complementos](./plugins.md). Publisher combina los diccionarios compartidos y los de cada paquete, e incorpora sus traducciones en cada archivo de destino. Conserva las claves ajenas a la actualización y reemplaza las claves coincidentes, incluidas las numéricas. Si el valor de una clave PHP cambia en el origen de una cadena de texto a un array o viceversa, Publisher reemplaza por completo el valor existente. Si una frase no existe en los diccionarios, Publisher escribe la frase original. Mantén las traducciones personalizadas en archivos separados o [excluye](./configure.md#skip-files-and-force-integrations) los destinos generados que mantienes tú mismo.

Al actualizar un objeto JSON anidado, Publisher conserva las propiedades que no se incluyen en la actualización. Por ejemplo, al actualizar `open` dentro de `menu`, se conserva la propiedad personalizada `tooltip`.

En los archivos de traducción PHP que genera, Publisher escribe de forma explícita todas las claves como cadenas de texto, incluidas las numéricas como `'404'`. Al cargar el archivo, PHP convierte una clave como `'404'` en el entero `404`. Cada elemento de un array PHP anidado no vacío ocupa su propia línea. Los diccionarios de traducción JSON se escriben como objetos con claves de texto en todos los niveles, incluso cuando las claves numéricas son consecutivas.

En los archivos `validation.php` de la aplicación, Publisher coloca las claves de nivel superior `custom` y `attributes` al final, en ese orden, cuando están presentes. Las demás claves de nivel superior se ordenan alfabéticamente.

Al publicar o actualizar los archivos `validation.php` de la aplicación y los paquetes, Publisher elimina el ejemplo de Laravel `custom.attribute-name.rule-name` si su valor es `custom-message`. Conserva los demás mensajes personalizados y omite la clave `custom` si queda vacía tras eliminar el ejemplo.

Ejecuta `lang:update` después de cambiar las dependencias de Composer o la [configuración de publicación](./configure.md). Revisa el diff generado.

En una copia recién descargada, ejecuta `composer install` antes de publicar traducciones. Despliega los archivos generados con la aplicación o créalos durante el despliegue si el directorio de traducciones admite escritura. Si faltan los archivos, ejecuta `php artisan lang:add fr de_CH --no-interaction` con los códigos necesarios. Si ya existen, actualízalos con `php artisan lang:update --no-interaction`.

Publisher comprueba las rutas del manifiesto antes de leer fuentes o escribir traducciones. Usa rutas dentro de `source/` del paquete y del directorio de idiomas de la aplicación. Si falla la publicación, se informa del error y se conservan los archivos de traducción anteriores.

## Eliminar configuraciones regionales {#remove-locales}

```bash
php artisan lang:rm de_CH
```

Puedes indicar códigos canónicos o alias configurados.

El comando elimina el directorio con el código canónico y el archivo JSON de la configuración regional de la raíz de idiomas y de cada directorio inmediato `lang/vendor/<package>/`, incluidos los archivos personalizados que contengan. La configuración regional actual y la de reserva están protegidas. Si no pasas argumentos, el comando pregunta si debe eliminar todas las configuraciones regionales no protegidas. La respuesta predeterminada es negativa. El comando elimina el enlace de un directorio de configuración regional si apunta al interior del proyecto. Si un enlace apunta fuera del proyecto, el comando falla antes de eliminar archivos.

El comando indica `DONE`, `PROTECTED`, `INVALID`, `SKIP` o `FAILED` para cada configuración regional. Si queda un archivo o directorio después del intento de eliminación, muestra su ruta y devuelve un código de error. Comprueba el estado de cada configuración regional, porque `PROTECTED`, `INVALID` y `SKIP` pueden aparecer con un código de salida de éxito.

## Encontrar los comandos de Artisan {#find-the-artisan-commands}

Ejecuta `php artisan help lang:add` para comprobar si el comando está registrado. Si falta, comprueba la instalación con `composer show laravel-lang/publisher` y ejecuta `php artisan package:discover`. Si desactivaste la detección automática de Config y Publisher, registra `LaravelLang\Config\LangConfigServiceProvider::class` y `LaravelLang\Publisher\LangPublisherServiceProvider::class` en `bootstrap/providers.php`.

## JSON de reserva {#json-fallback}

Si falta una clave JSON, `laravel-lang/json-fallback` agrega una búsqueda en el JSON de la configuración regional de reserva antes de pasar a las traducciones PHP. Common incluye este paquete. Para instalarlo por separado, ejecuta `composer require laravel-lang/json-fallback`.

Agrega `LaravelLang\JsonFallback\LangJsonFallbackServiceProvider::class` a los proveedores de la aplicación en `bootstrap/providers.php`. Si la aplicación incluye explícitamente `Illuminate\Translation\TranslationServiceProvider`, reemplaza esa entrada por el proveedor de Mona. [Registro de proveedores en Laravel](https://laravel.com/docs/13.x/providers#registering-providers)

Si el francés es la configuración regional actual y el inglés es la de reserva, una clave ausente de `lang/fr.json` puede recuperar ahora su valor de `lang/en.json`.

Si quieres buscar solo en la configuración regional solicitada, usa `Lang::get($key, fallback: false)` mediante la fachada `Illuminate\Support\Facades\Lang`.

Cuando `trans_choice()` encuentra una traducción en el JSON de reserva, la función elige la forma plural según las reglas de la configuración regional de reserva.
