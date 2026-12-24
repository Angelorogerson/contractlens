<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Model\Location;
use App\Enums\VersionStatus;
use App\Models\Api;
use App\Models\ApiVersion;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;

/**
 * Baum der Nutzungsauswahl aus den Fingerprints der neuesten geparsten Version (10.4.7, 9.6, E-40).
 *
 * OP-5: Statt bei jedem Request das Fingerprint-JSON zu laden und den Baum neu aufzubauen, wird je Version
 * einmal ein kompakter Index gebaut und im Cache abgelegt, getrennt in
 * - `tree`: Knoten (als kurze Zeichenkette), Kinderlisten und zusätzliche Vorfahren (für verwaiste Präfixe),
 * - `search`: Kleinschreib-Suchtexte je Ort (nur für die Suche).
 * Der Schlüssel hängt an `Fingerprints::FORMAT`, `INDEX_REVISION`, der Version und deren Stand (`spec_hash`,
 * `updated_at`); ein neues Format oder neu normalisierte Fingerprints erzeugen automatisch neue Einträge.
 *
 * @phpstan-type TreeNode array{location: string, label: string, kind: string, type: string|null, required: bool|null, has_children: bool, path: list<string>}
 * @phpstan-type TreePage array{nodes: list<TreeNode>, next: int|null, has_more: bool, total: int}
 * @phpstan-type TreePart array{nodes: array<string, string>, children: array<string, string>, ancestors: array<string, true>}
 * @phpstan-type SearchPart array<string, string>
 */
final class ApiTreeService
{
    /** Erhöhen, wenn sich der Aufbau des Index ändert. */
    public const INDEX_REVISION = 1;

    /** Trenner der Felder eines Knotens bzw. der Orte einer Kinderliste im Cache (kommen in Namen praktisch nicht vor). */
    private const FIELD = "\x1F";

    private const ITEM = "\x1E";

    /** @var array<string, TreePart> */
    private array $tree = [];

    /** @var array<string, SearchPart> */
    private array $search = [];

    public function __construct(private readonly CacheFactory $cache) {}

    public function latestParsed(Api $api): ?ApiVersion
    {
        return $api->versions()->where('status', VersionStatus::Parsed)->orderByDesc('id')->first();
    }

    /**
     * Wie latestParsed(), aber ohne das Fingerprint-JSON: Baum und Suche lesen nur den Index (OP-5).
     * Fehlt der Index im Cache, lädt build() die Fingerprints gezielt nach.
     */
    public function latestParsedHead(Api $api): ?ApiVersion
    {
        return $api->versions()->where('status', VersionStatus::Parsed)->orderByDesc('id')->first(ApiVersion::HEAD_COLUMNS);
    }

    /**
     * Baut den Index einer frisch geparsten Version vorab (nach der Analyse), falls er noch fehlt.
     */
    public function warm(ApiVersion $version): void
    {
        $key = self::cacheKey($version);

        if (! $this->store()->has($key.':tree') || ! $this->store()->has($key.':search')) {
            $this->buildAndStore($version, $key);
        }
    }

    public static function pageSize(): int
    {
        return max(1, (int) config('contractlens.tree.page_size', 200));
    }

    /**
     * Alle Wurzeln (Operationen).
     *
     * @return list<TreeNode>
     */
    public function roots(ApiVersion $version): array
    {
        return $this->nodesFor($version, $this->childrenOf($version, null));
    }

    /**
     * Alle Kinder eines Knotens.
     *
     * @return list<TreeNode>
     */
    public function children(ApiVersion $version, string $parent): array
    {
        return $this->nodesFor($version, $this->childrenOf($version, $parent));
    }

    /**
     * Eine Seite der Wurzeln (`$parent === null`) oder der Kinder; `next` ist der Offset der nächsten Seite.
     *
     * @return TreePage
     */
    public function page(ApiVersion $version, ?string $parent, int $offset = 0, ?int $limit = null): array
    {
        $all = $this->childrenOf($version, $parent);
        $total = count($all);
        $offset = max(0, $offset);
        $limit = max(1, $limit ?? self::pageSize());
        $end = $offset + $limit;

        return [
            'nodes' => $this->nodesFor($version, array_slice($all, $offset, $limit)),
            'next' => $end < $total ? $end : null,
            'has_more' => $end < $total,
            'total' => $total,
        ];
    }

