---
title: Traduções de modelos
description: Armazene, leia e consulte atributos localizados do Eloquent com o Laravel-Lang Models.
---

`laravel-lang/models` adiciona atributos traduzidos a um modelo Eloquent existente. Cada linha de tradução armazena uma localidade e seus valores de atributos. O pacote está incluído no Common e requer a extensão Intl do PHP.

```bash
composer require laravel-lang/models
```

Traduza automaticamente atributos de modelos com o [Translator](./translator.md#automatic-model-translations).

## Adicionar traduções a um modelo {#add-translations-to-a-model}

Para um modelo `App\Models\Article` existente com uma migração para a tabela base, execute os comandos abaixo.

```bash
php artisan make:model-translation 'App\Models\Article' --columns=title --columns=description
php artisan migrate
```

O gerador adiciona a trait `LaravelLang\Models\HasTranslations` ao modelo base e cria o modelo de tradução correspondente `ArticleTranslation`, uma migração e um auxiliar para a IDE. A migração cria uma chave estrangeira para o artigo, um par `(item_id, locale)` único e colunas de texto que aceitam `null` para os valores traduzidos. Se você já armazena esses valores na tabela base, migre-os para as linhas de tradução antes de depender dos métodos de acesso do novo modelo.

Se o modelo estiver fora de `app/Models`, adicione seu diretório a [`localization_models.directories`](./configure.md) antes de executar o gerador.

`localization_models.directories`, `localization_models.helpers` e o diretório de migrações do Laravel devem apontar para locais efetivamente dentro do projeto.

Execute `php artisan make:model-translation` para escolher o modelo e as colunas de forma interativa. Se a lista ficar vazia, serão usadas `title` e `description`. Para adicionar um campo depois, crie uma migração e inclua o campo nos atributos preenchíveis e nos casts do modelo de tradução.

O gerador verifica os nomes das colunas sem distinguir maiúsculas de minúsculas e rejeita nomes duplicados e os nomes reservados `id`, `item_id` e `locale` antes de gravar qualquer arquivo.

## Gravar e ler atributos traduzidos {#write-and-read-translated-attributes}

Com o [francês instalado](./translations.md), você pode armazenar uma tradução informando o código canônico, o alias, o caso do enum `Locale` ou `LocaleData`. Use `save()` no modelo base para persistir as mudanças.

```php
use App\Models\Article;
use LaravelLang\LocaleList\Locale;

$article = Article::create(['title' => 'First article']);
$article->setTranslation('title', 'Premier article', Locale::French)->save();

$article->title;                         // localidade atual e fallback se o valor for nulo
$article->getTranslation('title', 'fr');  // 'Premier article'
```

Uma localidade explícita lê o valor dessa localidade. Ao omitir o argumento de localidade ou passar `null`, a gravação usa a localidade atual e a leitura recorre à localidade de fallback configurada no Laravel quando o valor atual é `null`. Os aliases são resolvidos para códigos canônicos na consulta e no armazenamento. Informar explicitamente uma localidade desconhecida ou não instalada, incluindo `''` e `'0'`, lança `LaravelLang\Exceptions\UnknownLocaleException`.

Use `setTranslations()` para gravar vários valores de um campo. Você também pode passar, para cada campo traduzido, um mapa indexado por localidade a `create()` ou `fill()`. O exemplo considera que inglês e francês estão instalados.

```php
$article->setTranslations('title', [
    'en' => 'First article',
    'fr' => 'Premier article',
])->save();
```

Use `isTranslatable('title')` para verificar os campos configurados do modelo e `hasTranslated('title', 'fr')` para verificar se há um valor preenchido. `forgetTranslation('fr')` exclui a linha do francês, e `forgetAllTranslations()` exclui todas as linhas do modelo.

Ler uma tradução ausente ou consultá-la com `hasTranslated()` não cria uma linha de tradução, mesmo que você salve o modelo depois.

O Eloquent salva o modelo e as traduções em uma única transação. Se um observador cancelar o salvamento, a operação retorna `false` e desfaz as alterações. Uma exceção também desfaz as alterações e é propagada.

`replicate()` e `replicateQuietly()` criam uma cópia sem traduções. O modelo original mantém suas traduções. Para adicionar traduções à cópia, chame `setTranslation()` ou `setTranslations()` na cópia e, em seguida, chame `save()`.

## Consultar traduções {#query-translations}

`translated()`, `whereTranslation()` e `whereTranslationLike()` consultam pela relação `translations()`. Por padrão, essa relação filtra as linhas para as localidades atual e de fallback. Para consultar outras localidades com esses escopos, defina `localization_models.filter` como `false`. Para ler todas as linhas de um modelo, use `translationsRaw()`.

Com o francês como localidade atual, consulte e ordene pelo título em francês.

```php
use App\Models\Article;

$articles = Article::query()
    ->whereTranslationLike('title', 'Premier%', 'fr')
    ->orderByTranslation('title', 'asc', 'fr')
    ->get();
```

Os modelos carregam a relação `translations()` antecipadamente. `orWhereTranslation()` e `orWhereTranslationLike()` acrescentam condições alternativas. `orderByTranslation()` ordena por uma única localidade, a atual por padrão.

## Observar mudanças e atualizar auxiliares para IDE {#observe-changes-and-refresh-ide-helpers}

O namespace `LaravelLang\Models\Events` contém `TranslationHasBeenSetEvent`, `TranslationHasBeenForgetEvent` e `AllTranslationsHasBeenForgetEvent`. O evento de atribuição contém o modelo, a coluna, um alias de localidade opcional, o valor anterior e o novo valor. Ele é disparado na atribuição do atributo, antes da gravação posterior. `TranslationHasBeenForgetEvent` só é disparado após a exclusão bem-sucedida de uma tradução. Se um ouvinte de `deleting` do Eloquent retornar `false`, a linha é mantida e o evento de exclusão é ignorado.

Execute `php artisan lang:models-helper` para gerar novamente os auxiliares de todos os modelos encontrados. Seu diretório padrão é `vendor/_laravel_lang`, controlado por `localization_models.helpers`.

Na regeneração completa, o comando primeiro exclui apenas os arquivos regulares que estão diretamente no diretório configurado e cujos nomes correspondem ao padrão `_ide_helper_models_*.php`. Se esse diretório for um link simbólico, o comando é interrompido com um erro.
