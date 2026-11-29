import assert from "node:assert/strict";
import {readFile} from "node:fs/promises";
import {resolve} from "node:path";
import type {LoadContext, Plugin} from "@docusaurus/types";

type LocaleNames = Partial<Record<string, {localized: string}>>;

export default function translationStatus({siteDir}: LoadContext): Plugin {
    const enumPath = resolve(siteDir, "../src/LocaleList/src/Locale.php");
    const englishPath = resolve(siteDir, "../src/LocaleNames/data/en.json");
    const nativePath = resolve(siteDir, "../src/LocaleNames/data/_native.json");

    return {
        name: "translation-status",
        getPathsToWatch: () => [enumPath, englishPath, nativePath],
        async loadContent() {
            const [source, englishJson, nativeJson] = await Promise.all([
                readFile(enumPath, "utf8"),
                readFile(englishPath, "utf8"),
                readFile(nativePath, "utf8"),
            ]);
            const englishNames: LocaleNames = JSON.parse(englishJson);
            const nativeNames: LocaleNames = JSON.parse(nativeJson);
            const codes = Array.from(source.matchAll(/^\s*case \w+\s*=\s*'(\w+)'\s*;/gm), ([, code]) => code);
            assert(codes.length > 0, `No locale codes found in ${enumPath}`);

            return codes.map((code) => {
                const english = englishNames[code]?.localized;
                const native = nativeNames[code]?.localized;
                assert(english && native, `Missing English or native name for locale ${code}`);

                return {code, english, native};
            }).sort((left, right) => left.english.localeCompare(right.english, "en"));
        },
        async contentLoaded({content, actions}) {
            await actions.createData("locales.json", JSON.stringify(content));
        },
    };
}