    /**
     * Teilstring in Location oder Anzeige, ohne Groß-/Kleinschreibung (9.6), über den vorbereiteten Kleinschreib-Index.
     *
     * @return array{nodes: list<TreeNode>, truncated: bool}
     */
    public function search(ApiVersion $version, string $q, int $limit): array
    {
        $needle = mb_strtolower(str_replace("\n", ' ', $q));
        $hits = [];
        $truncated = false;

        foreach ($this->searchPart($version) as $location => $haystack) {
            if (str_contains($haystack, $needle)) {
                if (count($hits) >= $limit) {
                    $truncated = true;
                    break;
                }

                $hits[] = (string) $location;
            }
        }

        return ['nodes' => $this->nodesFor($version, $hits), 'truncated' => $truncated];
    }

    /**
     * F6: Präfixe, die in dieser Version keinen Knoten mehr treffen (z. B. entfernte Operation).
     * Ein Präfix gilt als vorhanden, wenn er ein Ort oder ein Vorfahr eines Orts ist.
     *
     * @param  list<string>  $prefixes
     * @return list<string>
     */
    public function orphanedPrefixes(ApiVersion $version, array $prefixes): array
    {
        if ($prefixes === []) {
            return [];
        }

        $tree = $this->treePart($version);

        return array_values(array_filter($prefixes, static fn (string $p): bool => ! isset($tree['nodes'][$p]) && ! isset($tree['ancestors'][$p])));
    }

    /**
     * Elternknoten im Baum, mit den virtuellen Gruppen „Parameter“ und „Responses“ (Tabelle 10.4.7).
     */
    public static function parentOf(string $loc): ?string
    {
        $segments = Location::segments($loc);
        $opKey = $segments[0];

        return match (true) {
            count($segments) === 1 => null,
            $segments[1] === 'param' && count($segments) === 2 => $opKey,
            $segments[1] === 'param' => $opKey.Location::SEP.'param',
            $segments[1] === 'response' && count($segments) === 2 => $opKey,
            $segments[1] === 'response' && count($segments) === 3 => $opKey.Location::SEP.'response',
            default => Location::parent($loc),
        };
    }

    /**
     * Cache-Schlüssel (ohne Teil-Suffix) eines Versionsstands.
     */
    public static function cacheKey(ApiVersion $version): string
    {
        return sprintf(
            'api-tree:f%d:r%d:v%d:%s:%d',
            Fingerprints::FORMAT,
            self::INDEX_REVISION,
            $version->id,
            substr((string) $version->spec_hash, 0, 16),
            $version->updated_at?->getTimestamp() ?? 0,
        );
    }

    /**
     * @return list<string>
     */
    private function childrenOf(ApiVersion $version, ?string $parent): array
    {
        $list = $this->treePart($version)['children'][$parent ?? ''] ?? null;

        return $list === null ? [] : explode(self::ITEM, $list);
    }

    /**
     * @param  list<string>  $locations
     * @return list<TreeNode>
     */
    private function nodesFor(ApiVersion $version, array $locations): array
    {
        $tree = $this->treePart($version);
        $nodes = [];

        foreach ($locations as $location) {
            [$label, $kind, $type, $required] = explode(self::FIELD, $tree['nodes'][$location]);
            $label = self::translated($location, $label);
            $path = [];

            for ($parent = self::parentOf($location); $parent !== null; $parent = self::parentOf($parent)) {
                array_unshift($path, isset($tree['nodes'][$parent]) ? self::translated($parent, (string) strstr($tree['nodes'][$parent], self::FIELD, true)) : $parent);
            }

            $nodes[] = [
                'location' => $location,
                'label' => $label,
                'kind' => $kind,
                'type' => $type === '' ? null : $type,
                'required' => $required === '' ? null : $required === '1',
                'has_children' => isset($tree['children'][$location]),
                'path' => $path,
            ];
        }

        return $nodes;
    }

    /**
     * @return TreePart
     */
    private function treePart(ApiVersion $version): array
    {
        $key = self::cacheKey($version);

        if (! isset($this->tree[$key])) {
            /** @var TreePart|null $cached */
            $cached = $this->store()->get($key.':tree');
            $this->tree[$key] = $cached ?? $this->buildAndStore($version, $key)[0];
        }

        return $this->tree[$key];
    }

    /**
     * @return SearchPart
     */
    private function searchPart(ApiVersion $version): array
    {
        $key = self::cacheKey($version);

        if (! isset($this->search[$key])) {
            /** @var SearchPart|null $cached */
            $cached = $this->store()->get($key.':search');
            $this->search[$key] = $cached ?? $this->buildAndStore($version, $key)[1];
        }

        return $this->search[$key];
    }

