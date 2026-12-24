<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Adresse als Schlüssel für Drosseln. IPv6-Anschlüsse bekommen meist ein ganzes /64-Netz; ohne Kürzung
 * hätte jede der vielen Adressen darin ein eigenes Kontingent.
 */
final class ClientAddress
{
    public static function key(Request $request): string
    {
        return self::normalize((string) $request->ip());
    }

    public static function normalize(string $ip): string
    {
        $packed = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? inet_pton($ip) : false;

        if ($packed === false) {
            return $ip;
        }

        // ::ffff:192.0.2.1 ist eine IPv4-Adresse
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
