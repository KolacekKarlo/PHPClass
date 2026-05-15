<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    /**
     * Čita Bearer token iz Authorization headera i validira ga.
     * Baca RuntimeException ako token nedostaje, istekao je ili je neispravan.
     *
     * @return array Dekodirani payload (id, ime, exp, ...)
     */
    public static function guard(): array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!str_starts_with($header, 'Bearer ')) {
            throw new \RuntimeException('Token nedostaje ili nije Bearer format');
        }

        $token = substr($header, 7);
        return Jwt::decode($token);
    }
}
