<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // E-52: RefreshDatabase darf nie die Entwicklungsdatenbank leeren.
        $db = (string) config('database.connections.'.config('database.default').'.database');

        // erlaubt sind *_test und parallele Test-DBs wie *_test_c
        if (preg_match('/_test(_[a-z0-9]+)?$/', $db) !== 1) {
            $this->fail('Tests dürfen nur gegen *_test laufen');
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
