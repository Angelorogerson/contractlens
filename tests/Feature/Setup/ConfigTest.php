<?php

namespace Tests\Feature\Setup;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_limits_are_configured(): void
    {
        $this->assertSame(2097152, config('contractlens.limits.max_bytes'));
        $this->assertSame(50, config('contractlens.limits.max_ref_depth'));
    }

    public function test_spec_log_channel_exists(): void
    {
        $this->assertSame('daily', config('logging.channels.spec.driver'));
    }

    public function test_queue_default_is_database_outside_tests(): void
    {
        // In der Testumgebung steht die Queue auf sync (phpunit.xml), deshalb wird die Beispieldatei geprüft.
        $example = (string) file_get_contents(base_path('.env.example'));

        $this->assertMatchesRegularExpression('/^QUEUE_CONNECTION=database$/m', $example);
    }

    public function test_tests_run_against_test_database(): void
    {
        $db = (string) config('database.connections.'.config('database.default').'.database');

        // *_test oder parallele Test-DBs wie *_test_b (gleiche Regel wie in Tests\TestCase)
        $this->assertMatchesRegularExpression('/_test(_[a-z0-9]+)?$/', $db);
    }
}
