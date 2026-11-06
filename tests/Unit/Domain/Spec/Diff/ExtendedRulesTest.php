<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Diff;

use App\Domain\Spec\Diff\Change;
use App\Domain\Spec\Diff\DefaultRules;
use App\Domain\Spec\Diff\DiffEngine;
use App\Domain\Spec\Limits;
use App\Domain\Spec\Model\Fingerprints;
use App\Domain\Spec\Normalization\Normalizer;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecParser;
use App\Domain\Spec\Validation\SpecValidator;
use PHPUnit\Framework\TestCase;

/**
 * Randfälle von R13–R18 und die neuen Fingerprint-Angaben, die die Fixtures nicht abdecken.
 */
class ExtendedRulesTest extends TestCase
{
    private const HEAD = "openapi: 3.0.3\ninfo: { title: T, version: '1' }\n";

    private function fps(string $yaml, ?Limits $limits = null): Fingerprints
    {
        $limits ??= Limits::defaults();
        $doc = (new SpecParser($limits))->parse(self::HEAD.$yaml, SpecFormat::Yaml);

        return (new Normalizer($limits))->normalize((new SpecValidator($limits))->validate($doc));
    }

    /**
     * @return list<string>
     */
    private function diff(string $old, string $new): array
    {
        $changes = (new DiffEngine(DefaultRules::all()))->compare($this->fps($old), $this->fps($new));

        return array_map(static fn (Change $c): string => $c->code.' '.$c->severity->value.' '.$c->location, $changes);
    }

    private function op(string $security): string
    {
        return "paths:\n  /orders:\n    get:\n$security      responses:\n        '200': { description: ok }\n";
    }

    public function test_security_is_normalized_per_operation_with_global_fallback(): void
    {
        $fps = $this->fps(<<<'Y'
security:
  - oauth: [write, read]
    apiKey: []
paths:
  /a:
    get:
      responses: { '200': { description: ok } }
  /b:
    get:
      security: []
      responses: { '200': { description: ok } }
  /c:
    get:
      security: [{}, { apiKey: [] }]
      responses: { '200': { description: ok } }
Y);

        $this->assertSame([['apiKey', 'oauth', 'oauth:read', 'oauth:write']], $fps->get('GET /a')?->security);
        $this->assertNull($fps->get('GET /b')?->security);
        $this->assertNull($fps->get('GET /c')?->security, 'leere Alternative {} = Authentifizierung optional');
    }

    public function test_r13_added_scope_is_breaking_and_removed_scope_is_nothing(): void
    {
        $read = "      security: [{ oauth: [read] }]\n";
        $readWrite = "      security: [{ oauth: [read, write] }]\n";

        $this->assertSame(['R13 breaking GET /orders'], $this->diff($this->op($read), $this->op($readWrite)));
        $this->assertSame([], $this->diff($this->op($readWrite), $this->op($read)));
    }

    public function test_r13_combined_requirement_becomes_one_of_its_parts_is_nothing(): void
    {
        $both = "      security: [{ apiKey: [], bearer: [] }]\n";
        $one = "      security: [{ bearer: [] }]\n";

        $this->assertSame([], $this->diff($this->op($both), $this->op($one)));
        $this->assertSame(['R13 breaking GET /orders'], $this->diff($this->op($one), $this->op($both)));
    }

    public function test_r13_change_carries_readable_alternatives(): void
    {
        $changes = (new DiffEngine(DefaultRules::all()))->compare(
            $this->fps($this->op('')),
            $this->fps($this->op("      security: [{ oauth: [read] }, { apiKey: [] }]\n")),
        );

        $this->assertSame(['security' => []], $changes[0]->before);
        $this->assertSame(['security' => ['apiKey', 'oauth (read)']], $changes[0]->after);
    }

