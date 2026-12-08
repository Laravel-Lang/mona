---
title: "Übersetzungen verwalten"
description: "Füge Anwendungs- und Paketübersetzungen mit dem Mona-Publisher hinzu, aktualisiere oder entferne sie."
---

Die offiziellen Übersetzungspakete enthalten den Publisher. Seine Artisan-Befehle schreiben PHP- und JSON-Übersetzungen in das Sprachverzeichnis der Anwendung, üblicherweise `lang/`. Paketspezifische Dateien können auch unter `lang/vendor/` geschrieben werden.

Führe die Artisan-Befehle im Stammverzeichnis der Anwendung aus. `lang_path()` bestimmt das Sprachverzeichnis.

Wähle mit `useLangPath()` in der Laravel-Anwendung, die Artisan ausführt, das eigene Übersetzungsverzeichnis des Moduls innerhalb des Projekts als Veröffentlichungsziel aus. Registriere den Namespace des Moduls, um Übersetzungen aus diesem Verzeichnis zu laden.

Mona beschränkt seine Dateivorgänge in Laravel auf das tatsächliche Verzeichnis von `base_path()`. Die Übersetzungsverzeichnisse der Anwendung und registrierter Module sowie Composer-Quellen müssen sich physisch im Projekt befinden. Der Publisher verwaltet seine Sperren in `storage_path('app/framework')`.

Weise das Ergebnis von `create()` in der vorhandenen Datei `bootstrap/app.php` der Variablen `$app` zu. Aktiviere vor der Rückgabe die Pfadprüfung für PHP- und JSON-Übersetzungen, die der Standard-Dateiloader von Laravel lädt. Die Prüfung löst symbolische Links und Windows-Verzeichnisverknüpfungen auf.

```php
\LaravelLang\Filesystem\TranslationLoader::protect($app);

return $app;
```

Verwende diese Einrichtung sowohl mit dem Übersetzungsdienst von Laravel als auch mit dem JSON-Fallback von Mona. Mit dem Standard-Dateiloader gelten die Prüfungen für `__()`, `Lang` und die direkte Verwendung von `translation.loader`.

PHP führt Übersetzungsdateien mit den Rechten des Anwendungsprozesses aus. Verwende vertrauenswürdige PHP-Übersetzungsdateien und konfiguriere die Prozessisolierung bei der Bereitstellung. Eigene Übersetzungs-Loader setzen ihre Dateizugriffsregeln selbst durch.

## Locales hinzufügen {#add-locales}

Gib einen oder mehrere [Locale-Codes](./available-locales.md) an und trenne sie durch Leerzeichen. Du kannst konfigurierte Aliasse eingeben. Die generierten Dateien verwenden kanonische Codes.

```bash
php artisan lang:add fr de_CH
```

Der Befehl erstellt die Locale-Verzeichnisse und aktualisiert dann **alle installierten Locales**, einschließlich der aktuellen Locale und der Fallback-Locale der Anwendung. Ohne Argumente fragt er, ob er alle unterstützten Locales installieren soll. Übergib in automatisierten Abläufen die Codes ausdrücklich.

Bei einem unbekannten Code bricht der Befehl ab, bevor er Verzeichnisse anlegt.

## Übersetzungen aktualisieren {#update-translations}

```bash
php artisan lang:update
```

`lang:update` aktualisiert alle installierten Locales und akzeptiert keine Locale-Codes als Argumente.

Der Publisher ermittelt Locales anhand der aktuellen Locale und der Fallback-Locale der Anwendung, der Dateien oder Verzeichnisse direkt im Sprachverzeichnis sowie der JSON-Dateien unter `lang/vendor/<package>/`. Ein PHP-Übersetzungsverzeichnis eines Drittanbieters allein zählt nicht als Installation einer Locale. Verwende `lang:add` für diese Locale, um ihr Anwendungsverzeichnis anzulegen.

