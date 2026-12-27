<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PricingRepository;
use DateTimeImmutable;
use DateTimeZone;

/** Choices offered by the booking form and the trip page calculator. */
final class TripFormOptions
{
    public function __construct(private PricingRepository $pricing)
    {
    }

    /**
     * @param array<string, mixed> $trip public trip data
     * @return array{
     *   tiers: list<array{code: string, from: array<string, float>}>, transfers: list<string>,
     *   zones: list<array{slug: string, name: string}>, min_date: string, max_date: string,
     *   allows_children: bool, max_people: ?int
     * }
     */
    public function forTrip(array $trip, string $locale): array
    {
        $isSplit = $trip['audience_scope'] === 'split';
        $tiers = [];
        $transferTypes = [];
        $maxPeople = null;

        foreach ($trip['options'] as $option) {
            $tiers[$option['tier']] ??= [];
            $transferTypes[$option['transfer']] = true;
            if ($option['unit'] === 'group' && $option['max_people'] !== null) {
                $maxPeople = max((int) $maxPeople, $option['max_people']);
            }
            // Prices that depend on nationality are shown only in the summary, once it is known.
            if ($isSplit || $option['condition_code'] !== null) {
                continue;
            }
            $current = $tiers[$option['tier']][$option['currency']] ?? null;
            if ($current === null || $option['sale_price'] < $current) {
                $tiers[$option['tier']][$option['currency']] = $option['sale_price'];
            }
        }

        $isFlexible = isset($transferTypes['same']) || isset($transferTypes['unspecified']);
        $transfers = [];
        if ($isFlexible || isset($transferTypes['with']) || $this->pricing->hasManualTransferRule((int) $trip['id'])) {
            $transfers[] = 'with';
        }
        if ($isFlexible || isset($transferTypes['without'])) {
            $transfers[] = 'without';
        }

        $today = new DateTimeImmutable('now', new DateTimeZone('Africa/Cairo'));
        $tierList = [];
        foreach ($trip['tiers'] as $tier) {
            $tierList[] = ['code' => $tier, 'from' => $tiers[$tier] ?? []];
        }

        return [
            'tiers' => $tierList,
            'transfers' => $transfers,
            'zones' => in_array('with', $transfers, true)
                ? $this->pricing->publicZones((int) $trip['id'], $locale)
                : [],
            'min_date' => $today->modify('+' . $trip['requires_advance_days'] . ' days')->format('Y-m-d'),
            'max_date' => $today->modify('+' . PriceCalculator::MAX_DAYS_AHEAD . ' days')->format('Y-m-d'),
            'allows_children' => !in_array($trip['child_mode'], ['not_allowed', 'adults_only'], true),
            'max_people' => $maxPeople,
        ];
    }

    /**
     * Fills in choices the visitor does not really have, such as the only package.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $options result of forTrip()
     * @param array<string, mixed> $provided raw values the visitor actually sent
     * @return array<string, mixed>
     */
    public static function withDefaults(array $input, array $options, array $provided): array
    {
        if ($input['tier'] === '' && $options['tiers'] !== []) {
            $input['tier'] = $options['tiers'][0]['code'];
        }
        if (!isset($provided['transfer']) || !in_array($input['transfer'], $options['transfers'], true)) {
            $input['transfer'] = $options['transfers'][0] ?? 'without';
        }
        if ($input['zone'] === '') {
            $input['zone'] = PriceCalculator::HOME_ZONE;
        }

        return $input;
    }
}
