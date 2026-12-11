---
title: KI-Textübersetzung
description: Übersetze Texte mit dem Laravel AI SDK.
---

```bash
composer require laravel-lang/translator
```

Falls Laravel AI in deiner Anwendung noch nicht eingerichtet ist, veröffentliche die Konfiguration und lege den Standardanbieter für Text und seine Zugangsdaten fest. [Laravel AI konfigurieren](https://laravel.com/docs/ai-sdk#configuration)

```bash
php artisan vendor:publish --tag=ai-config
```

Übergebe den Ausgangstext und die Zielsprache als Name, Locale-Code, `Locale` oder `LocaleData`. Die Methode gibt einen String zurück. Die Zielsprache kann außerhalb der installierten Locales liegen.

```php
use LaravelLang\LocaleList\Locale;
use LaravelLang\Translator\Translator;

$translator = app(Translator::class);
$text = $translator->translate('Good morning', 'Italian');
$text = $translator->translate('Good morning', Locale::French);
```

## Automatische Modellübersetzungen {#automatic-model-translations}

Setze nach der Einrichtung von Laravel AI `LOCALIZATION_AUTO_TRANSLATE=true`. Beim Erstellen oder Aktualisieren eines Modells sendet Models geänderten, nicht leeren Text an den Anbieter und speichert die Übersetzungen für die übrigen installierten Locales. Änderungen desselben Felds im selben Speichervorgang haben Vorrang. Haben sich mehrere Locales geändert, verwendet Models zuerst die aktuelle Locale, dann die Fallback-Locale und schließlich die erste geänderte Locale mit Text. Bei einem Fehler des Anbieters wird der Datenbankvorgang zurückgerollt.

Übergib `auto_translate` als Speicheroption, um die automatische Übersetzung bei einem Speichervorgang zu überspringen.

```php
$article->save(['auto_translate' => false]);
```