Übersetzungspakete geben unterstützte Pakete, Versionen und Zieldateien in [Plugin-Manifesten](./plugins.md) an. Der Publisher kombiniert die gemeinsamen Wörterbücher und die Paketwörterbücher und führt ihre Übersetzungen mit jeder Zieldatei zusammen. Dabei behält er andere Schlüssel bei und ersetzt übereinstimmende Schlüssel, auch numerische. Ändert sich der Wert eines PHP-Schlüssels in der Quelle von einer Zeichenkette zu einem Array oder umgekehrt, ersetzt der Publisher den vorhandenen Wert vollständig. Fehlt ein Text in den Wörterbüchern, schreibt der Publisher den Quelltext. Lege eigene Überschreibungen in separaten Übersetzungsdateien ab oder [schließe](./configure.md#skip-files-and-force-integrations) die von dir selbst gepflegten generierten Ziele aus.

Beim Aktualisieren eines verschachtelten JSON-Objekts behält der Publisher Eigenschaften bei, die in der Aktualisierung fehlen. Wenn beispielsweise `open` in `menu` aktualisiert wird, bleibt eine benutzerdefinierte Eigenschaft `tooltip` erhalten.

In generierten PHP-Übersetzungsdateien schreibt der Publisher alle Schlüssel ausdrücklich als Zeichenketten, auch numerische Schlüssel wie `'404'`. Beim Laden der Datei wandelt PHP einen Schlüssel wie `'404'` in die Ganzzahl `404` um. In einem nicht leeren verschachtelten PHP-Array erhält jeder Eintrag eine eigene Zeile. JSON-Übersetzungswörterbücher werden auf jeder Ebene als Objekte mit Zeichenkettenschlüsseln geschrieben, auch bei aufeinanderfolgenden numerischen Schlüsseln.

In den `validation.php`-Dateien der Anwendung setzt der Publisher die Schlüssel `custom` und `attributes` auf oberster Ebene in dieser Reihenfolge ans Ende, sofern sie vorhanden sind. Die übrigen Schlüssel auf oberster Ebene werden alphabetisch sortiert.

Beim Veröffentlichen oder Aktualisieren der `validation.php`-Dateien der Anwendung und der Pakete entfernt der Publisher den Laravel-Beispieleintrag `custom.attribute-name.rule-name`, wenn sein Wert `custom-message` ist. Andere benutzerdefinierte Meldungen bleiben erhalten. Ist `custom` nach dem Entfernen des Beispiels leer, lässt der Publisher den Schlüssel weg.

Führe `lang:update` nach Änderungen an Composer-Abhängigkeiten oder [Veröffentlichungseinstellungen](./configure.md) aus. Prüfe die generierten Änderungen.

Führe in einem frischen Checkout vor dem Veröffentlichen `composer install` aus. Liefere die generierten Dateien mit der Anwendung aus oder erstelle sie bei der Bereitstellung, sofern das Sprachverzeichnis beschreibbar ist. Wenn die Dateien fehlen, führe `php artisan lang:add fr de_CH --no-interaction` mit den benötigten Codes aus. Aktualisiere vorhandene Dateien mit `php artisan lang:update --no-interaction`.

Publisher prüft die Pfade aus dem Manifest vor dem Lesen und Schreiben. Verwende Pfade im Paketverzeichnis `source/` und im Sprachverzeichnis der Anwendung. Bei einem Fehler meldet die Veröffentlichung das Problem und behält die bisherigen Übersetzungsdateien bei.

## Locales entfernen {#remove-locales}

```bash
php artisan lang:rm de_CH
```

Übergib die kanonischen Codes oder die konfigurierten Aliasse.

Der Befehl löscht das Verzeichnis mit dem kanonischen Locale-Code und die zugehörige JSON-Datei im Stamm des Sprachverzeichnisses und in jedem direkten Paketverzeichnis `lang/vendor/<package>/`. Eigene Dateien in den gelöschten Locale-Verzeichnissen werden dabei ebenfalls entfernt. Die aktuelle Locale und die Fallback-Locale sind geschützt. Ohne Argumente fragt der Befehl, ob er alle ungeschützten Locales entfernen soll, und schlägt „Nein“ als Standard vor. Der Befehl entfernt die Verknüpfung eines Locale-Verzeichnisses, wenn sie in das Projekt zeigt. Zeigt eine Verknüpfung aus dem Projekt hinaus, bricht der Befehl ab, bevor er Dateien löscht.

Der Befehl meldet für jede Locale `DONE`, `PROTECTED`, `INVALID`, `SKIP` oder `FAILED`. Bleibt eine Datei oder ein Verzeichnis nach dem Löschversuch bestehen, gibt der Befehl den Pfad und einen Fehlercode aus. Prüfe den Status jeder Locale, da bei `PROTECTED`, `INVALID` oder `SKIP` der Exit-Code weiterhin Erfolg anzeigen kann.

## Artisan-Befehle finden {#find-the-artisan-commands}

Prüfe mit `php artisan help lang:add`, ob der Befehl registriert ist. Falls er fehlt, prüfe die Installation mit `composer show laravel-lang/publisher` und führe `php artisan package:discover` aus. Falls die automatische Erkennung für Config und Publisher abgeschaltet ist, registriere `LaravelLang\Config\LangConfigServiceProvider::class` und `LaravelLang\Publisher\LangPublisherServiceProvider::class` in `bootstrap/providers.php`.

## JSON-Fallback {#json-fallback}

`laravel-lang/json-fallback` ergänzt bei fehlendem JSON-Schlüssel eine Suche im JSON der Fallback-Locale vor der Suche in PHP-Übersetzungen. Das Paket ist in Common enthalten. Für eine separate Installation führe `composer require laravel-lang/json-fallback` aus.

Füge `LaravelLang\JsonFallback\LangJsonFallbackServiceProvider::class` in `bootstrap/providers.php` zu den Providern der Anwendung hinzu. Falls die Anwendung `Illuminate\Translation\TranslationServiceProvider` ausdrücklich aufführt, ersetze diesen Eintrag durch den Mona-Provider. [Provider-Registrierung in Laravel](https://laravel.com/docs/13.x/providers#registering-providers)

Wenn Französisch die aktuelle Locale und Englisch die Fallback-Locale ist, kann ein fehlender Schlüssel aus `lang/fr.json` jetzt zu seinem Wert in `lang/en.json` aufgelöst werden.

Verwende `Lang::get($key, fallback: false)` über die Fassade `Illuminate\Support\Facades\Lang`, um nur in der angefragten Locale zu suchen.

Wenn `trans_choice()` eine Übersetzung im Fallback-JSON findet, wählt die Funktion die Pluralform nach den Regeln der Fallback-Locale aus.
