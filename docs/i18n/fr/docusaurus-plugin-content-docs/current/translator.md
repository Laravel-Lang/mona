---
title: Traduction de texte avec l’IA
description: Traduisez du texte avec le SDK Laravel AI.
---

```bash
composer require laravel-lang/translator
```

Si Laravel AI n’est pas encore configuré dans votre application, publiez sa configuration et indiquez le fournisseur de texte par défaut ainsi que ses identifiants. [Configuration de Laravel AI](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Passez le texte source et la langue cible sous la forme d’un nom, d’un code de locale, d’une valeur `Locale` ou d’un objet `LocaleData`. La méthode renvoie une chaîne. La locale cible peut être absente de l’application.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Traduction automatique des modèles {#automatic-model-translations}

Après avoir configuré Laravel AI, définissez `LOCALIZATION_AUTO_TRANSLATE=true`. À la création ou à la mise à jour d’un modèle, Models envoie au fournisseur les textes non vides qui ont changé et enregistre les traductions pour les autres locales installées. Les modifications du même champ fournies lors de cet enregistrement sont prioritaires. Si plusieurs locales changent, Models prend la locale courante, puis celle de repli, puis la première locale modifiée contenant du texte. Une erreur du fournisseur annule l’enregistrement en base.

Pour ignorer la traduction automatique lors d’un enregistrement, passez l’option `auto_translate`.

```php
$article->save(['auto_translate' => false]);
```
