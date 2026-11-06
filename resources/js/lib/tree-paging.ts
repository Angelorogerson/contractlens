import type { TreeNode } from '@/types/contractlens';

/** Seitengröße des Baums; entspricht `contractlens.tree.page_size` auf dem Server (OP-5). */
export const TREE_PAGE_SIZE = 200;

/** Stand einer Ebene: geladene Knoten, Offset der nächsten Seite (null = vollständig) und Gesamtzahl, falls bekannt. */
export type TreeLevel = {
    nodes: TreeNode[];
    next: number | null;
    total: number | null;
};

/** Antwort von `apis.tree` (ältere Server ohne Paging liefern nur `nodes`). */
export type TreePageResponse = {
    nodes: TreeNode[];
    truncated?: boolean;
    next?: number | null;
    has_more?: boolean;
    total?: number;
};

/**
 * Erste Ebene aus der Prop `roots`: Die Seite liefert höchstens eine Seite Wurzeln. Ist sie voll,
 * kann es weitere geben; ohne Angabe vom Server wird das nur vermutet und beim Nachladen geklärt.
 */
export function initialRootLevel(
    roots: TreeNode[],
    hasMore?: boolean,
    pageSize: number = TREE_PAGE_SIZE,
): TreeLevel {
    const more = hasMore ?? roots.length >= pageSize;

    return {
        nodes: roots,
        next: more ? roots.length : null,
        total: more ? null : roots.length,
    };
}

/** Ebene aus der ersten Antwort für einen Elternknoten. */
export function levelFromResponse(response: TreePageResponse): TreeLevel {
    return appendPage({ nodes: [], next: null, total: null }, response);
}

/** Hängt eine weitere Seite an; doppelte Knoten (z. B. Doppelklick) werden übersprungen. */
export function appendPage(
    level: TreeLevel,
    response: TreePageResponse,
): TreeLevel {
    const seen = new Set(level.nodes.map((n) => n.location));
    const nodes = [
        ...level.nodes,
        ...response.nodes.filter((n) => !seen.has(n.location)),
    ];
    const hasMore = response.has_more ?? false;

    return {
        nodes,
        next: hasMore ? (response.next ?? nodes.length) : null,
        total: response.total ?? (hasMore ? null : nodes.length),
    };
}

/** aria-setsize: Gesamtzahl, wenn bekannt; -1 (unbekannt) solange weitere Seiten möglich sind. */
export function setSizeOf(level: TreeLevel): number {
    if (level.total !== null) {
        return level.total;
    }

    return level.next === null ? level.nodes.length : -1;
}
