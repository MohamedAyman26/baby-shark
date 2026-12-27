<?php

declare(strict_types=1);

namespace App\Services;

final class PriceService
{
    public const DEFAULT_MULTIPLIER = 2.0;

    /** @var array<string, int> */
    private const CURRENCY_ORDER = ['EGP' => 1, 'USD' => 2, 'EUR' => 3];

    /** @var array<string, int> */
    private const AUDIENCE_ORDER = ['all' => 1, 'egyptian' => 2, 'foreign_arab' => 3];

    private float $globalMultiplier;

    public function __construct(float $globalMultiplier = self::DEFAULT_MULTIPLIER)
    {
        $this->globalMultiplier = $globalMultiplier > 0 ? $globalMultiplier : self::DEFAULT_MULTIPLIER;
    }

    public function globalMultiplier(): float
    {
        return $this->globalMultiplier;
    }

    /**
     * Single source of truth for computing a sale price:
     * manual_sale_price, else round(net * (optionMultiplier ?? tripMultiplier ?? global)), 2 decimals;
     * never below min_sale when min_sale is present.
     */
    public function computeSalePrice(
        float $netPrice,
        ?float $optionMultiplier = null,
        ?float $tripMultiplier = null,
        ?float $manualSalePrice = null,
        ?float $minSale = null
    ): float {
        if ($manualSalePrice !== null) {
            $sale = round($manualSalePrice, 2);
        } else {
            $multiplier = $optionMultiplier ?? $tripMultiplier ?? $this->globalMultiplier;
            $sale = round($netPrice * $multiplier, 2);
        }

        if ($minSale !== null) {
            $min = round($minSale, 2);
            if ($sale < $min) {
                $sale = $min;
            }
        }

        return $sale;
    }

    public function isBelowMinSale(float $salePrice, ?float $minSale): bool
    {
        if ($minSale === null) {
            return false;
        }

        return round($salePrice, 2) + 0.0001 < round($minSale, 2);
    }

    /**
     * Computes sale price from a raw DB option row without returning any cost keys.
     *
     * @param array<string, mixed> $row
     */
    public function computeOptionSalePrice(array $row, ?float $tripMultiplier = null): float
    {
        $net = isset($row['net_price']) && is_numeric($row['net_price']) ? (float) $row['net_price'] : 0.0;
        $optMult = isset($row['multiplier']) && is_numeric($row['multiplier']) ? (float) $row['multiplier'] : null;
        $effectiveTripMult = $tripMultiplier ?? (
            isset($row['trip_multiplier']) && is_numeric($row['trip_multiplier'])
                ? (float) $row['trip_multiplier']
                : null
        );
        $manual = isset($row['manual_sale_price']) && is_numeric($row['manual_sale_price'])
            ? (float) $row['manual_sale_price']
            : null;
        $minSale = isset($row['min_sale']) && is_numeric($row['min_sale']) ? (float) $row['min_sale'] : null;

        return $this->computeSalePrice($net, $optMult, $effectiveTripMult, $manual, $minSale);
    }

    /**
     * Computes fixed sale price for a child rule row if one is configured.
     *
     * @param array<string, mixed> $row
     */
    public function computeChildFixedSalePrice(array $row, ?float $tripMultiplier = null): ?float
    {
        $hasManual = isset($row['manual_sale_price']) && is_numeric($row['manual_sale_price']);
        $hasNet = isset($row['fixed_net_price']) && is_numeric($row['fixed_net_price']);

        if (!$hasManual && !$hasNet) {
            return null;
        }

        $net = $hasNet ? (float) $row['fixed_net_price'] : 0.0;
        $ruleMult = isset($row['multiplier']) && is_numeric($row['multiplier']) ? (float) $row['multiplier'] : null;
        $manual = $hasManual ? (float) $row['manual_sale_price'] : null;

        return $this->computeSalePrice($net, $ruleMult, $tripMultiplier, $manual, null);
    }

    /**
     * Formats money using Latin digits in both locales.
     * English: "2,000 EGP", "$130", "€50"
     * Arabic:  "2,000 ج.م", "130 $", "50 €"
     */
    public static function formatMoney(float $amount, string $currency, string $locale = 'en'): string
    {
        $code = strtoupper(trim($currency));
        $decimals = abs($amount - round($amount)) < 0.005 ? 0 : 2;
        $number = number_format($amount, $decimals, '.', ',');

        if ($locale === 'ar') {
            return match ($code) {
                'EGP' => $number . ' ج.م',
                'USD' => $number . ' $',
                'EUR' => $number . ' €',
                default => $number . ' ' . $code,
            };
        }

        return match ($code) {
            'EGP' => $number . ' EGP',
            'USD' => '$' . $number,
            'EUR' => '€' . $number,
            default => $number . ' ' . $code,
        };
    }

