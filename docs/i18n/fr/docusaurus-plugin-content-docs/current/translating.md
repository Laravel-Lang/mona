---
title: Traduire des fichiers dans Mona
description: "Retrouvez le texte anglais associé à une clé Laravel et ajoutez ou corrigez sa traduction dans les dictionnaires partagés de Mona."
---

Pour corriger la traduction d’un message comme `validation.required`, ouvrez le dictionnaire JSON correspondant à votre [code de langue](./available-locales.md) dans [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales). Pour les fichiers PHP comme pour les fichiers JSON, Mona utilise **le texte anglais complet** comme clé. C’est à partir de ces traductions que Mona génère le fichier `lang/ar/validation.php` dans l’application Laravel.

## Retrouver le texte anglais {#find-the-english-phrase}

1. Recherchez le modèle dans `src/<Package>/source/`. Pour Laravel et ses paquets officiels, consultez [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json) pour identifier le fichier source qui correspond à votre version.
2. Pour `validation.required` sous Laravel 13.x, ouvrez [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) et recherchez la clé `required`.

```php
'required' => 'The :attribute field is required.',
```

Copiez la valeur `The :attribute field is required.` telle quelle, en conservant le paramètre et le point final. Si le texte provient d’un fichier JSON comme [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json), utilisez directement l’expression anglaise, par exemple `Login`.

## Modifier le dictionnaire {#edit-the-dictionary}

Recherchez le texte anglais dans `src/Library/locales/<locale>/default.json`. Modifiez uniquement la valeur traduite. Si l’entrée manque, ajoutez-la en reprenant le texte anglais exact comme clé. Signalez les fautes de frappe du texte d’origine au projet dont il provient.

Pour l’arabe, [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) contient le message standard avec le nom du champ. Ce dictionnaire remplace les anciens fichiers `php.json` et `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Pour un message sans nom de champ, utilisez **la même clé** dans [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). Le dictionnaire de ce [style de traduction](./configure.md#translation-styles) remplace `php-inline.json` et `json-inline.json`. Omettez `:attribute` uniquement dans la valeur traduite.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Conservez tous les autres paramètres, comme `:other` et `:count`, ainsi que les formes du pluriel, les séparateurs et le balisage. Les tests comparent le nom et le nombre d’occurrences de chaque paramètre sans tenir compte de la casse ni de l’ordre.

## Trouver les textes à traduire {#find-untranslated-strings}

Sélectionnez votre langue sur la page [État des traductions](./translation-status). Chaque titre indique le nom du dictionnaire. Par exemple, traduisez les expressions de la rubrique `default` dans `default.json`. Le rapport recense les entrées dont la valeur est encore identique à la clé anglaise. Pour repérer une clé manquante ou corriger une traduction existante, recherchez directement l’expression dans le dictionnaire.

Si la traduction reprend volontairement le texte anglais, ajoutez ce texte à l’identique dans le tableau `excludes` du fichier `_settings.json` de la langue concernée. Par exemple, [le dictionnaire arabe exclut `Nova`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Ce tableau remplace l’ancien fichier `_excludes.json`.

## Vérifier et soumettre les modifications {#check-and-submit-your-changes}

Exécutez les [vérifications locales des dictionnaires](./contributing.md#run-local-checks) sur les fichiers modifiés. Ouvrez une pull request vers la branche `main` du dépôt [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona). Après la fusion, le workflow **Translation Status** met à jour les rapports dans `src/Library/statuses/`.
