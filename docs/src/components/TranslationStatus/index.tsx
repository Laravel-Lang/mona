import {useEffect, useState} from "react";
import Translate from "@docusaurus/Translate";
import Admonition from "@theme/Admonition";
import locales from "@generated/translation-status/default/locales.json";
import styles from "../LocalePicker/styles.module.css";

const statusBaseUrl = "https://raw.githubusercontent.com/Laravel-Lang/mona/refs/heads/main/src/Library/statuses";

type UntranslatedStrings = Record<string, Record<string, string>>;
type Status = "loading" | "complete" | "error" | UntranslatedStrings;

function TranslationStatusResult({localeCode}: {localeCode: string}) {
    const [status, setStatus] = useState<Status>("loading");

    useEffect(() => {
        const controller = new AbortController();
        const {signal} = controller;

        async function loadStatus() {
            try {
                const response = await fetch(`${statusBaseUrl}/${encodeURIComponent(localeCode)}.json`, {signal});
                if (!response.ok && response.status !== 404) {
                    throw new Error(`Translation status request failed with HTTP ${response.status}`);
                }

                const nextStatus: Status = response.status === 404 ? "complete" : await response.json();
                if (!signal.aborted) {
                    setStatus(nextStatus);
                }
            } catch {
                if (!signal.aborted) {
                    setStatus("error");
                }
            }
        }

        void loadStatus();

        return () => controller.abort();
    }, [localeCode]);

    if (status === "loading") {
        return <p><Translate id="translationStatus.loading">Loading…</Translate></p>;
    }

    if (status === "complete") {
        return (
            <Admonition type="tip">
                <Translate id="translationStatus.complete">This locale is fully translated.</Translate>
            </Admonition>
        );
    }

    if (status === "error") {
        return <p><Translate id="translationStatus.error">Could not load the translation status. Please try again.</Translate></p>;
    }

    return Object.entries(status).map(([file, strings]) => (
        <section key={file}>
            <h2 dir="auto">{file}</h2>
            <ul>
                {Object.entries(strings).map(([key, value]) => <li key={key} dir="auto">{value}</li>)}
            </ul>
        </section>
    ));
}

export default function TranslationStatus() {
    const [localeCode, setLocaleCode] = useState("");

    return (
        <>
            <label className={styles.field}>
                <strong><Translate id="translationStatus.label">Language</Translate></strong>
                <select
                    className={styles.select}
                    value={localeCode}
                    onChange={(event) => setLocaleCode(event.currentTarget.value)}
                    aria-controls="translation-status-result"
                >
                    <option value=""><Translate id="translationStatus.placeholder">Select a language</Translate></option>
                    {locales.map(({code, english, native}) => (
                        <option key={code} value={code} dir="ltr">{`${english} - ${native}`}</option>
                    ))}
                </select>
            </label>

            <div id="translation-status-result" aria-live="polite">
                {localeCode && <TranslationStatusResult key={localeCode} localeCode={localeCode} />}
            </div>
        </>
    );
}
