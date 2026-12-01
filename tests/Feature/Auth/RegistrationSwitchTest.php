<?php

namespace Tests\Feature\Auth;

use Laravel\Fortify\Features;
use Tests\TestCase;

/**
 * Öffentliche Demo: CONTRACTLENS_REGISTRATION=false nimmt die Registrierung aus den Fortify-Features
 * (dann gibt es weder /register noch den Knopf „Konto anlegen“). Ohne Angabe bleibt sie an.
 */
class RegistrationSwitchTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function featuresWith(?string $value): array
    {
        $previous = getenv('CONTRACTLENS_REGISTRATION');
        $this->setEnv($value);

        try {
            /** @var array{features: list<string>} $config */
            $config = require config_path('fortify.php');

            return $config['features'];
        } finally {
            $this->setEnv($previous === false ? null : $previous);
        }
    }

    private function setEnv(?string $value): void
    {
        if ($value === null) {
            putenv('CONTRACTLENS_REGISTRATION');
            unset($_ENV['CONTRACTLENS_REGISTRATION'], $_SERVER['CONTRACTLENS_REGISTRATION']);

            return;
        }

        putenv("CONTRACTLENS_REGISTRATION={$value}");
        $_ENV['CONTRACTLENS_REGISTRATION'] = $value;
        $_SERVER['CONTRACTLENS_REGISTRATION'] = $value;
    }

    public function test_registration_is_on_by_default(): void
    {
        $this->assertContains(Features::registration(), $this->featuresWith(null));
    }

    public function test_registration_can_be_switched_off(): void
    {
        $features = $this->featuresWith('false');

        $this->assertNotContains(Features::registration(), $features);
        $this->assertContains(Features::resetPasswords(), $features);
        $this->assertSame(array_values($features), $features);
    }
}
