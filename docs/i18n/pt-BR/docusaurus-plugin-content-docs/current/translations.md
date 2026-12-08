---
title: Gerenciar traduções
description: Adicione, atualize e remova traduções da aplicação e de dependências com o Publisher do Mona.
---

O Publisher acompanha os pacotes oficiais de tradução. Seus comandos Artisan gravam traduções PHP e JSON no diretório de idiomas da aplicação, geralmente `lang/`. Arquivos específicos de pacotes também podem ser gravados em `lang/vendor/`.

Execute os comandos Artisan na raiz da aplicação. `lang_path()` indica o diretório de traduções.

Para publicar no diretório de traduções de um módulo dentro do projeto, selecione-o com `useLangPath()` na aplicação Laravel que executa o Artisan. Registre o namespace do módulo para ler as traduções desse diretório.

O Mona limita suas operações de arquivo no Laravel ao diretório real de `base_path()`. Mantenha os diretórios de tradução da aplicação e dos módulos registrados e as fontes do Composer fisicamente dentro do projeto. O Publisher mantém seus bloqueios em `storage_path('app/framework')`.

No arquivo `bootstrap/app.php` existente, atribua o resultado de `create()` a `$app`. Antes de retorná-lo, ative a verificação de caminhos para as traduções PHP e JSON que o carregador de arquivos padrão do Laravel lê. A verificação resolve links simbólicos e junções do Windows.

```php
\LaravelLang\Filesystem\TranslationLoader::protect($app);

return $app;
```

Use essa configuração tanto com o tradutor do Laravel quanto com o fallback de JSON do Mona. Com o carregador de arquivos padrão, as verificações abrangem `__()`, `Lang` e o uso direto de `translation.loader`.

O PHP executa os arquivos de tradução com as permissões do processo da aplicação. Use arquivos de tradução PHP confiáveis e configure o isolamento do processo na implantação. Carregadores de tradução personalizados aplicam sua própria política de acesso a arquivos.

## Adicionar localidades {#add-locales}

Informe um ou mais [códigos de localidade](./available-locales.md) separados por espaços. O comando aceita aliases configurados, e os arquivos gerados usam os códigos canônicos.

```bash
php artisan lang:add fr de_CH
```

O comando cria os diretórios das localidades e depois atualiza **todas as localidades instaladas**, incluindo a atual e a de fallback da aplicação. Sem argumentos, ele pergunta se deve instalar todas as localidades compatíveis. Informe os códigos explicitamente em automações.

Se um código for desconhecido, o comando falha antes de criar qualquer diretório.

## Atualizar traduções {#update-translations}

```bash
php artisan lang:update
```

`lang:update` atualiza todas as localidades instaladas e não aceita códigos como argumentos.

O Publisher identifica localidades a partir das localidades atual e de fallback da aplicação, de arquivos ou diretórios na raiz do diretório de idiomas e de arquivos JSON em `lang/vendor/<package>/`. Um diretório de traduções PHP de uma dependência, por si só, não faz uma localidade ser considerada instalada. Use `lang:add` com essa localidade para criar o diretório correspondente na aplicação.

