<?php

declare(strict_types=1);

namespace App\Admin;

use App\Services\PriceService;

/** Cost, sale price and profit rules for admins. Results are confidential and never reach public pages. */
final class PriceRules
{
    /** Columns whose changes are written to the price history. */
    public const TRACKED = ['net_price', 'fixed_net_price', 'multiplier', 'manual_sale_price', 'min_sale', 'percent', 'currency', 'is_active'];

    public function __construct(private Db $db, private PriceService $prices)
    {
    }

    /**
     * @param array<string, mixed> $row option, extra, zone or child rule
     * @return array{net: float, sale: float, margin: float, percent: float}|null null when the row has no fixed price
     */
    public function summary(array $row, ?float $tripMultiplier = null): ?array
    {
        $net = $row['net_price'] ?? $row['fixed_net_price'] ?? null;
        $manual = $row['manual_sale_price'] ?? null;
        if ($net === null && $manual === null) {
            return null;
        }
        $net = (float) $net;
        // The minimum is ignored on purpose: a price below it must be reported, not hidden.
        $sale = $this->prices->computeSalePrice(
            $net,
            isset($row['multiplier']) ? (float) $row['multiplier'] : null,
            $tripMultiplier,
            $manual !== null ? (float) $manual : null
        );

        return ['net' => $net, 'sale' => $sale, 'margin' => round($sale - $net, 2), 'percent' => $sale > 0 ? round(($sale - $net) / $sale * 100) : 0.0];
    }

    /**
     * Refuses a sale price under the agreed minimum.
     *
     * @param array<string, mixed> $values
     * @return array<string, string> errors by field
     */
    public function check(array $values, ?float $tripMultiplier = null): array
    {
        $summary = $this->summary($values, $tripMultiplier);
        if ($summary === null) {
            return [];
        }
        $field = ($values['manual_sale_price'] ?? null) !== null ? 'manual_sale_price' : 'multiplier';
        $sale = self::number($summary['sale']);
        if ($summary['sale'] <= 0) {
            return [$field => 'سعر البيع يجب أن يكون أكبر من صفر.'];
        }
        if ($this->prices->isBelowMinSale($summary['sale'], isset($values['min_sale']) ? (float) $values['min_sale'] : null)) {
            return [$field => "سعر البيع {$sale} أقل من الحد الأدنى " . self::number((float) $values['min_sale']) . '.'];
        }

        return [];
    }

    /**
     * Prices that a new shared multiplier would push under their minimum.
     *
     * @param int|null $tripId one trip, or null for every trip that follows the site multiplier
     * @return list<string> readable descriptions
     */
    public function blockedByMultiplier(float $multiplier, ?int $tripId): array
    {
        $scope = $tripId !== null ? 't.id = ?' : 't.multiplier IS NULL';
        $blocked = [];
        foreach (['trip_options', 'trip_extras'] as $table) {
            $rows = $this->db->rows(
                "SELECT tr.name, p.net_price, p.min_sale, p.currency
                 FROM {$table} p
                 INNER JOIN trips t ON t.id = p.trip_id
                 INNER JOIN trip_translations tr ON tr.trip_id = t.id AND tr.locale = 'ar'
                 WHERE {$scope} AND p.is_active = 1 AND p.multiplier IS NULL AND p.manual_sale_price IS NULL
                   AND p.min_sale IS NOT NULL",
                $tripId !== null ? [$tripId] : []
            );
            foreach ($rows as $row) {
                if ($this->prices->isBelowMinSale(round((float) $row['net_price'] * $multiplier, 2), (float) $row['min_sale'])) {
                    $blocked[] = $row['name'] . ' (الحد الأدنى ' . self::number((float) $row['min_sale']) . ' ' . $row['currency'] . ')';
                }
            }
        }

        return $blocked;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param list<string> $fields
     */
    public function record(string $entity, int $id, array $before, array $after, ?int $userId, array $fields = self::TRACKED): void
    {
        foreach ($fields as $field) {
            if (!array_key_exists($field, $after)) {
                continue;
            }
            $old = self::comparable($before[$field] ?? null);
            $new = self::comparable($after[$field]);
            if ($old !== $new) {
                $this->db->insert('price_history', [
                    'entity_type' => $entity,
                    'entity_id' => $id,
                    'field_name' => $field,
                    'old_value' => $old,
                    'new_value' => $new,
                    'changed_by' => $userId,
                ]);
            }
        }
    }

    private static function comparable(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? self::number((float) $value) : (string) $value;
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }
}
