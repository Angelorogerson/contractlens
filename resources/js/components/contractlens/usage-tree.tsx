import { ChevronRight, Square, SquareCheck, SquareMinus } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Skeleton } from '@/components/ui/skeleton';
import { t } from '@/i18n';
import {
    appendPage,
    initialRootLevel,
    levelFromResponse,
    setSizeOf,
} from '@/lib/tree-paging';
import type { TreeLevel, TreePageResponse } from '@/lib/tree-paging';
import { isLockedByAncestor, stateOf, toggle } from '@/lib/tree-selection';
import { cn } from '@/lib/utils';
import { tree } from '@/routes/apis';
import type { TreeNode } from '@/types/contractlens';

type Row = {
    node: TreeNode;
    level: number;
    parent: string | null;
    setsize: number;
    posinset: number;
};

export async function fetchTree(
    apiSlug: string,
    query: { parent?: string; offset?: number } | { q: string },
): Promise<TreePageResponse> {
    const response = await fetch(tree.url(apiSlug, { query }), {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`tree ${response.status}`);
    }

    return response.json();
}

const checkIcons = {
    checked: SquareCheck,
    mixed: SquareMinus,
    unchecked: Square,
};

/** Stabile, ID-taugliche Kennung einer Location (für aria-labelledby). */
function labelKey(location: string): string {
    let hash = 0;

    for (let i = 0; i < location.length; i++) {
        hash = (hash * 31 + location.charCodeAt(i)) | 0;
    }

    return (hash >>> 0).toString(36);
}

/** Schlüssel der ersten Ebene in den Seiten-Zuständen (Locations sind nie leer). */
const ROOT = '';

/**
 * Baumauswahl der Nutzung nach APG Tree View (10.4.7): role tree/treeitem/group, roving tabindex,
 * ↑/↓, →/←, Pos1/Ende, Leertaste; Kinder werden beim Aufklappen nachgeladen und zwischengespeichert.
 * Große Ebenen kommen seitenweise (OP-5): „Mehr laden“ hängt die nächste Seite an, setzt den Fokus auf
 * den ersten neuen Eintrag und meldet das Ergebnis über eine Live-Region.
 */
