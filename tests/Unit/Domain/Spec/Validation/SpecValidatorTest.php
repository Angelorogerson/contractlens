<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Validation;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecParser;
use App\Domain\Spec\Validation\SpecValidationException;
use App\Domain\Spec\Validation\SpecValidator;
use App\Domain\Spec\Validation\ValidationIssue;
use PHPUnit\Framework\TestCase;

class SpecValidatorTest extends TestCase
{
    private const INVALID = __DIR__.'/../../../../Fixtures/invalid/';

    /** Alle Schlüssel, die der Validator erzeugen kann (für den Übersetzungstest). */
    private const KEYS = [
        'spec.validation.swagger2', 'spec.validation.openapi_missing', 'spec.validation.openapi_unsupported',
        'spec.validation.paths_missing', 'spec.validation.paths_empty', 'spec.validation.path_slash',
        'spec.validation.path_item', 'spec.validation.ref_external', 'spec.validation.ref_unresolvable',
        'spec.validation.responses', 'spec.validation.path_duplicate', 'spec.validation.root_not_object',
        'spec.validation.invalid',
    ];

    /**
     * @param  array<mixed>  $doc
     * @return list<ValidationIssue>
     */
    private function issues(array $doc): array
    {
        try {
            (new SpecValidator(Limits::defaults()))->validate($doc);
        } catch (SpecValidationException $e) {
            return $e->issues();
        }

        $this->fail('SpecValidationException erwartet');
    }

    /**
     * @return array<mixed>
     */
    private function file(string $name): array
    {
        return (new SpecParser(Limits::defaults()))->parse((string) file_get_contents(self::INVALID.$name), SpecFormat::Yaml);
    }

    /**
     * @param  array<mixed>  $paths
     * @return array<mixed>
     */
    private function spec(array $paths, string $openapi = '3.0.3'): array
    {
        return ['openapi' => $openapi, 'info' => ['title' => 'T', 'version' => '1'], 'paths' => $paths];
    }

    /**
     * @return array<string, mixed>
     */
    private function ok(): array
    {
        return ['get' => ['responses' => ['200' => ['description' => 'ok']]]];
    }

    public function test_valid_spec_returns_validated_spec(): void
    {
        $spec = (new SpecValidator(Limits::defaults()))->validate($this->spec(['/x' => $this->ok()], '3.1.0'));

        $this->assertSame('3.1.0', $spec->openapiVersion);
        $this->assertTrue($spec->is31);
    }

    public function test_v01_swagger2(): void
    {
        $issues = $this->issues($this->file('swagger2.yaml'));

        $this->assertCount(1, $issues);
        $this->assertSame('swagger', $issues[0]->path);
        $this->assertSame('spec.validation.swagger2', $issues[0]->messageKey);
    }

    public function test_v02_openapi_missing(): void
    {
        $issues = $this->issues(['info' => [], 'paths' => ['/x' => $this->ok()]]);

        $this->assertSame('openapi', $issues[0]->path);
        $this->assertSame('spec.validation.openapi_missing', $issues[0]->messageKey);
    }

    public function test_v03_openapi_unsupported(): void
    {
        $issues = $this->issues($this->file('openapi32.yaml'));

        $this->assertSame('spec.validation.openapi_unsupported', $issues[0]->messageKey);
        $this->assertSame(['version' => '3.2.0'], $issues[0]->params);
    }

    public function test_v04_paths_missing(): void
    {
        $issues = $this->issues(['openapi' => '3.0.3', 'info' => []]);

        $this->assertSame('paths', $issues[0]->path);
        $this->assertSame('spec.validation.paths_missing', $issues[0]->messageKey);
    }

    public function test_v05_paths_empty(): void
    {
        $issues = $this->issues($this->file('empty_paths.yaml'));

        $this->assertSame('spec.validation.paths_empty', $issues[0]->messageKey);
    }

    public function test_v06_path_without_slash(): void
    {
        $issues = $this->issues($this->spec(['orders' => $this->ok()]));

        $this->assertSame('paths.orders', $issues[0]->path);
        $this->assertSame('spec.validation.path_slash', $issues[0]->messageKey);
    }

    public function test_v07_path_item_not_object(): void
    {
        $issues = $this->issues($this->spec(['/x' => 'nope']));

        $this->assertSame('paths./x', $issues[0]->path);
        $this->assertSame('spec.validation.path_item', $issues[0]->messageKey);
    }

    public function test_v08_external_ref(): void
    {
        $issues = $this->issues($this->file('external_ref.yaml'));

        $this->assertSame('spec.validation.ref_external', $issues[0]->messageKey);
        $this->assertSame('paths./x.get.responses.200.content.application/json.schema', $issues[0]->path);
    }

    public function test_v09_unresolvable_ref(): void
    {
        $issues = $this->issues($this->file('missing_ref.yaml'));

        $this->assertSame('spec.validation.ref_unresolvable', $issues[0]->messageKey);
        $this->assertSame(['ref' => '#/components/schemas/Nope'], $issues[0]->params);
    }

    public function test_v10_responses_not_object(): void
    {
        $issues = $this->issues($this->spec(['/orders' => ['get' => ['responses' => 'nope']]]));

        $this->assertSame('paths./orders.get.responses', $issues[0]->path);
        $this->assertSame('spec.validation.responses', $issues[0]->messageKey);
    }

    public function test_v11_equivalent_paths(): void
    {
        $issues = $this->issues($this->spec(['/orders/{id}' => $this->ok(), '/orders/{orderId}' => $this->ok()]));

        $this->assertSame('paths./orders/{orderId}', $issues[0]->path);
        $this->assertSame('spec.validation.path_duplicate', $issues[0]->messageKey);
        $this->assertSame(['other' => '/orders/{id}'], $issues[0]->params);
    }

    public function test_stops_after_20_issues(): void
    {
        $paths = [];
        for ($i = 0; $i < 25; $i++) {
            $paths["p$i"] = $this->ok();
        }

        $this->assertCount(20, $this->issues($this->spec($paths)));
    }

    public function test_issue_path_format(): void
    {
        $issues = $this->issues($this->spec(['/orders/{id}' => ['get' => ['responses' => ['x']]]]));

        $this->assertSame('paths./orders/{id}.get.responses', $issues[0]->path);
    }

    public function test_all_issue_keys_have_translations(): void
    {
        /** @var array<string, mixed> $lang */
        $lang = require __DIR__.'/../../../../../lang/de/spec.php';

        foreach (self::KEYS as $key) {
            $node = $lang;
            foreach (array_slice(explode('.', $key), 1) as $part) {
                $this->assertIsArray($node, $key);
                $this->assertArrayHasKey($part, $node, "Übersetzung fehlt: $key");
                $node = $node[$part];
            }
            $this->assertIsString($node, $key);
            $this->assertNotSame('', $node, $key);
        }
    }
}
