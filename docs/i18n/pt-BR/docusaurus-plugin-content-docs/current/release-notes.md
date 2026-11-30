---
title: Notas de versão
description: Versionamento e compatibilidade de plataformas do Laravel-Lang.
---

## Versionamento e compatibilidade {#versioning-and-compatibility}

O Laravel-Lang segue o versionamento semântico. Alterações incompatíveis, incluindo a remoção da compatibilidade com uma plataforma, ficam para as versões principais. Os pacotes oficiais compartilham o mesmo número de versão. [Versionamento semântico](https://semver.org/)

O Mona 20.x requer PHP `^8.3`. Os requisitos do Composer permitem instalá-lo com o Laravel 12 ou 13. Sua versão do Laravel pode exigir uma versão mais recente do PHP. O Common também requer as extensões `intl` e `json` por meio de suas dependências.

As tags e notas de correção estão disponíveis nos [lançamentos do Mona](https://github.com/Laravel-Lang/mona/releases).

## Política de suporte {#support-policy}

O Laravel-Lang oferece suporte a cada versão compatível do Laravel enquanto ela estiver em manutenção, inclusive na fase em que recebe apenas correções de segurança. Essas correções podem afetar os pacotes do Laravel-Lang. A coluna **Security Fixes Until** indica a data de término do suporte de cada versão. [Política de suporte do Laravel](https://laravel.com/framework/docs/releases#support-policy)

## Disponibilidade dos pacotes {#package-availability}

O fluxo de exportação atualiza os branches `main` dos repositórios de pacotes após um push para `main` no Mona. Quando uma versão do Mona é publicada, sua tag é exportada para esses repositórios.

Antes de instalar `20.x` ou atualizar para essa versão, verifique no Packagist se a versão do pacote do Composer está disponível. A versão do Mona e os pacotes do Composer correspondentes podem ser publicados em momentos diferentes. [Execuções da exportação de pacotes](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