Os pacotes de tradução declaram os pacotes, versões e arquivos de destino compatíveis em [manifestos de plugins](./plugins.md). O Publisher combina os dicionários compartilhados e os dos pacotes, depois mescla as traduções em cada arquivo de destino. Ele preserva as chaves sem correspondência e substitui as chaves correspondentes, inclusive as numéricas. Se o valor de uma chave PHP mudar de string para array ou vice-versa na origem, o Publisher substitui todo o valor existente. Quando uma frase está ausente dos dicionários, o Publisher grava a frase de origem. Mantenha suas substituições em arquivos de tradução separados ou [ignore](./configure.md#skip-files-and-force-integrations) os destinos gerados que você mantém.

Ao atualizar um objeto JSON aninhado, o Publisher preserva as propriedades que não aparecem na atualização. Por exemplo, ao atualizar `open` dentro de `menu`, uma propriedade personalizada `tooltip` é preservada.

Nos arquivos de tradução PHP gerados, o Publisher escreve explicitamente todas as chaves como strings, inclusive chaves numéricas como `'404'`. Ao carregar o arquivo, o PHP converte uma chave como `'404'` no inteiro `404`. Cada item de um array PHP aninhado não vazio fica em uma linha própria. Os dicionários de tradução JSON são gravados como objetos com chaves de texto em todos os níveis, inclusive quando as chaves numéricas são consecutivas.

Nos arquivos `validation.php` da aplicação, o Publisher coloca as chaves de nível superior `custom` e `attributes` no fim do arquivo, nessa ordem, quando presentes. As demais chaves de nível superior ficam em ordem alfabética.

Ao publicar ou atualizar os arquivos `validation.php` da aplicação e dos pacotes, o Publisher remove o exemplo do Laravel `custom.attribute-name.rule-name` se seu valor for `custom-message`. As demais mensagens personalizadas são mantidas. Se `custom` ficar vazio após a remoção do exemplo, o Publisher omite essa chave.

Execute `lang:update` depois de alterar dependências do Composer ou [configurações de publicação](./configure.md). Revise as diferenças geradas.

Em uma cópia nova do projeto, execute `composer install` antes de publicar traduções. Implante os arquivos gerados com a aplicação ou gere-os durante a implantação se houver permissão de escrita no diretório de traduções. Se os arquivos estiverem ausentes, execute `php artisan lang:add fr de_CH --no-interaction` com os códigos necessários. Para atualizar arquivos existentes, execute `php artisan lang:update --no-interaction`.

O Publisher verifica os caminhos do manifesto antes de ler fontes ou gravar traduções. Use caminhos no diretório `source/` do pacote e no diretório de idiomas da aplicação. Se a publicação falhar, ela informa o erro e preserva os arquivos de tradução anteriores.

## Remover localidades {#remove-locales}

```bash
php artisan lang:rm de_CH
```

Informe os códigos canônicos ou os aliases configurados.

O comando exclui o diretório e o arquivo JSON da localidade canônica na raiz do diretório de idiomas e em cada diretório imediato de `lang/vendor/<package>/`, incluindo quaisquer arquivos personalizados que contenham. As localidades atual e de fallback são protegidas. Sem argumentos, o comando pergunta se deve remover todas as localidades desprotegidas e a resposta padrão é não. O comando remove o link de um diretório de localidade quando ele aponta para dentro do projeto. Se um link apontar para fora do projeto, o comando falha antes de excluir qualquer arquivo.

O comando informa `DONE`, `PROTECTED`, `INVALID`, `SKIP` ou `FAILED` para cada localidade. Se um arquivo ou diretório permanecer após a tentativa de remoção, o comando mostra seu caminho e retorna um código de falha. Verifique o status de cada localidade, pois `PROTECTED`, `INVALID` e `SKIP` podem acompanhar um código de saída de sucesso.

## Encontrar os comandos Artisan {#find-the-artisan-commands}

Execute `php artisan help lang:add` para verificar se o comando está registrado. Se estiver ausente, verifique a instalação com `composer show laravel-lang/publisher` e execute `php artisan package:discover`. Se você desativou a descoberta automática de Config e Publisher, registre `LaravelLang\Config\LangConfigServiceProvider::class` e `LaravelLang\Publisher\LangPublisherServiceProvider::class` em `bootstrap/providers.php`.

## Fallback de JSON {#json-fallback}

Quando uma chave JSON está ausente, `laravel-lang/json-fallback` acrescenta uma consulta ao JSON da localidade de fallback antes de seguir para as traduções PHP. O Common inclui o pacote. Para instalá-lo separadamente, execute `composer require laravel-lang/json-fallback`.

Adicione `LaravelLang\JsonFallback\LangJsonFallbackServiceProvider::class` aos provedores da aplicação em `bootstrap/providers.php`. Se a aplicação listar explicitamente `Illuminate\Translation\TranslationServiceProvider`, substitua essa entrada pelo provedor do Mona. [Registro de provedores no Laravel](https://laravel.com/docs/13.x/providers#registering-providers)

Com o francês como localidade atual e o inglês como fallback, uma chave ausente em `lang/fr.json` pode agora retornar o valor correspondente em `lang/en.json`.

Para restringir a busca à localidade solicitada, use `Lang::get($key, fallback: false)` pela fachada `Illuminate\Support\Facades\Lang`.

Quando `trans_choice()` encontra uma tradução no JSON de fallback, a função escolhe a forma plural de acordo com as regras da localidade de fallback.
