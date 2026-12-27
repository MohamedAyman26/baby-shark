<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lang;

/** Turns calculator results and booking snapshots into text in the visitor's language. */
final class BookingPresenter
{
    public function __construct(private Lang $lang)
    {
    }

    /**
     * Label/value pairs describing the booking, without empty rows.
     *
     * @param array<string, mixed> $snapshot
     * @return list<array{label: string, value: string}>
     */
    public function details(array $snapshot): array
    {
        $rows = [
            'booking_label_trip' => $this->localized($snapshot['trip']),
            'booking_label_package' => $this->tierName((string) $snapshot['tier']),
            'booking_label_nationality' => $snapshot['audience'] !== 'all' && $snapshot['audience'] !== ''
                ? $this->lang->get('audience_' . $snapshot['audience'])
                : '',
            'booking_label_date' => $this->date((string) $snapshot['date']),
            'booking_label_time' => is_array($snapshot['slot'] ?? null) ? $this->localized($snapshot['slot']) : '',
            'booking_label_people' => $this->people($snapshot),
            'booking_label_transfer' => $this->transfer($snapshot),
            'booking_label_hotel' => $this->join([$snapshot['hotel_name'], $snapshot['hotel_location']]),
            'booking_label_extras' => $this->extras($snapshot['extras']),
            'booking_label_name' => (string) $snapshot['customer_name'],
            'booking_label_notes' => (string) $snapshot['notes'],
        ];

        $details = [];
        foreach ($rows as $key => $value) {
            if ($value !== '') {
                $details[] = ['label' => $this->lang->get($key), 'value' => $value];
            }
        }

        return $details;
    }

    /**
     * @param array<string, mixed> $price
     * @return list<array{label: string, detail: string, amount: string}>
     */
    public function priceLines(array $price): array
    {
        $lines = [];
        foreach ($price['lines'] as $line) {
            $unit = $this->money((float) $line['unit_price'], (string) $line['currency']);
            $quantityDetail = $line['qty'] . ' × ' . $unit;
            $params = $line['params'];
            [$label, $detail] = match ($line['type']) {
                'adults' => [
                    $this->lang->get('price_line_adults', ['tier' => $this->tierName((string) $params['tier'])]),
                    $quantityDetail,
                ],
                'group' => [$this->lang->get('price_line_group'), $this->lang->get('price_line_group_detail')],
                'child' => [
                    $this->lang->get('price_line_child', ['age' => $this->age((int) $params['age'])]),
                    $this->childDetail($line['percent'] !== null ? (float) $line['percent'] : null),
                ],
                'zone_transfer' => [
                    $this->lang->get('price_line_transfer', ['zone' => $this->localized($params)]),
                    $quantityDetail,
                ],
                'discount' => [$this->localized($params), self::percent((float) $line['percent']) . '%'],
                default => [$this->localized($params), $quantityDetail],
            };
            $lines[] = [
                'label' => $label,
                'detail' => $detail,
                'amount' => $line['type'] === 'child' && (float) $line['amount'] === 0.0
                    ? $this->lang->get('price_free')
                    : $this->money((float) $line['amount'], (string) $line['currency']),
            ];
        }

        return $lines;
    }

    /**
     * One formatted total per currency; amounts in different currencies are never added together.
     *
     * @param array<string, mixed> $price
     * @return list<string>
     */
    public function totals(array $price): array
    {
        $totals = [];
        foreach ($price['totals'] as $currency => $amount) {
            $totals[] = $this->money((float) $amount, (string) $currency);
        }

        return $totals;
    }

    /**
     * @param array<string, mixed> $price
     * @return list<string>
     */
    public function manualNotes(array $price): array
    {
        return array_map(
            fn (string $reason): string => $this->lang->get('booking_manual_' . $reason),
            $price['manual_reasons']
        );
    }