export function UsageTree({
    apiSlug,
    roots,
    selected,
    onChange,
    rootsHasMore,
}: {
    apiSlug: string;
    /** Erste Seite der Wurzeln (höchstens `TREE_PAGE_SIZE`). */
    roots: TreeNode[];
    selected: string[];
    onChange: (selected: string[]) => void;
    /** Ob es weitere Wurzeln gibt; ohne Angabe gilt eine volle erste Seite als „vielleicht mehr“. */
    rootsHasMore?: boolean;
}) {
    const [levels, setLevels] = useState<Map<string, TreeLevel>>(new Map());
    const [extraRoots, setExtraRoots] = useState<{
        base: string;
        level: TreeLevel;
    } | null>(null);
    const [expanded, setExpanded] = useState<Set<string>>(new Set());
    const [loading, setLoading] = useState<Set<string>>(new Set());
    const [failed, setFailed] = useState<Set<string>>(new Set());
    const [loadingMore, setLoadingMore] = useState<Set<string>>(new Set());
    const [moreFailed, setMoreFailed] = useState<Set<string>>(new Set());
    const [announcement, setAnnouncement] = useState('');
    const [focused, setFocused] = useState<string | null>(
        roots[0]?.location ?? null,
    );
    const refs = useRef(new Map<string, HTMLLIElement>());
    const moveFocus = useRef(false);

    // Nachgeladene Wurzelseiten gelten nur, solange die erste Seite dieselbe ist (z. B. nach dem Speichern)
    const rootsBase = `${roots.length}:${roots[0]?.location ?? ''}`;
    const rootLevel =
        extraRoots?.base === rootsBase
            ? extraRoots.level
            : initialRootLevel(roots, rootsHasMore);
    const levelOf = (key: string): TreeLevel | undefined =>
        key === ROOT ? rootLevel : levels.get(key);

    useEffect(() => {
        if (moveFocus.current && focused !== null) {
            refs.current.get(focused)?.focus();
            moveFocus.current = false;
        }
    }, [focused, expanded, levels, extraRoots]);

    const load = useCallback(
        async (location: string) => {
            setLoading((s) => new Set(s).add(location));
            setFailed((s) => without(s, location));

            try {
                const response = await fetchTree(apiSlug, {
                    parent: location,
                });
                setLevels((m) =>
                    new Map(m).set(location, levelFromResponse(response)),
                );
            } catch {
                setFailed((s) => new Set(s).add(location));
            } finally {
                setLoading((s) => without(s, location));
            }
        },
        [apiSlug],
    );

    const loadMore = async (key: string) => {
        const level = levelOf(key);

        if (!level || level.next === null || loadingMore.has(key)) {
            return;
        }

        setLoadingMore((s) => new Set(s).add(key));
        setMoreFailed((s) => without(s, key));

        try {
            const response = await fetchTree(
                apiSlug,
                key === ROOT
                    ? { offset: level.next }
                    : { parent: key, offset: level.next },
            );
            const next = appendPage(level, response);

            if (key === ROOT) {
                setExtraRoots({ base: rootsBase, level: next });
            } else {
                setLevels((m) => new Map(m).set(key, next));
            }

            const added = next.nodes.length - level.nodes.length;

            if (added > 0) {
                setAnnouncement(
                    t('pages.consumer.load_more_done', {
                        count: added,
                        shown: next.nodes.length,
                        total: next.total ?? next.nodes.length,
                    }),
                );
                moveFocus.current = true;
                setFocused(next.nodes[level.nodes.length].location);
            }
        } catch {
            setMoreFailed((s) => new Set(s).add(key));
        } finally {
            setLoadingMore((s) => without(s, key));
        }
    };

    const setOpen = (node: TreeNode, open: boolean) => {
        setExpanded((s) => {
            const next = new Set(s);

            if (open) {
                next.add(node.location);
            } else {
                next.delete(node.location);
            }

            return next;
        });

        if (open && !levels.has(node.location) && !loading.has(node.location)) {
            void load(node.location);
        }
    };

    const rows: Row[] = [];
    const walk = (level: TreeLevel, depth: number, parent: string | null) =>
        level.nodes.forEach((node, i) => {
            rows.push({
                node,
                level: depth,
                parent,
                setsize: setSizeOf(level),
                posinset: i + 1,
            });

            const kids = levels.get(node.location);

            if (expanded.has(node.location) && kids) {
                walk(kids, depth + 1, node.location);
            }
        });
    walk(rootLevel, 1, null);

    const select = (node: TreeNode) => {
        if (!isLockedByAncestor(selected, node.location)) {
            onChange(toggle(selected, node.location));
        }
    };

    const onKeyDown = (event: KeyboardEvent) => {
        // Eigene Buttons im Baum (z. B. „Erneut versuchen“, „Mehr laden“) behalten ihre normale Tastaturbedienung
        if (
            event.target !== event.currentTarget &&
            (event.target as HTMLElement).closest('button')
        ) {
            return;
        }

        const index = rows.findIndex((r) => r.node.location === focused);
        const row = rows[index];

        if (!row) {
            return;
        }

        const focusRow = (target: Row | undefined) => {
            if (target) {
                moveFocus.current = true;
                setFocused(target.node.location);
            }
        };

        switch (event.key) {
            case 'ArrowDown':
                focusRow(rows[index + 1]);
                break;
            case 'ArrowUp':
                focusRow(rows[index - 1]);
                break;
            case 'Home':
                focusRow(rows[0]);
                break;
            case 'End':
                focusRow(rows[rows.length - 1]);
                break;
            case 'ArrowRight':
                if (!row.node.has_children) {
                    break;
                }

                if (!expanded.has(row.node.location)) {
                    setOpen(row.node, true);
                } else if (rows[index + 1]?.parent === row.node.location) {
                    focusRow(rows[index + 1]);
                }

                break;
            case 'ArrowLeft':
                if (row.node.has_children && expanded.has(row.node.location)) {
                    setOpen(row.node, false);
                } else {
                    focusRow(rows.find((r) => r.node.location === row.parent));
                }

                break;
            case ' ':
                select(row.node);
                break;
            case 'Enter':
                if (row.node.has_children) {
                    setOpen(row.node, !expanded.has(row.node.location));
                }

                break;
            default:
                return;
        }

        event.preventDefault();
    };

    /** Zeile „Mehr laden“ am Ende einer unvollständigen Ebene (Tab-erreichbarer Button im Baum). */
    const renderMore = (key: string, level: TreeLevel, depth: number) => {
        if (level.next === null) {
            return null;
        }

        const busy = loadingMore.has(key);

        return (
            <li
                role="none"
                className="flex flex-wrap items-center gap-2 py-1 text-sm"
                style={{ paddingLeft: `${(depth - 1) * 1.25 + 0.5}rem` }}
            >
                <button
                    type="button"
                    aria-disabled={busy || undefined}
                    onClick={() => void loadMore(key)}
                    className="rounded-sm px-1 text-primary underline underline-offset-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-disabled:opacity-60"
                >
                    {level.total !== null
                        ? t('pages.consumer.load_more_count', {
                              shown: level.nodes.length,
                              total: level.total,
                          })
                        : t('pages.consumer.load_more')}
                </button>
                {busy && <Skeleton className="h-4 w-24" />}
                {moreFailed.has(key) && (
                    <span className="text-red-600 dark:text-red-400">
                        {t('pages.consumer.load_error')}
                    </span>
                )}
            </li>
        );
    };

    const renderNodes = (level: TreeLevel, depth: number) =>
        level.nodes.map((node, i) => {
            const state = stateOf(selected, node.location);
            const locked = isLockedByAncestor(selected, node.location);
            const open = expanded.has(node.location);
            const kids = levels.get(node.location);
            const CheckIcon = checkIcons[state];
            const labelId = `tree-label-${labelKey(node.location)}`;

            return (
                <li
                    key={node.location}
                    aria-labelledby={labelId}
                    ref={(el) => {
                        if (el) {
                            refs.current.set(node.location, el);
                        } else {
                            refs.current.delete(node.location);
                        }
                    }}
                    role="treeitem"
                    aria-level={depth}
                    aria-setsize={setSizeOf(level)}
                    aria-posinset={i + 1}
                    aria-expanded={node.has_children ? open : undefined}
                    aria-checked={
                        state === 'checked'
                            ? true
                            : state === 'mixed'
                              ? 'mixed'
                              : false
                    }
                    aria-disabled={locked || undefined}
                    tabIndex={focused === node.location ? 0 : -1}
                    onFocus={(e) => {
                        if (e.target === e.currentTarget) {
                            setFocused(node.location);
                        }
                    }}
                    className="rounded-md outline-none focus-visible:[&>div]:ring-2 focus-visible:[&>div]:ring-ring"
                >
                    <div
                        onClick={(e) => {
                            e.stopPropagation();
                            setFocused(node.location);
                            select(node);
                        }}
                        style={{ paddingLeft: `${(depth - 1) * 1.25}rem` }}
                        className={cn(
                            'flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-accent/50',
                            locked && 'cursor-default opacity-70',
                        )}
                    >
                        <span
                            aria-hidden="true"
                            onClick={(e) => {
                                e.stopPropagation();
                                setFocused(node.location);

                                if (node.has_children) {
                                    setOpen(node, !open);
                                }
                            }}
                            className="inline-flex size-5 shrink-0 items-center justify-center"
                        >
                            {node.has_children && (
                                <ChevronRight
                                    className={cn(
                                        'size-4 transition-transform duration-150',
                                        open && 'rotate-90',
                                    )}
                                />
                            )}
                        </span>
                        <CheckIcon
                            aria-hidden="true"
                            className={cn(
                                'size-4 shrink-0',
                                state !== 'unchecked' && 'text-primary',
                            )}
                        />
                        <span
                            id={labelId}
                            className={cn(
                                'break-all',
                                node.kind === 'operation' &&
                                    'font-mono font-medium',
                            )}
                        >
                            {node.label}
                        </span>
                        {node.type && (
                            <span className="font-mono text-xs text-muted-foreground">
                                {node.type}
                            </span>
                        )}
                    </div>
                    {open && (
                        <ul role="group">
                            {loading.has(node.location) && (
                                <li
                                    role="none"
                                    className="flex flex-col gap-1 py-1"
                                    style={{
                                        paddingLeft: `${depth * 1.25}rem`,
                                    }}
                                >
                                    <Skeleton className="h-6 w-2/3" />
                                    <Skeleton className="h-6 w-1/2" />
                                </li>
                            )}
                            {failed.has(node.location) && (
                                <li
                                    role="none"
                                    className="flex items-center gap-2 py-1 text-sm text-red-600 dark:text-red-400"
                                    style={{
                                        paddingLeft: `${depth * 1.25}rem`,
                                    }}
                                >
                                    {t('pages.consumer.load_error')}
                                    <button
                                        type="button"
                                        onClick={() => void load(node.location)}
                                        className="rounded-sm underline underline-offset-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        {t('common.retry')}
                                    </button>
                                </li>
                            )}
                            {kids && renderNodes(kids, depth + 1)}
                            {kids && renderMore(node.location, kids, depth + 1)}
                        </ul>
                    )}
                </li>
            );
        });

    return (
        <div className="flex flex-col">
            <ul
                role="tree"
                aria-multiselectable="true"
                aria-label={t('pages.consumer.tree_label')}
                onKeyDown={onKeyDown}
                className="flex flex-col rounded-lg border p-2"
            >
                {renderNodes(rootLevel, 1)}
                {renderMore(ROOT, rootLevel, 1)}
            </ul>
            <p aria-live="polite" className="sr-only">
                {announcement}
            </p>
        </div>
    );
}

