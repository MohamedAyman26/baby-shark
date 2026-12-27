<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Raw pricing rows for the server-side calculator only.
 * Rows contain confidential cost columns: never hand them to a view or a response.
 */
final class PricingRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function trip(int $tripId): ?array
    {
        $rows = $this->fetchAll(
            'SELECT id, slug, price_status, child_mode, cancellation, multiplier, requires_advance_days,
                    quote_weekdays, asks_child_diving, asks_child_riding, is_daily
             FROM trips
             WHERE id = :id AND is_active = 1 AND archived_at IS NULL
             LIMIT 1',
            ['id' => $tripId]
        );

        return $rows[0] ?? null;
    }

    /** @return array{en: string, ar: string} */
    public function tripNames(int $tripId): array
    {
        $names = ['en' => '', 'ar' => ''];
        $rows = $this->fetchAll('SELECT locale, name FROM trip_translations WHERE trip_id = :id', ['id' => $tripId]);
        foreach ($rows as $row) {
            $names[(string) $row['locale']] = (string) $row['name'];
        }

        return ['en' => $names['en'], 'ar' => $names['ar']];
    }

    /** @return list<array<string, mixed>> */
    public function options(int $tripId): array
    {
        return $this->fetchAll(
            'SELECT id, tier, audience, transfer, unit, currency, net_price, multiplier,
                    manual_sale_price, min_sale, max_people, condition_code
             FROM trip_options
             WHERE trip_id = :id AND is_active = 1
             ORDER BY sort_order, id',
            ['id' => $tripId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function childRules(int $tripId): array
    {
        return $this->fetchAll(
            'SELECT age_from, age_to, percent, fixed_currency, fixed_net_price, multiplier, manual_sale_price
             FROM child_rules
             WHERE trip_id = :id
             ORDER BY age_from, sort_order, id',
            ['id' => $tripId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function extras(int $tripId): array
    {
        return $this->fetchAll(
            'SELECT id, name_en, name_ar, audience, currency, net_price, multiplier, manual_sale_price, min_sale
             FROM trip_extras
             WHERE trip_id = :id AND is_active = 1
             ORDER BY sort_order, id',
            ['id' => $tripId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function slots(int $tripId): array
    {
        return $this->fetchAll(
            'SELECT slot_code, label_en, label_ar
             FROM trip_slots
             WHERE trip_id = :id AND is_active = 1
             ORDER BY sort_order, id',
            ['id' => $tripId]
        );
    }

    /** @return list<string> */
    public function weekdays(int $tripId): array
    {
        $rows = $this->fetchAll('SELECT weekday FROM trip_days WHERE trip_id = :id', ['id' => $tripId]);

        return array_map(static fn (array $row): string => (string) $row['weekday'], $rows);
    }

    /** @return array<string, mixed>|null */
    public function zone(int $tripId, string $zoneSlug): ?array
    {
        $rows = $this->fetchAll(
            'SELECT z.id, z.slug, z.name_en, z.name_ar, z.currency, z.net_price, z.multiplier,
                    z.manual_sale_price, r.rule_type
             FROM transfer_zones z
             LEFT JOIN trip_zone_rules r ON r.zone_id = z.id AND r.trip_id = :trip
             WHERE z.slug = :slug AND z.is_active = 1
             LIMIT 1',
            ['trip' => $tripId, 'slug' => $zoneSlug]
        );

        return $rows[0] ?? null;
    }

    public function hasManualTransferRule(int $tripId): bool
    {
        $rows = $this->fetchAll(
            "SELECT 1
             FROM trip_zone_rules r
             INNER JOIN transfer_zones z ON z.id = r.zone_id AND z.is_active = 1
             WHERE r.trip_id = :id AND r.rule_type = 'manual_quote'
             LIMIT 1",
            ['id' => $tripId]
        );

        return $rows !== [];
    }

    /**
     * Pickup areas a customer can choose for this trip (public data, no fees).
     *
     * @return list<array{slug: string, name: string}>
     */
    public function publicZones(int $tripId, string $locale): array
    {
        $rows = $this->fetchAll(
            "SELECT z.slug, z.name_en, z.name_ar
             FROM transfer_zones z
             LEFT JOIN trip_zone_rules r ON r.zone_id = z.id AND r.trip_id = :id
             WHERE z.is_active = 1 AND (r.rule_type IS NULL OR r.rule_type <> 'unavailable')
             ORDER BY z.sort_order, z.id",
            ['id' => $tripId]
        );

        return array_map(
            static fn (array $row): array => [
                'slug' => (string) $row['slug'],
                'name' => (string) ($locale === 'ar' ? $row['name_ar'] : $row['name_en']),
            ],
            $rows
        );
    }

    /** @return list<array<string, mixed>> */
    public function activeOffers(int $tripId, string $now): array
    {
        return $this->fetchAll(
            'SELECT id, code, title_en, title_ar, discount_percent
             FROM offers
             WHERE is_active = 1
               AND discount_percent IS NOT NULL AND discount_percent > 0
               AND (trip_id IS NULL OR trip_id = :id)
               AND (starts_at IS NULL OR starts_at <= :starts_now)
               AND (ends_at IS NULL OR ends_at >= :ends_now)
             ORDER BY id',
            ['id' => $tripId, 'starts_now' => $now, 'ends_now' => $now]
        );
    }

    /**
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    private function fetchAll(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
