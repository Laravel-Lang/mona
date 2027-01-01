---
title: Traduzir arquivos no Mona
description: "Encontre a frase em inglês que corresponde a uma chave do Laravel e adicione ou corrija a tradução nos dicionários compartilhados do Mona."
---

Para corrigir a tradução de uma mensagem como `validation.required`, abra em [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) o dicionário JSON do seu [código de localidade](./available-locales.md). O Mona usa **a frase completa em inglês** como chave nas traduções de arquivos PHP e JSON. É a partir dessas traduções que o Mona gera o arquivo `lang/ar/validation.php` na aplicação Laravel.

## Encontrar a frase em inglês {#find-the-english-phrase}

1. Procure o modelo em `src/<Package>/source/`. Para o Laravel e seus pacotes oficiais, consulte [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) para identificar o arquivo de origem correspondente à sua versão.
2. Para encontrar `validation.required` no Laravel 13.x, abra [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) e procure a chave `required`.

```php
'required' => 'The :attribute field is required.',
```

Copie o valor `The :attribute field is required.` exatamente como aparece, incluindo o marcador e o ponto final. Se a origem for um arquivo JSON como [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), use a própria frase em inglês, por exemplo, `Login`.

## Editar o dicionário {#edit-the-dictionary}

Procure a frase em inglês em `src/Library/locales/<locale>/default.json`. Altere apenas o valor traduzido. Se a entrada não existir, adicione-a usando a frase original exata como chave. Informe os erros de digitação do texto original ao projeto de origem.

Em árabe, o arquivo [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) contém a mensagem padrão com o nome do campo. Esse dicionário substitui os antigos arquivos `php.json` e `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Para uma mensagem sem o nome do campo, use **a mesma chave** em [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). O dicionário desse [estilo de tradução](./configure.md#translation-styles) substitui `php-inline.json` e `json-inline.json`. Omita `:attribute` apenas no valor traduzido.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Preserve os outros marcadores, como `:other` e `:count`, além das formas de plural, dos separadores e da marcação. Os testes comparam o nome e o número de ocorrências de cada marcador, independentemente da ordem ou do uso de maiúsculas e minúsculas.

## Encontrar textos sem tradução {#find-untranslated-strings}

Selecione o idioma na página [Status das traduções](./translation-status). Cada título indica o nome de um dicionário. Por exemplo, traduza as frases do grupo `default` em `default.json`. O relatório lista as entradas cujo valor ainda é igual à chave em inglês. Para identificar chaves ausentes ou corrigir traduções existentes, procure a frase diretamente no dicionário.

Se a tradução for intencionalmente igual ao texto em inglês, adicione a frase exata ao array `excludes` do arquivo `_settings.json` da localidade. Por exemplo, [o dicionário de árabe exclui `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Esse array substitui o antigo arquivo `_excludes.json`.

## Verificar e enviar as alterações {#check-and-submit-your-changes}

Execute as [verificações locais dos dicionários](./contributing.md#run-local-checks) nos arquivos alterados. Abra um pull request para a branch `main` do repositório [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). Após a mesclagem, o fluxo de trabalho **Translation Status** atualiza os relatórios em `src/Library/statuses/`.