    /**
     * Computes lowest active sale price per audience/currency without mixing currencies.
     *
     * @param list<array{audience: string, currency: string, sale_price: float, unit?: string}> $publicOptions
     * @return list<array{audience: string, currency: string, amount: float, unit: string}>
     */
    public function buildFromPrices(array $publicOptions): array
    {
        if ($publicOptions === []) {
            return [];
        }

        $hasSplitAudience = false;
        foreach ($publicOptions as $opt) {
            if (($opt['audience'] ?? 'all') !== 'all') {
                $hasSplitAudience = true;
                break;
            }
        }

        /** @var array<string, array<string, array{audience: string, currency: string, amount: float, unit: string}>> $buckets */
        $buckets = [];

        if ($hasSplitAudience) {
            foreach (['egyptian', 'foreign_arab'] as $targetAudience) {
                foreach ($publicOptions as $opt) {
                    $aud = (string) ($opt['audience'] ?? 'all');
                    if ($aud !== $targetAudience && $aud !== 'all') {
                        continue;
                    }
                    $curr = strtoupper((string) ($opt['currency'] ?? 'EGP'));
                    $amt = (float) ($opt['sale_price'] ?? 0.0);
                    $unit = (string) ($opt['unit'] ?? 'person');

                    if (!isset($buckets[$targetAudience][$curr]) || $amt < $buckets[$targetAudience][$curr]['amount']) {
                        $buckets[$targetAudience][$curr] = [
                            'audience' => $targetAudience,
                            'currency' => $curr,
                            'amount' => $amt,
                            'unit' => $unit,
                        ];
                    }
                }
            }

            // Collapse identical (currency, amount) across both audiences into 'all'.
            $eg = $buckets['egyptian'] ?? [];
            $fa = $buckets['foreign_arab'] ?? [];
            $allCurrencies = array_unique(array_merge(array_keys($eg), array_keys($fa)));
            $result = [];

            foreach ($allCurrencies as $curr) {
                if (isset($eg[$curr], $fa[$curr]) && abs($eg[$curr]['amount'] - $fa[$curr]['amount']) < 0.005) {
                    $result[] = [
                        'audience' => 'all',
                        'currency' => $curr,
                        'amount' => $eg[$curr]['amount'],
                        'unit' => $eg[$curr]['unit'],
                    ];
                } else {
                    if (isset($eg[$curr])) {
                        $result[] = $eg[$curr];
                    }
                    if (isset($fa[$curr])) {
                        $result[] = $fa[$curr];
                    }
                }
            }
        } else {
            $result = [];
            foreach ($publicOptions as $opt) {
                $curr = strtoupper((string) ($opt['currency'] ?? 'EGP'));
                $amt = (float) ($opt['sale_price'] ?? 0.0);
                $unit = (string) ($opt['unit'] ?? 'person');

                if (!isset($buckets['all'][$curr]) || $amt < $buckets['all'][$curr]['amount']) {
                    $buckets['all'][$curr] = [
                        'audience' => 'all',
                        'currency' => $curr,
                        'amount' => $amt,
                        'unit' => $unit,
                    ];
                }
            }
            foreach ($buckets['all'] ?? [] as $entry) {
                $result[] = $entry;
            }
        }

        usort($result, static function (array $a, array $b): int {
            $audCmp = (self::AUDIENCE_ORDER[$a['audience']] ?? 9) <=> (self::AUDIENCE_ORDER[$b['audience']] ?? 9);
            if ($audCmp !== 0) {
                return $audCmp;
            }
            $curCmp = (self::CURRENCY_ORDER[$a['currency']] ?? 9) <=> (self::CURRENCY_ORDER[$b['currency']] ?? 9);
            if ($curCmp !== 0) {
                return $curCmp;
            }
            return strcmp($a['currency'], $b['currency']);
        });

        return $result;
    }

    /**
     * @param list<array{audience: string, currency: string, amount: float, unit: string}> $fromPrices
     * @return list<array{audience: string, currency: string, amount: float, unit: string}>
     */
    public function filterFromPricesForAudience(array $fromPrices, ?string $audience): array
    {
        if ($audience !== 'egyptian' && $audience !== 'foreign_arab') {
            return $fromPrices;
        }

        $filtered = [];
        foreach ($fromPrices as $entry) {
            if ($entry['audience'] === 'all' || $entry['audience'] === $audience) {
                $filtered[] = $entry;
            }
        }

        return $filtered;
    }
}
