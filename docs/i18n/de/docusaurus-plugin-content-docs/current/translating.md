---
title: Dateien in Mona übersetzen
description: "Erfahre, wie du zu einem Laravel-Schlüssel den englischen Originaltext findest und seine Übersetzung in den gemeinsamen Wörterbüchern von Mona ergänzt oder korrigierst."
---

Um eine Meldung wie `validation.required` zu korrigieren, öffne unter [`src/Library/locales/`](https://github.com/Laravel-Lang/mona/tree/main/src/Library/locales) das JSON-Wörterbuch für deinen [Locale-Code](./available-locales.md). Bei PHP- und JSON-Dateien verwendet Mona den **vollständigen englischen Text** als Schlüssel. Aus diesen Übersetzungen erzeugt Mona in deiner Laravel-Anwendung unter anderem die Datei `lang/ar/validation.php`.

## Den englischen Text finden {#find-the-english-phrase}

1. Suche die Vorlage unter `src/<Package>/source/`. Für Laravel und seine offiziellen Pakete zeigt dir [`src/Lang/laravel_lang.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/laravel_lang.json), welche Quelldatei zu deiner Version gehört.
2. Öffne für `validation.required` in Laravel 13.x die Datei [`src/Lang/source/framework/13.x/validation.php`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/validation.php) und suche nach `required`.

```php
'required' => 'The :attribute field is required.',
```

Kopiere den Wert `The :attribute field is required.` genau so, einschließlich des Platzhalters und des Punkts am Ende. Bei einer JSON-Quelldatei wie [`framework.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Lang/source/framework/13.x/framework.json) verwendest du direkt den englischen Text, zum Beispiel `Login`.

## Das Wörterbuch bearbeiten {#edit-the-dictionary}

Suche in `src/Library/locales/<locale>/default.json` nach dem englischen Text. Ändere nur den übersetzten Wert. Fehlt der Eintrag, füge ihn mit dem englischen Originaltext als Schlüssel hinzu. Melde Tippfehler im Original dem jeweiligen Ursprungsprojekt.

Für Arabisch enthält [`src/Library/locales/ar/default.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/default.json) die Standardmeldung mit dem Feldnamen. Dieses Wörterbuch ersetzt die früheren Dateien `php.json` und `json.json`.

```json
{
  "Login": "تسجيل الدخول",
  "The :attribute field is required.": "حقل :attribute مطلوب."
}
```

Verwende für eine Meldung ohne Feldnamen **denselben Schlüssel** in [`src/Library/locales/ar/inline.json`](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/inline.json). Das Wörterbuch für diesen [Übersetzungsstil](./configure.md#translation-styles) ersetzt `php-inline.json` und `json-inline.json`. Lasse `:attribute` nur im übersetzten Wert weg.

```json
{
  "The :attribute field is required.": "هذا الحقل مطلوب."
}
```

Behalte alle anderen Platzhalter wie `:other` und `:count` sowie Pluralformen, Trennzeichen und Markup bei. Die Tests vergleichen Namen und Häufigkeit der Platzhalter unabhängig von Reihenfolge und Groß- und Kleinschreibung.

## Unübersetzte Texte finden {#find-untranslated-strings}

Wähle auf der Seite [Übersetzungsstatus](./translation-status) deine Sprache aus. Jede Überschrift benennt ein Wörterbuch. Übersetze zum Beispiel die unter `default` aufgeführten Texte in `default.json`. Der Bericht listet Einträge auf, deren Wert noch mit dem englischen Schlüssel übereinstimmt. Suche direkt im Wörterbuch nach dem Text, um fehlende Schlüssel zu finden oder bestehende Übersetzungen zu korrigieren.

Wenn die Übersetzung absichtlich dem englischen Original entspricht, trage den genauen Text in das Array `excludes` in der Datei `_settings.json` der jeweiligen Locale ein. [Im arabischen Wörterbuch ist zum Beispiel `Nova` ausgeschlossen](https://github.com/Laravel-Lang/mona/blob/main/src/Library/locales/ar/_settings.json). Das Array ersetzt die frühere Datei `_excludes.json`.

## Änderungen prüfen und einreichen {#check-and-submit-your-changes}

Führe für die geänderten Dateien die [lokalen Wörterbuchprüfungen](./contributing.md#run-local-checks) aus. Erstelle im Repository [Laravel-Lang/mona](https://github.com/Laravel-Lang/mona) einen Pull Request für den Branch `main`. Nach dem Merge aktualisiert der Workflow **Translation Status** die Berichte unter `src/Library/statuses/`.