    public function test_r14_constraints_only_on_request_side(): void
    {
        $fps = $this->fps(<<<'Y'
paths:
  /orders:
    post:
      parameters:
        - { name: q, in: query, schema: { type: string, minLength: 2, format: uuid } }
      requestBody:
        content:
          application/json:
            schema:
              type: object
              properties:
                n: { type: number, minimum: 0, exclusiveMinimum: true, maximum: 5 }
                tags: { type: array, maxItems: 3, items: { type: string, maxLength: 10 } }
      responses:
        '200':
          description: ok
          content:
            application/json:
              schema: { type: object, properties: { id: { type: string, maxLength: 5 } } }
Y);

        $this->assertSame(['minLength' => 2, 'format' => 'uuid'], $fps->get('POST /orders › param.query.q')?->constraints);
        $this->assertSame(['max' => [5, false], 'min' => [0, true]], $fps->get('POST /orders › request.n')?->constraints);
        $this->assertSame(['maxItems' => 3], $fps->get('POST /orders › request.tags')?->constraints);
        $this->assertSame(['maxLength' => 10], $fps->get('POST /orders › request.tags[]')?->constraints);
        $this->assertNull($fps->get('POST /orders › response.200.id')?->constraints);
    }

    public function test_r14_bounds_31_and_min_items(): void
    {
        $body = static fn (string $schema): string => "paths:\n  /x:\n    post:\n      requestBody:\n        content:\n          application/json:\n            schema: { type: object, properties: { v: $schema } }\n      responses: { '200': { description: ok } }\n";

        // engere Untergrenze, neue minItems, 3.1-exclusiveMaximum als Zahl
        $this->assertSame(['R14 potential POST /x › request.v'], $this->diff($body('{ type: integer, minimum: 1 }'), $body('{ type: integer, minimum: 2 }')));
        $this->assertSame(['R14 potential POST /x › request.v'], $this->diff($body('{ type: array }'), $body('{ type: array, minItems: 1 }')));
        $this->assertSame([], $this->diff($body('{ type: array }'), $body('{ type: array, minItems: 0 }')), 'minItems 0 schränkt nichts ein');
        $this->assertSame(['R14 potential POST /x › request.v'], $this->diff($body('{ type: integer, maximum: 10 }'), $body('{ type: integer, exclusiveMaximum: 10 }')));
        $this->assertSame([], $this->diff($body('{ type: integer, exclusiveMaximum: 10 }'), $body('{ type: integer, maximum: 10 }')));
    }

    public function test_r15_and_r10_are_disjoint(): void
    {
        $param = static fn (string $schema): string => "paths:\n  /o:\n    get:\n      parameters:\n        - { name: s, in: query, schema: $schema }\n      responses: { '200': { description: ok } }\n";

        $this->assertSame(['R10 breaking GET /o › param.query.s'], $this->diff($param('{ type: string, enum: [a, b] }'), $param('{ type: string, enum: [a] }')));
        $this->assertSame(['R15 breaking GET /o › param.query.s'], $this->diff($param('{ type: string }'), $param('{ type: string, enum: [a] }')));
        $this->assertSame([], $this->diff($param('{ type: boolean }'), $param('{ type: boolean, enum: [true, false] }')));
    }

    public function test_r16_response_without_content_counts_as_removed(): void
    {
        $json = "paths:\n  /o:\n    get:\n      responses:\n        '200':\n          description: ok\n          content: { application/json: { schema: { type: object, properties: { id: { type: string } } } } }\n";
        $none = "paths:\n  /o:\n    get:\n      responses:\n        '200': { description: ok }\n";

        $this->assertSame(['R16 breaking GET /o › response.200'], $this->diff($json, $none));
        $this->assertSame(['application/json'], $this->fps($json)->get('GET /o › response.200')?->media);
    }

    public function test_r17_deprecated_schema_field_in_request(): void
    {
        $field = static fn (string $extra): string => "paths:\n  /o:\n    post:\n      requestBody:\n        content:\n          application/json:\n            schema: { type: object, properties: { a: { type: string$extra } } }\n      responses: { '200': { description: ok } }\n";

        $this->assertSame(['R17 compatible POST /o › request.a'], $this->diff($field(''), $field(', deprecated: true')));
        $this->assertSame([], $this->diff($field(', deprecated: true'), $field('')));
    }

