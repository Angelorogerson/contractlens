<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Spec\Parsing;

use App\Domain\Spec\Limits;
use App\Domain\Spec\Parsing\SpecFormat;
use App\Domain\Spec\Parsing\SpecLimitException;
use App\Domain\Spec\Parsing\SpecParser;
use App\Domain\Spec\Parsing\SpecSyntaxException;
use App\Domain\Spec\Validation\SpecValidationException;
use PHPUnit\Framework\TestCase;

class SpecParserTest extends TestCase
{
    private const FIXTURES = __DIR__.'/../../../../Fixtures';

    private function parser(): SpecParser
    {
        return new SpecParser(Limits::defaults());
    }

    private function invalid(string $name): string
    {
        return (string) file_get_contents(self::FIXTURES.'/invalid/'.$name);
    }

    public function test_parses_yaml(): void
    {
        $doc = $this->parser()->parse((string) file_get_contents(self::FIXTURES.'/specs/_engine/json_vs_yaml/new.yaml'), SpecFormat::Yaml);

        $this->assertSame('3.0.3', $doc['openapi']);
        $this->assertArrayHasKey('/orders/{id}', $doc['paths']);
    }

    public function test_parses_json(): void
    {
        $dir = self::FIXTURES.'/specs/_engine/json_vs_yaml';
        $json = $this->parser()->parse((string) file_get_contents($dir.'/old.json'), SpecFormat::Json);
        $yaml = $this->parser()->parse((string) file_get_contents($dir.'/new.yaml'), SpecFormat::Yaml);

        $this->assertSame($yaml, $json);
    }

    public function test_detects_json_by_leading_brace(): void
    {
        $this->assertSame(SpecFormat::Json, SpecFormat::detect("  \n {\"openapi\": \"3.0.3\"}"));
        $this->assertSame(SpecFormat::Yaml, SpecFormat::detect('openapi: 3.0.3'));
        $this->assertSame(SpecFormat::Json, SpecFormat::fromFilename('spec.JSON'));
        $this->assertSame(SpecFormat::Yaml, SpecFormat::fromFilename('spec.yml'));
    }

    public function test_broken_yaml_reports_line_4(): void
    {
        try {
            $this->parser()->parse($this->invalid('broken.yaml'), SpecFormat::Yaml);
            $this->fail('SpecSyntaxException erwartet');
        } catch (SpecSyntaxException $e) {
            $this->assertSame('spec.syntax.yaml', $e->getMessageKey());
            $this->assertSame(4, $e->getParams()['line']);
        }
    }

    public function test_php_object_tag_is_rejected(): void
    {
        $this->expectException(SpecSyntaxException::class);
        $this->parser()->parse($this->invalid('php_object.yaml'), SpecFormat::Yaml);
    }

    public function test_php_const_tag_is_rejected(): void
    {
        $this->expectException(SpecSyntaxException::class);
        $this->parser()->parse($this->invalid('php_const.yaml'), SpecFormat::Yaml);
    }

    public function test_billion_laughs_is_rejected(): void
    {
        $start = hrtime(true);

        try {
            $this->parser()->parse($this->invalid('billion_laughs.yaml'), SpecFormat::Yaml);
            $this->fail('SpecLimitException erwartet');
        } catch (SpecLimitException $e) {
            $this->assertContains($e->getMessageKey(), ['spec.limit.nodes', 'spec.limit.yaml_aliases']);
            $this->assertSame('spec.limit.nodes', $e->getMessageKey(), 'erwartet wird das Knotenlimit');
        }

        $this->assertLessThan(2.0, (hrtime(true) - $start) / 1e9);
    }

    public function test_json_depth_65_is_rejected(): void
    {
        $json = str_repeat('{"a":', 64).'1'.str_repeat('}', 64);
        $ok = $this->parser()->parse($json, SpecFormat::Json);
        $this->assertIsArray($ok);

        try {
            $this->parser()->parse('{"x":'.$json.'}', SpecFormat::Json);
            $this->fail('SpecLimitException erwartet');
        } catch (SpecLimitException $e) {
            $this->assertSame('spec.limit.depth', $e->getMessageKey());
        }
    }

    public function test_yaml_depth_over_limit_is_rejected(): void
    {
        $yaml = '';
        for ($i = 0; $i < 66; $i++) {
            $yaml .= str_repeat('  ', $i)."k$i:\n";
        }
        $yaml .= str_repeat('  ', 66).'v: 1';

        try {
            $this->parser()->parse($yaml, SpecFormat::Yaml);
            $this->fail('SpecLimitException erwartet');
        } catch (SpecLimitException $e) {
            $this->assertSame('spec.limit.depth', $e->getMessageKey());
        }
    }

    public function test_size_over_limit_is_rejected(): void
    {
        try {
            $this->parser()->parse(str_repeat('a', 2 * 1024 * 1024 + 1), SpecFormat::Yaml);
            $this->fail('SpecLimitException erwartet');
        } catch (SpecLimitException $e) {
            $this->assertSame('spec.limit.size', $e->getMessageKey());
        }
    }

    public function test_root_list_is_rejected(): void
    {
        try {
            $this->parser()->parse($this->invalid('root_list.yaml'), SpecFormat::Yaml);
            $this->fail('SpecValidationException erwartet');
        } catch (SpecValidationException $e) {
            $this->assertSame('spec.validation.root_not_object', $e->issues()[0]->messageKey);
            $this->assertSame('', $e->issues()[0]->path);
        }
    }

    public function test_json_syntax_error(): void
    {
        try {
            $this->parser()->parse('{"openapi": ', SpecFormat::Json);
            $this->fail('SpecSyntaxException erwartet');
        } catch (SpecSyntaxException $e) {
            $this->assertSame('spec.syntax.json', $e->getMessageKey());
            $this->assertArrayNotHasKey('line', $e->getParams());
        }
    }

    public function test_exception_message_contains_no_input(): void
    {
        try {
            $this->parser()->parse($this->invalid('broken.yaml'), SpecFormat::Yaml);
            $this->fail('SpecSyntaxException erwartet');
        } catch (SpecSyntaxException $e) {
            $this->assertStringNotContainsString('unclosed', $e->getMessage());
            $this->assertStringNotContainsString('unclosed', (string) json_encode($e->getParams()));
            $this->assertNull($e->getPrevious());
        }
    }
}
