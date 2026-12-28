<?php

namespace App\Support;

/**
 * Token de invitación a un business, firmado con la clave de la aplicación.
 * Formato: "{businessId}.{firma}", seguro para usar en una URL.
 */
class InvitationToken
{
    public static function for(int $businessId): string
    {
        return $businessId.'.'.self::signature($businessId);
    }

    public static function businessId(?string $token): ?int
    {
        [$businessId, $signature] = array_pad(explode('.', (string) $token, 2), 2, '');

        if (! ctype_digit($businessId) || ! hash_equals(self::signature((int) $businessId), $signature)) {
            return null;
        }

        return (int) $businessId;
    }

    private static function signature(int $businessId): string
    {
        return substr(hash_hmac('sha256', 'invitation:'.$businessId, (string) config('app.key')), 0, 32);
    }
}
