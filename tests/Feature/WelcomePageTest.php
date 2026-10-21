<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_flag_is_passed(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('welcome')
            ->where('demoLoginEnabled', false)
            ->where('canRegister', true)
            ->where('features.ci', false));

        config(['contractlens.demo.login_enabled' => true]);
        $this->app->instance('env', 'local');

        $this->get('/')->assertInertia(fn (Assert $p) => $p->where('demoLoginEnabled', true));
    }
}
