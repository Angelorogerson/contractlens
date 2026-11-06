import type { SVGAttributes } from 'react';

/**
 * ContractLens-Bildmarke: eine Linse über zwei Zeilen einer Spezifikation – die obere unverändert,
 * die untere mit einer Unterbrechung (die Änderung, die die Linse findet).
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={2}
            strokeLinecap="round"
            strokeLinejoin="round"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            {...props}
        >
            <circle cx="10" cy="10" r="6.5" />
            <path d="m15 15 5.5 5.5" />
            <path d="M6.5 8.5h7" />
            <path d="M6.5 11.5h2.5M11.5 11.5h2" />
        </svg>
    );
}
