<?php

declare(strict_types=1);

namespace App\Services;

final class PhoneNumber
{
    private const EGYPT_MOBILE = '/^20(?:10|11|12|15)\d{8}$/';

    /**
     * Returns digits in international order without "+", or null when the number cannot be right.
     * A number typed with + or 00 is trusted over the selected country.
     */
    public static function normalize(string $dialCode, string $typed, string $iso = ''): ?string
    {
        $dial = self::digits($dialCode);
        $typed = trim($typed);
        $digits = self::digits($typed);
        $isInternational = str_starts_with($typed, '+') || str_starts_with($digits, '00');

        if ($isInternational) {
            $number = ltrim($digits, '0');
        } elseif ($dial === '20' && preg_match(self::EGYPT_MOBILE, $digits) === 1) {
            $number = $digits;
        } elseif ($dial === '') {
            return null;
        } else {
            // Italian numbers keep their leading zero; everywhere else it is a trunk prefix.
            $number = $dial . (strtoupper($iso) === 'IT' ? $digits : ltrim($digits, '0'));
        }

        if (preg_match('/^[1-9]\d{7,14}$/', $number) !== 1) {
            return null;
        }
        if (str_starts_with($number, '20') && preg_match(self::EGYPT_MOBILE, $number) !== 1) {
            return null;
        }

        return $number;
    }

    /** Compares what a customer typed with a stored number, in any common way of writing it. */
    public static function matches(string $stored, string $typed): bool
    {
        $digits = self::digits($typed);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (hash_equals($stored, $digits)) {
            return true;
        }

        $national = ltrim($digits, '0');
        $countryLength = strlen($stored) - strlen($national);
        if (strlen($national) < 7 || $countryLength < 1 || $countryLength > 3) {
            return false;
        }

        return hash_equals(substr($stored, $countryLength), $national);
    }

    private static function digits(string $value): string
    {
        // Arabic-Indic and Persian digits are common on Arabic keyboards.
        $latin = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return preg_replace('/\D+/', '', $latin) ?? '';
    }
}
