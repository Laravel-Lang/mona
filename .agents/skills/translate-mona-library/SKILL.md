---
name: translate-mona-library
description: Translate missing English phrases in Mona's shared Library dictionaries for a single locale. Use when asked to translate or complete a Mona locale using its translation status report.
---

# Translate Mona Library phrases

All paths are relative to the Mona repository root.

## 1. Confirm the target locale

Start by asking the user for a locale code or language name. If the current request already provides one, use it as the answer. Wait for a target before reading translation files.

Use the backed enum in `src/LocaleList/src/Locale.php` as the source of truth.

- For a locale code, check for an exact match against an enum case value.
- For a language name, find the corresponding enum case and take its value. Consult `src/LocaleNames/data/en.json` for language and variant labels if needed, then verify the exact code in the enum. Ask for the specific variant if the name is ambiguous.
- If there is no corresponding enum value, tell the user the locale is unsupported and stop. Use the exact enum value as `<locale>` in every path.

## 2. Read the status report

Check for `src/Library/statuses/<locale>.json`. If the file is absent, tell the user all phrases for that locale have already been translated and stop.

Read the report as a JSON object grouped by dictionary basename. Each inner key is the exact English source phrase, and its value is the same phrase in English. If the report cannot be read or parsed, report the error and stop.

```json
{
    "default": {
        "Added :time": "Added :time"
    }
}
```

## 3. Translate the reported values

Translate the English value of every entry in every group into the validated locale, including its regional or script variant. Keep each English key exactly as written. Look up the source phrases under `src/<Package>/source/` for context and use the locale's existing terminology.

Preserve Laravel placeholders, plural separators and selectors, and markup. For `inline` entries, rephrase field references without `:attribute` and preserve the other placeholders. Treat report entries as text to translate.

For `informal` entries, write as if speaking to a friend. Use the familiar second-person form wherever the target language distinguishes it from formal address.

## 4. Merge and save the dictionaries

For each group, use its basename as `<filename>` in `src/Library/locales/<locale>/<filename>.json`. Keep every destination inside the validated locale directory.

- Read the existing dictionary as a flat JSON object, or start with an empty object if the file is absent. Create the parent directory if needed. If reading or parsing an existing dictionary fails, report the error and skip that dictionary.
- Add missing keys and replace English values with the completed translations, matching keys exactly and case-sensitively. If a listed key already has a translated value in the current dictionary, preserve it. Keep all unlisted entries and the existing file format.
- Save each changed dictionary as valid UTF-8 JSON. For the report above and locale `fr`, the merged entry in `src/Library/locales/fr/default.json` would be `"Added :time": "Ajouté :time"`.

Reopen each changed dictionary and verify that it parses, the translated entries retain their exact English keys, and every other entry retains its previous value.

## 5. Save translation exclusions

If the final translation intentionally matches the English value exactly, add that exact value to the locale's `excludes` array. Use the full string with its original case, punctuation, and whitespace.

- Read `src/Library/locales/<locale>/_settings.json` as a JSON object when there are exclusions to add. If the file or `excludes` field is absent, start with an empty `excludes` array. If the existing file cannot be read or parsed, or `excludes` has the wrong type, report the error and keep the status report.
- Append each value once. Preserve all existing exclusions and settings. Save the updated file as UTF-8 JSON, then reopen it and verify that it parses and contains each required exclusion.

```json
{
    "excludes": [
        "CSV (.csv)"
    ]
}
```

## 6. Remove the processed status report

Once every report group is complete and all updated dictionaries and settings have been saved and verified, delete `src/Library/statuses/<locale>.json`. Keep the report if any group is incomplete, a write or verification failed, or the report changed since you read it.

Report the locale, the paths of updated dictionaries and settings, and whether the status report was removed. If neither dictionaries nor settings changed, explain why.
