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

        if (! str_ends_with($db, '_test')) {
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
