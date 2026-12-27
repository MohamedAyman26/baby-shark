<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PricingRepository;
use App\Repositories\SettingsRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The single source of truth for what a customer pays.
 * Input is untrusted; output never contains cost data.
 */
final class PriceCalculator
{
    public const HOME_ZONE = 'hurghada';
    public const OTHER_ZONE = 'other';
    public const MAX_ADULTS = 50;
    public const MAX_CHILDREN = 20;
    public const MAX_DAYS_AHEAD = 365;

    private const TIMEZONE = 'Africa/Cairo';
    private const ADULT_PRICE_AGE = 10;
    private const OLDEST_CHILD_AGE = 17;
    private const WEEKDAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    public function __construct(
        private PricingRepository $pricing,
        private PriceService $prices,
        private SettingsRepository $settings
    ) {
    }

    /**
     * @param array<string, mixed> $rawInput
     * @param bool $forBooking when true, a date (and a time where the trip has several) is mandatory
     * @return array<string, mixed>
     */
    public function calculate(
        int $tripId,
        array $rawInput,
        ?DateTimeImmutable $now = null,
        bool $forBooking = false
    ): array {
        $input = BookingInput::normalize($rawInput);
        $children = $input['children'];
        $people = $input['adults'] + count($children);
        $result = new PriceCalculation($people);
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone(self::TIMEZONE));

        $trip = $this->pricing->trip($tripId);
        if ($trip === null) {
            return $result->reject('trip', 'trip_unavailable')->toArray();
        }
        if ($trip['price_status'] === 'needs_review') {
            return $result->reject('trip', 'quote_only')->toArray();
        }

        if ($input['adults'] < 1 || $input['adults'] > self::MAX_ADULTS) {
            $result->reject('adults', 'people_invalid', ['max' => self::MAX_ADULTS]);
        }
        if (count($children) > self::MAX_CHILDREN) {
            $result->reject('children', 'too_many_children', ['max' => self::MAX_CHILDREN]);
        }
        $this->checkChildren($trip, $children, $result);
        $this->checkDateAndSlot($trip, $input, $now, $forBooking, $result);

        $option = $this->selectOption($trip, $input, $result);
        if ($option === null) {
            return $result->toArray();
        }

        $tripMultiplier = self::nullableFloat($trip['multiplier']);
        $adultPrice = $this->prices->computeOptionSalePrice($option, $tripMultiplier);
        $currency = strtoupper((string) $option['currency']);
        $result->setOption([
            'id' => (int) $option['id'],
            'tier' => (string) $option['tier'],
            'audience' => (string) $option['audience'],
            'transfer' => (string) $option['transfer'],
            'unit' => (string) $option['unit'],
            'currency' => $currency,
            'unit_price' => $adultPrice,
        ]);

        if ($option['unit'] === 'unconfirmed') {
            $result->needsTeam('unit_unconfirmed');
        } elseif ($option['unit'] === 'group') {
            $maxPeople = $option['max_people'] !== null ? (int) $option['max_people'] : null;
            if ($maxPeople !== null && $people > $maxPeople) {
                $result->reject('adults', 'over_capacity', ['max' => $maxPeople]);
            }
            $result->addLine('group', 1, $adultPrice, $currency, null, ['tier' => (string) $option['tier']]);
        } else {
            $result->addLine(
                'adults',
                $input['adults'],
                $adultPrice,
                $currency,
                null,
                ['tier' => (string) $option['tier']]
            );
            $this->addChildLines($trip, $children, $adultPrice, $currency, $result);
        }

        // Discounts apply to the trip price only, so they are computed before transfers and extras.
        $discounts = $this->discounts($tripId, $input['promo_code'], $option, $now, $result);
        $this->addTransfer($tripId, $input, $people, $result);
        $this->addExtras($trip, $input, $people, $result);
        foreach ($discounts as $discount) {
            $result->addLine(
                'discount',
                1,
                -$discount['amount'],
                $discount['currency'],
                $discount['percent'],
                $discount['params']
            );
        }

