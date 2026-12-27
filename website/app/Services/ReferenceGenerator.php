<?php

declare(strict_types=1);

namespace App\Services;

final class ReferenceGenerator
{
    /** No 0/O, 1/I/L: references are read aloud and typed by hand. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function make(string $prefix, int $length = 8): string
    {
        $reference = '';
        for ($i = 0; $i < $length; $i++) {
            $reference .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $prefix . '-' . $reference;
    }
}
