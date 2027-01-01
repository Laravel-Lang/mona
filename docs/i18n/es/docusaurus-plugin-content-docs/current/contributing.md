---
title: Cómo contribuir
description: "Contribuye a las traducciones, los paquetes PHP y la documentación desde una copia local de Mona."
---

Crea un fork del [repositorio Mona](https://github.com/Laravel-Lang/mona) y abre una solicitud de cambios hacia su rama `main`. Mona reúne las plantillas fuente, las traducciones compartidas, los paquetes PHP y la documentación. Los repositorios individuales de los paquetes reciben su contenido desde Mona.

## Corregir o agregar una traducción {#fix-or-add-a-translation}

Edita los diccionarios compartidos de `src/Library/locales/<locale>/`. Consulta [Traducir archivos en Mona](./translating.md) para encontrar un mensaje como `validation.required` y elegir entre `default.json` y `inline.json`.

Para actualizar los nombres de países, monedas o configuraciones regionales, edita el archivo JSON de la configuración regional en `src/CountryNames/data/`, `src/CurrencyNames/data/` o `src/LocaleNames/data/`. Consulta [Configuraciones regionales y nombres traducidos](./locales.md).

## Proponer una configuración regional {#propose-a-locale}

Consulta los [códigos canónicos de configuración regional](./available-locales.md). Si el código ya figura en la lista, añade o actualiza su diccionario en `src/Library/locales/`. Toolkit puede [crear los directorios de configuración regional que faltan](./toolkit.md#manage-locale-directories). Para proponer un código nuevo, abre un [debate de Laravel-Lang](https://github.com/orgs/Laravel-Lang/discussions/new?category=ideas&title=I%20want%20to%20add%20a%20new%20localization).

## Desarrollar paquetes {#develop-packages}

Usa Git, Composer 2 y PHP `^8.3` con `intl`, `json` y `zip`. Activa `pdo_sqlite` para las pruebas, que utilizan una base de datos en memoria. Ejecuta los comandos desde la raíz del repositorio.

```bash
composer install
composer check-platform-reqs
```

Si cambias dependencias en el archivo `composer.json` o `package.json` de la raíz, usa las versiones configuradas en el flujo de trabajo Code Style y ejecuta `composer update` o `npm install --package-lock-only` desde la raíz del repositorio. Copia el archivo de bloqueo generado a `.github/code-style/` e inclúyelo en tu pull request.

El proyecto Composer de la raíz carga automáticamente el código de `src/<Package>/src/`. Declara las dependencias de cada paquete publicado en su propio archivo `src/<Package>/composer.json`. Las dependencias internas usan `self.version` para poder instalar juntos los paquetes de la misma versión.

Usa la aplicación Testbench de `workbench/` para probar los paquetes en local. `composer serve` prepara Workbench e inicia el servidor de desarrollo. Para consultar rutas o comandos Artisan, ejecuta la interfaz de línea de comandos de Testbench desde la raíz.

```bash
composer serve
```

```bash
php vendor/bin/testbench route:list
php vendor/bin/testbench help lang:update
```

La integración continua instala cada paquete por separado. Un repositorio Composer de tipo `path` proporciona los demás paquetes de la copia local. Si cambias las dependencias de un paquete, comprueba su instalación individual y ejecuta las pruebas de la raíz. La configuración y la matriz de versiones de Laravel figuran en el [flujo de trabajo Test Dependencies](https://github.com/Laravel-Lang/mona/blob/main/.github/workflows/test-dependencies.yml).

## Ejecutar comprobaciones locales {#run-local-checks}

Para cambios en los diccionarios, instala las dependencias de JavaScript en la raíz y ejecuta las comprobaciones de Biome. El comando `status` de Toolkit escribe los informes en `src/Library/statuses/<locale>.json`. Los informes enumeran las entradas cuyo valor guardado coincide con la clave de origen. Comprueba los archivos fuente del paquete para localizar frases sin entrada en el diccionario. Usa `git status --short` para revisar los informes generados. [Comandos de Toolkit](./toolkit.md)

```bash
npm install
npx biome check src/Library/locales/fr/default.json
php src/Toolkit/bin/toolkit status src/Library --output-dir=src/Library/statuses
```

Para cambios en PHP, ejecuta Pest y PHPStan desde la raíz del repositorio. Ejecuta las pruebas funcionales en serie, como en la integración continua, porque las pruebas de generación de modelos comparten el directorio de la aplicación Testbench. Las pruebas de arquitectura pueden ejecutarse en paralelo. Para probar una función, pasa su archivo o directorio de pruebas a Pest.

```bash
php vendor/bin/pest --exclude-group=arch
php vendor/bin/pest --group=arch --parallel
composer test:types
```

Para comprobar la imagen de OSS Scanner de Mona, ejecuta estos comandos desde la raíz del repositorio. Al construir la imagen, Docker descarga e instala las dependencias. Después, el contenedor ejecuta Pest con la red desactivada.

```bash
docker build -f .oss-scanner/Dockerfile -t mona-oss-scanner .
docker run --rm --network none mona-oss-scanner php vendor/bin/pest --exclude-group=arch
```

Si las pruebas de rutas generan URL con `http://localhost:8000` por la configuración de desarrollo de Testbench, define `APP_URL` como `http://localhost` en el proceso de pruebas antes de ejecutar Pest.

El script `composer style` normaliza los archivos de Composer y aplica las correcciones de Rector y Pint. Revisa sus cambios antes de enviar la solicitud. Para medir la cobertura de líneas, activa Xdebug y ejecuta `composer run-script --timeout=0 test:coverage`.

Si cambias un manifiesto, ejecuta la misma validación de esquema que se usa en la integración continua.

```bash
npx --yes ajv-cli@5.0.0 validate --spec=draft2020 -s resources/laravel-lang.schema.json -d 'src/*/laravel_lang.json'
```

Consulta [Complementos de traducción](./plugins.md).

## Editar la documentación {#edit-the-documentation}

Las páginas en inglés de la versión actual están en `docs/docs/` y sus traducciones en `docs/i18n/<language>/docusaurus-plugin-content-docs/current/`. Cuando cambien las instrucciones, actualiza las páginas correspondientes y conserva los mismos identificadores de encabezado para los enlaces en todos los idiomas. La versión anterior a Mona está archivada en `docs/versioned_docs/version-legacy/` y sus traducciones se encuentran en los directorios `version-legacy/` correspondientes dentro de `docs/i18n/`.

Usa la versión de Node.js requerida por `docs/package.json`. Ejecuta los comandos de documentación desde `docs/`.

```bash
cd docs
npm ci
npm start
```

Usa `npm start -- --locale fr` para obtener una vista previa de una traducción. Detén el servidor de desarrollo y ejecuta la compilación de producción para comprobar enlaces, anclas e índices de búsqueda en todos los idiomas configurados.

```bash
npm run typecheck
npm run build
npm run serve
```

Abre la dirección que muestra `serve` para comprobar la búsqueda y las exportaciones Markdown generadas. La compilación escribe el sitio estático en `docs/build/`.

## Publicar una versión {#publish-a-release}

Una fusión en `main` exporta el subárbol de cada paquete a la rama `main` de su repositorio y actualiza el borrador de la versión de Mona. Revisa el borrador y publica la versión en Mona con la etiqueta de versión compartida. El evento de publicación activa los flujos de trabajo de la versión.

La publicación exporta la etiqueta y crea la versión correspondiente en el repositorio de cada paquete. También inicia la compilación y el despliegue del sitio de documentación. Comprueba ambos flujos de trabajo después de publicar. Para previsualizar la separación de los paquetes, ejecuta manualmente **Export Packages** desde `main` con `dry-run` activado. [Export Packages](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml) · [Documentation](https://github.com/Laravel-Lang/mona/actions/workflows/docs.yml)

La exportación omite las ejecuciones antiguas para `main` y envía todas las etiquetas de los paquetes antes de crear sus publicaciones. Si falla una publicación, vuelve a ejecutar el workflow para crear las que faltan. **Test Dependencies** comprueba además los paquetes instalados en una aplicación Laravel independiente.