    /**
     * @param list<array{field: string, code: string, params: array<string, mixed>}> $errors
     * @return array<string, string> the first message for each field
     */
    public function errors(array $errors): array
    {
        $messages = [];
        foreach ($errors as $error) {
            $params = $error['params'];
            if (is_array($params['weekdays'] ?? null)) {
                $params['weekdays'] = implode(
                    $this->lang->get('list_separator'),
                    array_map(fn (string $day): string => $this->lang->get('day_' . $day), $params['weekdays'])
                );
            }
            $messages[$error['field']] ??= $this->lang->get(
                'booking_error_' . $error['code'],
                array_map(static fn (mixed $value): string => (string) $value, $params)
            );
        }

        return $messages;
    }

    public function date(string $value): string
    {
        $date = BookingInput::parseDate($value);
        if ($date === null) {
            return '';
        }

        return $this->lang->get('date_long', [
            'weekday' => $this->lang->get('day_' . strtolower($date->format('D'))),
            'day' => $date->format('j'),
            'month' => $this->lang->get('month_' . $date->format('n')),
            'year' => $date->format('Y'),
        ]);
    }

    public function tierName(string $tier): string
    {
        return $tier === '' ? '' : $this->lang->get('tier_' . $tier);
    }

    /** @param array<string, mixed> $texts */
    public function localized(array $texts): string
    {
        $locale = $this->lang->locale();

        return (string) ($texts[$locale] ?? $texts['en'] ?? '');
    }

    /** @param array<string, mixed> $snapshot */
    private function people(array $snapshot): string
    {
        $adults = (int) $snapshot['adults'];
        $text = $this->lang->get($this->plural('people_adults', $adults), ['count' => $adults]);
        if ($snapshot['children'] === []) {
            return $text;
        }

        $children = [];
        foreach ($snapshot['children'] as $child) {
            $label = $this->age((int) $child['age']);
            if ($child['diving']) {
                $label .= ' (' . $this->lang->get('people_child_diving') . ')';
            } elseif ($child['riding_alone']) {
                $label .= ' (' . $this->lang->get('people_child_riding') . ')';
            }
            $children[] = $label;
        }

        return $text . $this->lang->get('list_separator') . $this->lang->get('people_children', [
            'count' => count($children),
            'ages' => implode($this->lang->get('list_separator'), $children),
        ]);
    }

    /** @param array<string, mixed> $snapshot */
    private function transfer(array $snapshot): string
    {
        if ($snapshot['transfer'] !== 'with') {
            return $this->lang->get('transfer_without');
        }

        $zone = $snapshot['zone'];
        $name = match ($zone['slug'] ?? '') {
            '' => '',
            PriceCalculator::HOME_ZONE => $this->lang->get('zone_hurghada'),
            PriceCalculator::OTHER_ZONE => $this->lang->get('zone_other'),
            default => $this->localized($zone),
        };

        return $this->join([$this->lang->get('transfer_with'), $name]);
    }

    /** @param list<array<string, mixed>> $extras */
    private function extras(array $extras): string
    {
        return implode($this->lang->get('list_separator'), array_map(
            fn (array $extra): string => $this->localized($extra) . ' × ' . $extra['qty'],
            $extras
        ));
    }

    private function childDetail(?float $percent): string
    {
        return match (true) {
            $percent === null => $this->lang->get('price_child_fixed'),
            $percent === 0.0 => '',
            $percent === 100.0 => $this->lang->get('price_child_full'),
            default => $this->lang->get('price_child_percent', ['percent' => self::percent($percent)]),
        };
    }

    private function age(int $age): string
    {
        return $this->lang->get($this->plural('age', $age), ['count' => $age]);
    }

    /** Arabic needs its own forms for 0/1/2, 3-10 and larger counts. */
    private function plural(string $key, int $count): string
    {
        return $key . match (true) {
            $count === 0 => '_zero',
            $count === 1 => '_one',
            $count === 2 => '_two',
            $count <= 10 => '_few',
            default => '_many',
        };
    }

    /** @param list<mixed> $parts */
    private function join(array $parts): string
    {
        return implode(' — ', array_filter(array_map('strval', $parts), static fn (string $p): bool => $p !== ''));
    }

    private function money(float $amount, string $currency): string
    {
        $text = PriceService::formatMoney(abs($amount), $currency, $this->lang->locale());

        return $amount < 0 ? '−' . $text : $text;
    }

    private static function percent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