function without(set: Set<string>, key: string): Set<string> {
    const next = new Set(set);
    next.delete(key);

    return next;
}

/**
 * Suche ab 2 Zeichen (250 ms Verzögerung), Taste „/“ fokussiert das Feld (10.4.7).
 * Die Treffer folgen derselben Auswahllogik wie der Baum.
 */
export function UsageSearch({
    apiSlug,
    selected,
    onChange,
}: {
    apiSlug: string;
    selected: string[];
    onChange: (selected: string[]) => void;
}) {
    const [q, setQ] = useState('');
    const [result, setResult] = useState<{
        nodes: TreeNode[];
        truncated: boolean;
        failed?: boolean;
    } | null>(null);
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        const onKey = (event: globalThis.KeyboardEvent) => {
            const target = event.target as HTMLElement | null;

            if (
                event.key !== '/' ||
                target?.closest(
                    'input, textarea, select, [contenteditable="true"]',
                )
            ) {
                return;
            }

            event.preventDefault();
            input.current?.focus();
        };

        document.addEventListener('keydown', onKey);

        return () => document.removeEventListener('keydown', onKey);
    }, []);

    useEffect(() => {
        if (q.trim().length < 2) {
            setResult(null);

            return;
        }

        // Nur die Antwort zur aktuellen Eingabe zählt: ältere, langsamere Antworten werden verworfen
        let current = true;
        const timer = window.setTimeout(() => {
            fetchTree(apiSlug, { q: q.trim() })
                .then((r) => {
                    if (current) {
                        setResult({
                            nodes: r.nodes,
                            truncated: r.truncated ?? false,
                        });
                    }
                })
                .catch(() => {
                    if (current) {
                        setResult({
                            nodes: [],
                            truncated: false,
                            failed: true,
                        });
                    }
                });
        }, 250);

        return () => {
            current = false;
            window.clearTimeout(timer);
        };
    }, [apiSlug, q]);

    return (
        <div className="flex flex-col gap-2">
            <input
                ref={input}
                type="search"
                value={q}
                onChange={(e) => setQ(e.target.value)}
                aria-label={t('pages.consumer.search')}
                placeholder={t('pages.consumer.search')}
                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
            {result && (
                <div className="flex flex-col gap-1">
                    <p
                        aria-live="polite"
                        className="text-xs text-muted-foreground"
                    >
                        {result.failed
                            ? t('pages.consumer.search_error')
                            : result.nodes.length === 0
                              ? t('pages.consumer.search_none')
                              : t('pages.consumer.search_results')}
                    </p>
                    <ul className="flex flex-col gap-1">
                        {result.nodes.map((node) => {
                            const state = stateOf(selected, node.location);
                            const locked = isLockedByAncestor(
                                selected,
                                node.location,
                            );
                            const id = `hit-${node.location}`;

                            return (
                                <li
                                    key={node.location}
                                    className="flex items-start gap-2 text-sm"
                                >
                                    <input
                                        id={id}
                                        type="checkbox"
                                        checked={state === 'checked'}
                                        ref={(el) => {
                                            if (el) {
                                                el.indeterminate =
                                                    state === 'mixed';
                                            }
                                        }}
                                        disabled={locked}
                                        onChange={() =>
                                            onChange(
                                                toggle(selected, node.location),
                                            )
                                        }
                                        className="mt-1 accent-primary"
                                    />
                                    <label
                                        htmlFor={id}
                                        className="flex flex-col"
                                    >
                                        <span>{node.label}</span>
                                        <span className="font-mono text-xs break-all text-muted-foreground">
                                            {[...node.path, node.label].join(
                                                ' › ',
                                            )}
                                        </span>
                                    </label>
                                </li>
                            );
                        })}
                    </ul>
                    {result.truncated && (
                        <p className="text-xs text-muted-foreground">
                            {t('pages.consumer.search_truncated')}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}
