---
title: Notas de la versión
description: Versionado de Laravel-Lang y compatibilidad de plataformas.
---

## Versionado y compatibilidad {#versioning-and-compatibility}

Laravel-Lang sigue el versionado semántico. Los cambios incompatibles, incluida la retirada de compatibilidad con una plataforma, corresponden a versiones principales. Los paquetes oficiales comparten el mismo número de versión. [Versionado semántico](https://semver.org/)

Mona 20.x requiere PHP `^8.3`. Sus requisitos de Composer permiten instalarlo con Laravel 12 o 13. Tu versión de Laravel puede requerir una versión de PHP más reciente. Common también requiere las extensiones `intl` y `json` a través de sus dependencias.

Las etiquetas y notas de cada versión están disponibles en las [versiones de Mona](https://github.com/Laravel-Lang/mona/releases).

## Política de soporte {#support-policy}

Laravel-Lang ofrece soporte para cada versión compatible de Laravel mientras Laravel la mantenga, incluida la fase en la que solo recibe correcciones de seguridad. Esas correcciones pueden afectar a los paquetes de Laravel-Lang. La columna **Security Fixes Until** indica cuándo termina el soporte de cada versión. [Política de soporte de Laravel](https://laravel.com/framework/docs/releases#support-policy)

## Disponibilidad de los paquetes {#package-availability}

El flujo de exportación actualiza las ramas `main` de los repositorios de paquetes tras cada envío a `main` en Mona. Cuando se publica una versión de Mona, exporta su etiqueta a esos repositorios.

Antes de instalar `20.x` o actualizar a esa versión, comprueba que la versión del paquete de Composer que necesitas esté disponible en Packagist. La versión de Mona y sus paquetes de Composer pueden publicarse en momentos distintos. [Ejecuciones de la exportación de paquetes](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