    public function test_r18_changed_ref_variant_content_and_identity(): void
    {
        $spec = static fn (string $cat): string => <<<Y
paths:
  /pet:
    get:
      responses:
        '200':
          description: ok
          content:
            application/json:
              schema:
                oneOf:
                  - { \$ref: '#/components/schemas/Cat' }
                  - { type: string, enum: [none] }
                  - { type: string, enum: [unknown] }
components:
  schemas:
    Cat: $cat
Y;

        $old = $this->fps($spec('{ type: object, properties: { meow: { type: boolean } } }'));
        $this->assertSame(['Cat', 'string="none"', 'string="unknown"'], array_keys((array) $old->get('GET /pet › response.200')?->variants));

        $changes = (new DiffEngine(DefaultRules::all()))->compare($old, $this->fps($spec('{ type: object, properties: { meow: { type: string } } }')));
        $this->assertCount(1, $changes);
        $this->assertSame('R18', $changes[0]->code);
        $this->assertSame([], $changes[0]->after['removed'] ?? null);
        $this->assertSame(['Cat'], $changes[0]->after['changed'] ?? null);

        $this->assertSame([], $this->diff($spec('{ type: object }'), $spec('{ type: object }')));
    }

    public function test_r18_recursive_variant_terminates(): void
    {
        $yaml = <<<'Y'
paths:
  /tree:
    get:
      responses:
        '200':
          description: ok
          content:
            application/json:
              schema: { $ref: '#/components/schemas/Node' }
components:
  schemas:
    Node:
      oneOf:
        - { type: string }
        - { type: object, properties: { children: { type: array, items: { $ref: '#/components/schemas/Node' } } } }
Y;

        $fps = $this->fps($yaml);
        $this->assertSame(['object{children}', 'string'], array_keys((array) $fps->get('GET /tree › response.200')?->variants));
        $this->assertSame([], $this->diff($yaml, $yaml));
    }

    public function test_r18_variant_budget_exhausted_only_reports_removals(): void
    {
        $limits = new Limits(2 * 1024 * 1024, 64, 200_000, 50, 6, 32, 128, 20);
        $spec = static fn (string $type): string => "paths:\n  /p:\n    get:\n      responses:\n        '200':\n          description: ok\n          content:\n            application/json:\n              schema:\n                anyOf:\n                  - { type: object, properties: { a: { type: $type }, b: { type: string }, c: { type: string }, d: { type: string }, e: { type: string }, f: { type: string } } }\n";

        $variants = $this->fps($spec('string'), $limits)->get('GET /p › response.200')?->variants;
        $this->assertSame(['object{a,b,c,d,e,f}' => ''], $variants);

        $changes = (new DiffEngine(DefaultRules::all()))->compare($this->fps($spec('string'), $limits), $this->fps($spec('integer'), $limits));
        $this->assertSame([], $changes);
    }

    public function test_extras_survive_round_trip(): void
    {
        $fps = $this->fps(<<<'Y'
security: [{ apiKey: [] }]
paths:
  /o:
    post:
      deprecated: true
      requestBody:
        content:
          application/json:
            schema: { type: object, properties: { a: { oneOf: [{ type: string, pattern: '^x' }, { type: integer }] }, b: { type: number, maximum: 1.5 } } }
      responses: { '204': { description: ok } }
Y);

        $back = Fingerprints::fromArray(json_decode((string) json_encode($fps->toArray()), true));

        $this->assertEquals($fps, $back);
        $this->assertSame(Fingerprints::FORMAT, $fps->toArray()['format']);
        $this->assertArrayNotHasKey('deprecated', $fps->toArray()['entries']['POST /o › request'], 'nicht gesetzte Angaben werden nicht gespeichert');
    }
}