        return $result->toArray();
    }

    /**
     * @param array<string, mixed> $trip
     * @param list<array{age: ?int, diving: bool, riding_alone: bool}> $children
     */
    private function checkChildren(array $trip, array $children, PriceCalculation $result): void
    {
        if ($children === []) {
            return;
        }
        if ($trip['child_mode'] === 'not_allowed') {
            $result->reject('children', 'children_not_allowed');
            return;
        }
        if ($trip['child_mode'] === 'adults_only') {
            $result->reject('children', 'adults_only');
            return;
        }

        foreach ($children as $child) {
            if ($child['age'] === null) {
                $result->missing('children', 'child_age_required');
                return;
            }
            if ($child['age'] > self::OLDEST_CHILD_AGE) {
                $result->reject('children', 'child_age_invalid', ['max' => self::OLDEST_CHILD_AGE]);
                return;
            }
        }
    }

    /**
     * @param array<string, mixed> $trip
     * @param array<string, mixed> $input
     */
    private function checkDateAndSlot(
        array $trip,
        array $input,
        DateTimeImmutable $now,
        bool $forBooking,
        PriceCalculation $result
    ): void {
        $tripId = (int) $trip['id'];
        $isToday = false;

        if ($input['date'] === '') {
            if ($forBooking) {
                $result->missing('date', 'date_required');
            }
        } else {
            $isToday = $this->checkDate($trip, $input['date'], $now, $result);
        }

        $slots = $this->pricing->slots($tripId);
        if ($slots === []) {
            return;
        }

        $code = $input['slot'];
        if ($code === '') {
            if (count($slots) > 1) {
                if ($forBooking) {
                    $result->missing('slot', 'slot_required');
                }
                return;
            }
            $code = (string) $slots[0]['slot_code'];
        }

        foreach ($slots as $slot) {
            if ((string) $slot['slot_code'] !== $code) {
                continue;
            }
            $result->setSlot([
                'code' => $code,
                'en' => (string) $slot['label_en'],
                'ar' => (string) $slot['label_ar'],
            ]);
            if ($isToday && preg_match('/^(\d{2}:\d{2})/', $code, $match) === 1 && $match[1] <= $now->format('H:i')) {
                $result->reject('slot', 'slot_past');
            }
            return;
        }

        $result->reject('slot', 'slot_invalid');
    }

    /**
     * @param array<string, mixed> $trip
     * @return bool whether the date is today in Cairo
     */
    private function checkDate(array $trip, string $value, DateTimeImmutable $now, PriceCalculation $result): bool
    {
        $date = BookingInput::parseDate($value);
        if ($date === null) {
            $result->reject('date', 'date_invalid');
            return false;
        }

        $day = $date->format('Y-m-d');
        $today = $now->format('Y-m-d');
        $advanceDays = (int) $trip['requires_advance_days'];

        if ($day < $today) {
            $result->reject('date', 'date_past');
            return false;
        }
        if ($day < $now->modify('+' . $advanceDays . ' days')->format('Y-m-d')) {
            $result->reject('date', 'date_advance', ['days' => $advanceDays]);
            return false;
        }
        if ($day > $now->modify('+' . self::MAX_DAYS_AHEAD . ' days')->format('Y-m-d')) {
            $result->reject('date', 'date_too_far');
            return false;
        }

        $weekday = self::WEEKDAYS[(int) $date->format('w')];
        if ((int) $trip['is_daily'] !== 1) {
            $available = $this->pricing->weekdays((int) $trip['id']);
            if ($available === []) {
                $result->needsTeam('date_to_confirm');
            } elseif (!in_array($weekday, $available, true)) {
                $result->reject('date', 'date_day_unavailable', [
                    'weekdays' => array_values(array_intersect(self::WEEKDAYS, $available)),
                ]);
                return false;
            }
        }

        $quoteWeekdays = json_decode((string) ($trip['quote_weekdays'] ?? '[]'), true);
        if (is_array($quoteWeekdays) && in_array($weekday, $quoteWeekdays, true)) {
            $result->needsTeam('quote_weekday');
        }

        return $day === $today;
    }

    /**
     * @param array<string, mixed> $trip
     * @param array<string, mixed> $input
     * @return array<string, mixed>|null
     */
    private function selectOption(array $trip, array $input, PriceCalculation $result): ?array
    {
        $options = $this->pricing->options((int) $trip['id']);
        if ($options === []) {
            $result->reject('trip', 'quote_only');
            return null;
        }

        $isSplit = array_filter($options, static fn (array $o): bool => $o['audience'] !== 'all') !== [];
        if ($isSplit && $input['audience'] === '') {
            $result->missing('audience', 'audience_required');
            return null;
        }

        $tiers = array_values(array_unique(array_column($options, 'tier')));
        $tier = $input['tier'];
        if ($tier === '' && count($tiers) === 1) {
            $tier = (string) $tiers[0];
        }
        if ($tier === '') {
            $result->missing('tier', 'tier_required');
            return null;
        }

        $sameTier = array_filter($options, static fn (array $o): bool => $o['tier'] === $tier);
        if ($sameTier === []) {
            $result->reject('tier', 'tier_invalid');
            return null;
        }

        $forAudience = array_filter(
            $sameTier,
            static fn (array $o): bool => $o['audience'] !== 'all' && $o['audience'] === $input['audience']
        );
        if ($forAudience === []) {
            $forAudience = array_filter($sameTier, static fn (array $o): bool => $o['audience'] === 'all');
        }
        if ($forAudience === []) {
            $result->reject('tier', 'tier_not_for_audience');
            return null;
        }

        $forTransfer = array_filter(
            $forAudience,
            static fn (array $o): bool => $o['transfer'] === $input['transfer']
        );
        if ($forTransfer === []) {
            $forTransfer = array_filter(
                $forAudience,
                static fn (array $o): bool => in_array($o['transfer'], ['same', 'unspecified'], true)
            );
        }
        if ($forTransfer === []) {
            if ($input['transfer'] === 'with' && $this->pricing->hasManualTransferRule((int) $trip['id'])) {
                $result->needsTeam('transfer_quote');
                return null;
            }
            $result->reject(
                'transfer',
                $input['transfer'] === 'with' ? 'transfer_not_offered' : 'transfer_always_included'
            );
            return null;
        }

        $travelsAlone = $input['adults'] === 1 && $input['children'] === [];
        $standard = null;
        foreach ($forTransfer as $option) {
            if ($option['condition_code'] === 'single_traveler') {
                if ($travelsAlone) {
                    return $option;
                }
                continue;
            }
            $standard ??= $option;
        }

        if ($standard === null) {
            $result->needsTeam('unit_unconfirmed');
        }

        return $standard;
    }

    /**
     * @param array<string, mixed> $trip
     * @param list<array{age: ?int, diving: bool, riding_alone: bool}> $children
     */
    private function addChildLines(
        array $trip,
        array $children,
        float $adultPrice,
        string $currency,
        PriceCalculation $result
    ): void {
        if ($children === [] || in_array($trip['child_mode'], ['not_allowed', 'adults_only'], true)) {
            return;
        }

        $rules = $this->pricing->childRules((int) $trip['id']);
        $oneFreeOnly = $this->settings->getBool('free_infant_per_family_enabled');
        $freeUsed = false;

        foreach ($children as $child) {
            $age = $child['age'];
            if ($age === null) {
                continue;
            }

            $paysAdultPrice = $age >= self::ADULT_PRICE_AGE
                || ((int) $trip['asks_child_diving'] === 1 && $child['diving'])
                || ((int) $trip['asks_child_riding'] === 1 && $child['riding_alone']);
            $isManual = $trip['child_mode'] === 'manual' && $age < self::ADULT_PRICE_AGE;

            if ($paysAdultPrice && !$isManual) {
                $result->addLine('child', 1, $adultPrice, $currency, 100.0, ['age' => $age]);
                continue;
            }

            $rule = $isManual ? null : self::childRule($rules, $age);
            if ($rule === null) {
                $result->needsTeam('child_price');
                continue;
            }

            if ($rule['percent'] !== null) {
                $percent = (float) $rule['percent'];
                if ($percent === 0.0 && $oneFreeOnly) {
                    $percent = $freeUsed ? 50.0 : 0.0;
                    $freeUsed = true;
                }
                $result->addLine(
                    'child',
                    1,
                    round($adultPrice * $percent / 100, 2),
                    $currency,
                    $percent,
                    ['age' => $age]
                );
                continue;
            }

            $fixedPrice = $this->prices->computeChildFixedSalePrice($rule, self::nullableFloat($trip['multiplier']));
            if ($fixedPrice === null) {
                $result->needsTeam('child_price');
                continue;
            }
            $result->addLine(
                'child',
                1,
                $fixedPrice,
                (string) ($rule['fixed_currency'] ?: $currency),
                null,
                ['age' => $age]
            );
        }
    }

    /**
     * @param list<array<string, mixed>> $rules
     * @return array<string, mixed>|null
     */
    private static function childRule(array $rules, int $age): ?array
    {
        foreach ($rules as $rule) {
            if ($age >= (float) $rule['age_from'] && $age <= (float) $rule['age_to']) {
                return $rule;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $input */
    private function addTransfer(int $tripId, array $input, int $people, PriceCalculation $result): void
    {
        if ($input['transfer'] !== 'with') {
            return;
        }

        $slug = $input['zone'];
        if ($slug === '') {
            $result->missing('zone', 'zone_required');
            return;
        }
        if ($slug === self::HOME_ZONE) {
            return;
        }
        if ($slug === self::OTHER_ZONE) {
            $result->needsTeam('transfer_quote');
            return;
        }

        $zone = $this->pricing->zone($tripId, $slug);
        if ($zone === null) {
            $result->reject('zone', 'zone_invalid');
            return;
        }

        $rule = (string) ($zone['rule_type'] ?? 'surcharge');
        if ($rule === 'unavailable') {
            $result->reject('zone', 'zone_unavailable');
        } elseif ($rule === 'manual_quote') {
            $result->needsTeam('transfer_quote');
        } elseif ($rule === 'surcharge') {
            $fee = $this->prices->computeSalePrice(
                (float) $zone['net_price'],
                self::nullableFloat($zone['multiplier']),
                null,
                self::nullableFloat($zone['manual_sale_price'])
            );
            $result->addLine('zone_transfer', $people, $fee, (string) $zone['currency'], null, [
                'en' => (string) $zone['name_en'],
                'ar' => (string) $zone['name_ar'],
            ]);
        }
    }

    /**
     * @param array<string, mixed> $trip
     * @param array<string, mixed> $input
     */
    private function addExtras(array $trip, array $input, int $people, PriceCalculation $result): void
    {
        if ($input['extras'] === []) {
            return;
        }

        foreach ($this->pricing->extras((int) $trip['id']) as $extra) {
            $quantity = $input['extras'][(int) $extra['id']] ?? 0;
            if ($quantity === 0) {
                continue;
            }
            if ($extra['audience'] !== 'all' && $extra['audience'] !== $input['audience']) {
                $result->reject('extras', 'extra_not_for_audience');
                continue;
            }
            if ($quantity > $people) {
                $result->reject('extras', 'extra_quantity', ['max' => $people]);
                continue;
            }

            $price = $this->prices->computeOptionSalePrice($extra, self::nullableFloat($trip['multiplier']));
            $result->addLine('extra', $quantity, $price, (string) $extra['currency'], null, [
                'id' => (int) $extra['id'],
                'en' => (string) $extra['name_en'],
                'ar' => (string) $extra['name_ar'],
            ]);
        }
    }

    /**
     * Picks the best single offer and returns one discount per currency.
     *
     * @param array<string, mixed> $option
     * @return list<array{amount: float, currency: string, percent: float, params: array<string, string>}>
     */
    private function discounts(
        int $tripId,
        string $promoCode,
        array $option,
        DateTimeImmutable $now,
        PriceCalculation $result
    ): array {
        $best = null;
        $codeFound = false;
        foreach ($this->pricing->activeOffers($tripId, $now->format('Y-m-d H:i:s')) as $offer) {
            $code = trim((string) ($offer['code'] ?? ''));
            if ($code !== '') {
                if ($promoCode === '' || mb_strtolower($code) !== mb_strtolower($promoCode)) {
                    continue;
                }
                $codeFound = true;
            }
            if ($best === null || (float) $offer['discount_percent'] > (float) $best['discount_percent']) {
                $best = $offer;
            }
        }

        if ($promoCode !== '' && !$codeFound) {
            $result->warn('promo_code', 'promo_invalid');
        }
        if ($best === null) {
            return [];
        }

        $percent = min(100.0, (float) $best['discount_percent']);
        $floor = self::nullableFloat($option['min_sale']) ?? 0.0;
        $byCurrency = [];
        foreach ($result->lines() as $line) {
            // Children with a fixed price keep it: that price has no floor to protect.
            if ($line['type'] === 'child' && $line['percent'] === null) {
                continue;
            }
            $share = $line['type'] === 'child' ? $line['percent'] / 100 : 1.0;
            $lowestUnit = min($line['unit_price'], round($floor * $share, 2));
            $discountedUnit = max($lowestUnit, round($line['unit_price'] * (1 - $percent / 100), 2));
            $saving = round(($line['unit_price'] - $discountedUnit) * $line['qty'], 2);
            $byCurrency[$line['currency']] = round(($byCurrency[$line['currency']] ?? 0.0) + $saving, 2);
        }

        $discounts = [];
        foreach ($byCurrency as $currency => $amount) {
            if ($amount > 0) {
                $discounts[] = [
                    'amount' => $amount,
                    'currency' => (string) $currency,
                    'percent' => $percent,
                    'params' => ['en' => (string) $best['title_en'], 'ar' => (string) $best['title_ar']],
                ];
            }
        }

        return $discounts;
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value !== null && is_numeric($value) ? (float) $value : null;
    }
}