    /**
     * Baut beide Teile einmal und legt sie im Cache und im Request-Speicher ab.
     *
     * @return array{TreePart, SearchPart}
     */
    private function buildAndStore(ApiVersion $version, string $key): array
    {
        [$tree, $search] = $this->build($version);
        // Hat build() alte Fingerprints neu normalisiert, ist updated_at gestiegen: unter dem neuen Schlüssel ablegen,
        // damit der nächste Request ihn trifft (sonst würde einmal unnötig neu gebaut).
        $storeKey = self::cacheKey($version);
        $this->store()->putMany([$storeKey.':tree' => $tree, $storeKey.':search' => $search], (int) config('contractlens.tree.cache_ttl', 86_400));
        $this->tree[$key] = $this->tree[$storeKey] = $tree;
        $this->search[$key] = $this->search[$storeKey] = $search;

        return [$tree, $search];
    }

    /**
     * Entfernt den Index einer Version; er enthält Pfade und Feldnamen der Spezifikation.
     */
    public function forget(ApiVersion $version): void
    {
        $key = self::cacheKey($version);
        $this->store()->deleteMultiple([$key.':tree', $key.':search']);
    }

    private function store(): Repository
    {
        $name = config('contractlens.tree.cache_store');

        return $this->cache->store(is_string($name) && $name !== '' ? $name : null);
    }

    /**
     * Knoten in Fingerprint-Reihenfolge; virtuelle Gruppen erscheinen vor ihrem ersten Kind und nur mit Kindern.
     *
     * @return array{TreePart, SearchPart}
     */
    private function build(ApiVersion $version): array
    {
        // latestParsedHead() lädt das JSON nicht mit; dann hier gezielt nachladen
        $source = array_key_exists('fingerprints', $version->getAttributes())
            ? $version
            : ApiVersion::query()->findOrFail($version->id);
        $fingerprints = $source->fingerprintsForDisplay();

        if ($source !== $version && $source->updated_at != $version->updated_at) {
            $version->setAttribute('updated_at', $source->updated_at);
            $version->syncOriginalAttribute('updated_at');
        }

        $nodes = [];
        $children = [];
        $search = [];
        $ancestors = [];

        foreach ($fingerprints->all() as $location => $fp) {
            $location = (string) $location;
            $segments = Location::segments($location);

            if (count($segments) > 1 && in_array($segments[1], ['param', 'response'], true)) {
                $group = $segments[0].Location::SEP.$segments[1];

                if (! isset($nodes[$group])) {
                    $nodes[$group] = implode(self::FIELD, [$segments[1] === 'param' ? 'Parameter' : 'Responses', 'group', '', '']);
                    $children[$segments[0]][] = $group;
                }
            }

            $label = self::label($fp, $segments);
            $nodes[$location] = implode(self::FIELD, [$label, $fp->kind, (string) $fp->type, $fp->required ? '1' : '0']);
            $children[self::parentOf($location) ?? ''][] = $location;
            $search[$location] = mb_strtolower($location)."\n".mb_strtolower($label);

            for ($loc = Location::parent($location); $loc !== null && ! isset($ancestors[$loc]); $loc = Location::parent($loc)) {
                $ancestors[$loc] = true;
            }
        }

        return [
            [
                'nodes' => $nodes,
                'children' => array_map(static fn (array $list): string => implode(self::ITEM, $list), $children),
                // nur Vorfahren ohne eigenen Knoten, der Rest steckt schon in den Knoten
                'ancestors' => array_diff_key($ancestors, $nodes),
            ],
            $search,
        ];
    }

    /**
     * Gruppen und Array-Elemente in der Sprache der Anfrage; der Index im Cache gilt für alle Sprachen.
     */
    private static function translated(string $location, string $label): string
    {
        $segments = Location::segments($location);

        return match (true) {
            count($segments) === 2 && in_array($segments[1], ['param', 'response'], true) => (string) __('contractlens.tree.'.$segments[1]),
            end($segments) === '[]' => (string) __('contractlens.tree.items'),
            default => $label,
        };
    }

    /**
     * @param  list<string>  $segments
     */
    private static function label(Fingerprint $fp, array $segments): string
    {
        return match (true) {
            $fp->kind === 'request_body' => 'Request-Body',
            $fp->kind === 'response' => (string) end($segments),
            end($segments) === '[]' => '[] Elemente',
            default => $fp->display,
        };
    }
}
