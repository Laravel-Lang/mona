import Link from "@docusaurus/Link";
import Translate, {translate} from "@docusaurus/Translate";
import {PageMetadata} from "@docusaurus/theme-common";
import type {Props} from "@theme/NotFound/Content";

import styles from "./styles.module.css";

export default function NotFoundContent({className}: Props) {
    const title = translate({id: "theme.NotFound.title", message: "Page Not Found"});
    const description = translate({
        id: "notFound.description",
        message: "This page may have moved or the address may have changed.",
    });

    return (
        <>
            <PageMetadata title={title} description={description} />
            <main className={className ? `${styles.page} ${className}` : styles.page} aria-labelledby="not-found-title">
                <div className={styles.content}>
                    <div className={styles.status} aria-hidden="true">
                        <span>4</span>
                        <span className={styles.zero}>0</span>
                        <span>4</span>
                    </div>
                    <h1 id="not-found-title">{title}</h1>
                    <p>{description}</p>
                    <Link className={`button button--primary button--lg ${styles.backLink}`} to="/">
                        <span aria-hidden="true">←</span>
                        <Translate id="notFound.backHome">Back to home</Translate>
                    </Link>
                </div>
            </main>
        </>
    );
}
