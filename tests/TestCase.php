<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Symfony schickt in Tests „en-us“ mit; die Texte der Tests sind deutsch
        $this->withHeader('Accept-Language', 'de');

        // E-52: RefreshDatabase darf nie die Entwicklungsdatenbank leeren.
        // Erlaubt: *_test und parallele Test-Datenbanken wie *_test_a.
        $db = (string) config('database.connections.'.config('database.default').'.database');

        if (preg_match('/_test(_[a-z0-9]+)?$/', $db) !== 1) {
            $this->fail('Tests dürfen nur gegen *_test oder *_test_<suffix> laufen');
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
