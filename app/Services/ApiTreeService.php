<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Spec\Model\Fingerprint;
use App\Domain\Spec\Model\Location;
use App\Enums\VersionStatus;
use App\Models\Api;
use App\Models\ApiVersion;

/**
 * Baum der Nutzungsauswahl aus den Fingerprints der neuesten geparsten Version (10.4.7, 9.6, E-40).
 *
 * @phpstan-type TreeNode array{location: string, label: string, kind: string, type: string|null, required: bool|null, has_children: bool, path: list<string>}
 */
final class ApiTreeService
{
    /** @var array<int, array{nodes: array<string, array{label: string, kind: string, type: string|null, required: bool|null}>, children: array<string, list<string>>}> */
    private array $index = [];

    public function latestParsed(Api $api): ?ApiVersion
    {
        return $api->versions()->where('status', VersionStatus::Parsed)->orderByDesc('id')->first();
    }

    /**
     * @return list<TreeNode>
     */
    public function roots(ApiVersion $version): array
    {
        return $this->nodesFor($version, $this->index($version)['children'][''] ?? []);
    }

    /**
     * @return list<TreeNode>
     */
    public function children(ApiVersion $version, string $parent): array
    {
        return $this->nodesFor($version, $this->index($version)['children'][$parent] ?? []);
    }

    /**
     * Teilstring in Location oder Anzeige, ohne Groß-/Kleinschreibung (9.6).
     *
     * @return array{nodes: list<TreeNode>, truncated: bool}
     */
    public function search(ApiVersion $version, string $q, int $limit): array
    {
        $needle = mb_strtolower($q);
        $hits = [];
        $truncated = false;

        foreach ($this->index($version)['nodes'] as $location => $node) {
            if ($node['kind'] === 'group') {
                continue;
            }

            if (str_contains(mb_strtolower((string) $location), $needle) || str_contains(mb_strtolower($node['label']), $needle)) {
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

        $known = [];

        foreach (array_keys($version->fingerprintsForDisplay()->all()) as $location) {
            for ($loc = (string) $location; $loc !== null && ! isset($known[$loc]); $loc = Location::parent($loc)) {
                $known[$loc] = true;
            }
        }

        return array_values(array_filter($prefixes, static fn (string $p): bool => ! isset($known[$p])));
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
     * @param  list<string>  $locations
     * @return list<TreeNode>
     */
    private function nodesFor(ApiVersion $version, array $locations): array
    {
        $index = $this->index($version);
        $nodes = [];

        foreach ($locations as $location) {
            $node = $index['nodes'][$location];
            $path = [];

            for ($parent = self::parentOf($location); $parent !== null; $parent = self::parentOf($parent)) {
                array_unshift($path, $index['nodes'][$parent]['label'] ?? $parent);
            }

            $nodes[] = [
                'location' => $location,
                'label' => $node['label'],
                'kind' => $node['kind'],
                'type' => $node['type'],
                'required' => $node['required'],
                'has_children' => ($index['children'][$location] ?? []) !== [],
                'path' => $path,
            ];
        }

        return $nodes;
    }

    /**
     * Knoten in Fingerprint-Reihenfolge; virtuelle Gruppen erscheinen vor ihrem ersten Kind und nur mit Kindern.
     *
     * @return array{nodes: array<string, array{label: string, kind: string, type: string|null, required: bool|null}>, children: array<string, list<string>>}
     */
    private function index(ApiVersion $version): array
    {
        if (isset($this->index[$version->id])) {
            return $this->index[$version->id];
        }

        $nodes = [];
        $children = [];

        foreach ($version->fingerprintsForDisplay()->all() as $location => $fp) {
            $location = (string) $location;
            $segments = Location::segments($location);

            if (count($segments) > 1 && in_array($segments[1], ['param', 'response'], true)) {
                $group = $segments[0].Location::SEP.$segments[1];

                if (! isset($nodes[$group])) {
                    $nodes[$group] = ['label' => $segments[1] === 'param' ? 'Parameter' : 'Responses', 'kind' => 'group', 'type' => null, 'required' => null];
                    $children[$segments[0]][] = $group;
                }
            }

            $nodes[$location] = ['label' => self::label($fp, $segments), 'kind' => $fp->kind, 'type' => $fp->type, 'required' => $fp->required];
            $children[self::parentOf($location) ?? ''][] = $location;
        }

        return $this->index[$version->id] = ['nodes' => $nodes, 'children' => $children];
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
