/**
 * Spiegel der PHP-Location-Grammatik (8.4.1), damit Client und Server beim Präfixvergleich
 * nicht auseinanderlaufen. Über Impact und Urteil entscheidet trotzdem nur der Server.
 */
export const SEP = ' › ';

const OP_KEY = /^[A-Z]+ \/\S*$/;

export function segments(location: string): string[] {
    const index = location.indexOf(SEP);
    const op = index === -1 ? location : location.slice(0, index);

    if (!OP_KEY.test(op)) {
        throw new Error('spec.location.invalid');
    }

    const result = [op];

    if (index === -1) {
        return result;
    }

    const section = location.slice(index + SEP.length);

    if (section === '') {
        throw new Error('spec.location.invalid');
    }

    for (const piece of section.split('.')) {
        let name = piece;
        let arrays = 0;

        while (name.endsWith('[]')) {
            name = name.slice(0, -2);
            arrays++;
        }

        if (name === '' && arrays === 0) {
            throw new Error('spec.location.invalid');
        }

        if (name !== '') {
            result.push(name);
        }

        for (let i = 0; i < arrays; i++) {
            result.push('[]');
        }
    }

    return result;
}

export function opKey(location: string): string {
    return segments(location)[0];
}

/** Segment-Präfix, gleich lang zählt mit; reiner Zeichenketten-Präfix genügt nicht (items ≠ itemsCount). */
export function isPrefix(a: string, b: string): boolean {
    const sa = segments(a);
    const sb = segments(b);

    return (
        sa.length <= sb.length && sa.every((segment, i) => sb[i] === segment)
    );
}
