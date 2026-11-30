---
title: "Versionshinweise"
description: "Versionierung und Plattformkompatibilität von Laravel-Lang."
---

## Versionierung und Kompatibilität {#versioning-and-compatibility}

Laravel-Lang folgt der semantischen Versionierung. Änderungen, die die Abwärtskompatibilität brechen, erfolgen in Hauptversionen. Dazu zählt auch der Wegfall der Kompatibilität mit einer Plattform. Die offiziellen Pakete verwenden dieselbe Versionsnummer. [Semantische Versionierung](https://semver.org/)

Mona 20.x benötigt PHP `^8.3`. Die Composer-Anforderungen erlauben die Installation mit Laravel 12 oder 13. Deine Laravel-Version erfordert unter Umständen eine neuere PHP-Version. Common benötigt über seine Abhängigkeiten außerdem die Erweiterungen `intl` und `json`.

Versions-Tags und Hinweise zu Patch-Versionen findest du unter [Mona-Releases](https://github.com/Laravel-Lang/mona/releases).

## Support-Richtlinie {#support-policy}

Laravel-Lang unterstützt eine kompatible Laravel-Version, solange Laravel sie pflegt. Das gilt auch für die Phase, in der Laravel nur noch Sicherheitskorrekturen veröffentlicht, denn diese Korrekturen können Laravel-Lang-Pakete betreffen. Die Spalte **Security Fixes Until** nennt für jede Version das Ende der Unterstützung. [Laravel-Support-Richtlinie](https://laravel.com/framework/docs/releases#support-policy)

## Verfügbarkeit der Pakete {#package-availability}

Der Export-Workflow aktualisiert `main` in den Paket-Repositories nach Pushes auf `main` in Mona. Bei der Veröffentlichung eines Mona-Release exportiert er dessen Tag in die Paket-Repositories.

Prüfe vor der Installation von `20.x` oder dem Upgrade, ob die benötigte Composer-Paketversion auf Packagist verfügbar ist. Das Mona-Release und die passenden Composer-Pakete können zu unterschiedlichen Zeiten erscheinen. [Läufe des Paketexports](https://github.com/Laravel-Lang/mona/actions/workflows/export-packages.yml)
