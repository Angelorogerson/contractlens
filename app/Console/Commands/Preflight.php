<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Prüft vor einer Veröffentlichung, ob die Konfiguration dafür taugt. Gibt nur Namen von Einstellungen aus, nie Werte.
 */
#[Signature('contractlens:preflight')]
#[Description('Prüft die Konfiguration vor einer öffentlichen Bereitstellung')]
class Preflight extends Command
{
    public function handle(): int
    {
        $url = (string) config('app.url');
        $demo = (bool) config('contractlens.demo.login_enabled');
        $mail = ! in_array(config('mail.default'), ['log', 'array', null], true);

        $errors = array_keys(array_filter([
            'APP_ENV ist nicht „production“' => ! app()->isProduction(),
            'APP_DEBUG ist an: Fehlerseiten würden Interna zeigen' => (bool) config('app.debug'),
            'APP_KEY fehlt' => (string) config('app.key') === '',
            'APP_URL beginnt nicht mit https://' => ! str_starts_with($url, 'https://'),
            'APP_URL zeigt noch auf localhost' => str_contains($url, 'localhost'),
            'SESSION_SECURE_COOKIE ist aus' => config('session.secure') !== true,
            'CONTRACTLENS_DEMO_MODE ist nicht „visitor“: alle Besucher teilen sich ein Konto' => $demo && config('contractlens.demo.mode') !== 'visitor',
            'CONTRACTLENS_LEGAL_NAME, _STREET, _CITY oder _EMAIL fehlt: das Impressum ist unvollständig' => collect(['name', 'street', 'city', 'email'])
                ->contains(fn (string $key): bool => trim((string) config("contractlens.legal.{$key}")) === ''),
            'Datenbank nicht erreichbar' => ! $this->databaseReachable(),
            'public/build/manifest.json fehlt: Frontend nicht gebaut' => ! is_file(public_path('build/manifest.json')),
        ]));

        $warnings = array_keys(array_filter([
            '„Passwort vergessen“ ist an, aber es ist kein Mailversand eingerichtet (CONTRACTLENS_PASSWORD_RESET=false)' => (bool) config('contractlens.password_reset') && ! $mail,
            'CONTRACTLENS_CLIENT_IP_HEADER ist gesetzt, TRUSTED_PROXIES aber leer: der Header wird ignoriert' => (string) config('contractlens.client_ip_header') !== '' && in_array(config('trustedproxy.proxies'), [null, '', []], true),
            'CONTRACTLENS_SPEC_STORE=disk: Uploads brauchen eine dauerhafte Platte' => config('contractlens.spec_store') !== 'database',
        ]));

        foreach ($errors as $text) {
            $this->line("FEHLER   {$text}");
        }

        foreach ($warnings as $text) {
            $this->line("WARNUNG  {$text}");
        }

        $this->line($errors === [] ? 'Preflight bestanden.' : 'Preflight nicht bestanden.');

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }

    private function databaseReachable(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
