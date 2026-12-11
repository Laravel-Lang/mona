---
title: Tradução de texto com IA
description: Traduza texto com o Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

Se o Laravel AI ainda não estiver configurado na aplicação, publique a configuração e defina o provedor de texto padrão e suas credenciais. [Configuração do Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Passe o texto original e o idioma de destino como nome, código de localidade, `Locale` ou `LocaleData`. O método retorna uma string. O idioma de destino pode estar fora das localidades instaladas no aplicativo.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Tradução automática de modelos {#automatic-model-translations}

Depois de configurar o Laravel AI, defina `LOCALIZATION_AUTO_TRANSLATE=true`. Ao criar ou atualizar um modelo, Models envia ao provedor o texto alterado e não vazio e salva as traduções para as outras localidades instaladas. As alterações do mesmo campo feitas no mesmo salvamento têm prioridade. Se várias localidades mudarem, Models usa primeiro a atual, em seguida a de fallback e, por fim, a primeira localidade alterada com texto. Um erro do provedor reverte o salvamento no banco de dados.

Para pular a tradução automática em um salvamento, passe `auto_translate` como opção de salvamento.

```php
$article->save(['auto_translate' => false]);
```
