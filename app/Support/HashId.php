<?php

namespace App\Support;

use Hashids\Hashids;

class HashId
{
    private static function generator(): Hashids
    {
        $salt = (string) env('HASHIDS_SALT', config('app.key', 'keuangan-hashid'));

        return new Hashids($salt, 10);
    }

    public static function encode(int|string $id): string
    {
        return self::generator()->encode((int) $id);
    }

    public static function decode(string $hash): ?int
    {
        if (ctype_digit($hash)) {
            return (int) $hash;
        }

        $decoded = self::generator()->decode($hash);

        return isset($decoded[0]) ? (int) $decoded[0] : null;
    }
}
