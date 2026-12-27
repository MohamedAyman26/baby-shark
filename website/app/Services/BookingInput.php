<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Turns an untrusted request array into a fixed set of typed booking fields.
 * Anything not listed here (price, status, reference...) is dropped.
 */
final class BookingInput
{
    /** Fields that affect the price; safe to send in a URL. */
    public const PRICING_FIELDS = [
        'tier', 'audience', 'transfer', 'zone', 'date', 'slot', 'adults', 'children', 'extras', 'promo_code',
        'children_count',
    ];

    /** Maximum lengths, matching the database columns. */
    public const MAX_LENGTHS = [
        'name' => 150,
        'whatsapp' => 40,
        'hotel_name' => 200,
        'hotel_location' => 200,
        'notes' => 1000,
        'promo_code' => 64,
    ];

    /**
     * @param array<string, mixed> $raw
     * @return array{
     *   tier: string, audience: string, transfer: string, zone: string, date: string, slot: string,
     *   adults: int, children: list<array{age: ?int, diving: bool, riding_alone: bool}>,
     *   extras: array<int, int>, promo_code: string, name: string, phone_iso: string, whatsapp: string,
     *   hotel_name: string, hotel_location: string, notes: string
     * }
     */
    public static function normalize(array $raw): array
    {
        $audience = self::text($raw, 'audience');

        return [
            'tier' => mb_substr(self::text($raw, 'tier'), 0, 50),
            'audience' => in_array($audience, ['egyptian', 'foreign_arab'], true) ? $audience : '',
            'transfer' => self::text($raw, 'transfer') === 'with' ? 'with' : 'without',
            'zone' => mb_substr(self::text($raw, 'zone'), 0, 191),
            'date' => mb_substr(self::text($raw, 'date'), 0, 20),
            'slot' => mb_substr(self::text($raw, 'slot'), 0, 64),
            'adults' => self::integer($raw['adults'] ?? 1) ?? 0,
            'children' => self::children($raw['children'] ?? [], self::integer($raw['children_count'] ?? null)),
            'extras' => self::extras($raw['extras'] ?? []),
            'promo_code' => self::text($raw, 'promo_code'),
            'name' => self::text($raw, 'name'),
            'phone_iso' => strtoupper(mb_substr(self::text($raw, 'phone_iso'), 0, 2)),
            'whatsapp' => self::text($raw, 'whatsapp'),
            'hotel_name' => self::text($raw, 'hotel_name'),
            'hotel_location' => self::text($raw, 'hotel_location'),
            'notes' => self::text($raw, 'notes', true),
        ];
    }

    /** Accepts only a real calendar date written as YYYY-MM-DD. */
    public static function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Africa/Cairo'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** @param array<string, mixed> $raw */
    public static function text(array $raw, string $key, bool $multiline = false): string
    {
        $value = $raw[$key] ?? '';
        if (!is_scalar($value) || !mb_check_encoding((string) $value, 'UTF-8')) {
            return '';
        }

        $pattern = $multiline ? '/[^\P{C}\n\t]+/u' : '/\p{Cc}+/u';
        $clean = str_replace("\r\n", "\n", (string) $value);

        return trim(preg_replace($pattern, ' ', $clean) ?? '');
    }

    public static function integer(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer === false ? null : $integer;
    }

    /**
     * The submitted count wins over the list, so a visitor without JavaScript is asked for missing ages.
     *
     * @return list<array{age: ?int, diving: bool, riding_alone: bool}>
     */
    private static function children(mixed $raw, ?int $count): array
    {
        $raw = is_array($raw) ? $raw : [];
        // One more than the limit is kept so the calculator can report it.
        $limit = PriceCalculator::MAX_CHILDREN + 1;
        if ($count !== null) {
            $limit = max(0, min($limit, $count));
            $raw = array_pad(array_slice($raw, 0, $limit), $limit, []);
        }

        $children = [];
        foreach (array_slice($raw, 0, $limit) as $child) {
            if (!is_array($child)) {
                continue;
            }
            $age = self::integer($child['age'] ?? null);
            $children[] = [
                'age' => $age !== null && $age >= 0 ? $age : null,
                'diving' => self::flag($child['diving'] ?? false),
                'riding_alone' => self::flag($child['riding_alone'] ?? false),
            ];
        }

        return $children;
    }

    private static function flag(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'on';
    }

    /** @return array<int, int> */
    private static function extras(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $extras = [];
        foreach (array_slice($raw, 0, 50, true) as $id => $quantity) {
            $quantity = self::integer($quantity);
            if (is_int($id) && $quantity !== null && $quantity > 0) {
                $extras[$id] = $quantity;
            }
        }

        return $extras;
    }
}
