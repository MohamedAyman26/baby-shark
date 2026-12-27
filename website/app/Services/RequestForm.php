<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The kinds of price request and the fields each one shows.
 * Nothing sent through these forms is ever confirmed automatically.
 */
final class RequestForm
{
    private const MAX_PEOPLE = 200;
    private const TEXT_LIMIT = 200;

    /** Kinds that have their own page under transfers-hotels. */
    public const SERVICES = ['hotel', 'airport', 'private'];

    /** kind => [stored request type, fields in display order, required fields] */
    private const KINDS = [
        'general' => ['general', ['date', 'people', 'notes'], []],
        'trip' => ['trip_quote', ['date', 'people', 'notes'], []],
        'experience' => ['city_experience', ['date', 'people', 'pickup', 'notes'], []],
        'hotel' => ['hotel', ['hotel', 'date', 'date_to', 'people', 'rooms', 'notes'], ['hotel', 'date', 'date_to', 'people']],
        'airport' => [
            'airport_transfer',
            ['direction', 'airport', 'hotel', 'date', 'time', 'flight', 'people', 'luggage', 'vehicle', 'notes'], ['hotel', 'date', 'people'],
        ],
        'private' => [
            'private_transfer',
            ['scope', 'pickup', 'dropoff', 'date', 'time', 'people', 'luggage', 'vehicle', 'notes'], ['pickup', 'dropoff', 'date', 'people'],
        ],
    ];

    /** Wording that differs from the field's usual label. */
    private const LABELS = [
        'hotel.hotel' => 'hotel_wish', 'hotel.date' => 'check_in', 'airport.date' => 'flight_date', 'private.date' => 'pickup_date',
        'airport.people' => 'passengers', 'private.people' => 'passengers', 'airport.time' => 'flight_time',
    ];

    private const CHOICES = [
        'airport' => ['hrg', 'other'],
        'direction' => ['arrival', 'departure', 'both'],
        'scope' => ['city', 'intercity'],
        'vehicle' => ['any', 'car', 'minivan', 'minibus', 'bus'],
    ];

    /** Largest number accepted for each counted field. */
    private const LIMITS = ['people' => self::MAX_PEOPLE, 'rooms' => 50, 'luggage' => 500];

    public function __construct(public readonly string $kind)
    {
    }

    public function type(): string
    {
        return self::KINDS[$this->kind][0];
    }

    /** @return list<array{name: string, label: string, input: string, required: bool, choices: list<string>, max: int}> */
    public function fields(): array
    {
        [, $names, $required] = self::KINDS[$this->kind];

        return array_map(fn (string $name): array => [
            'name' => $name,
            'label' => 'request_' . (self::LABELS[$this->kind . '.' . $name] ?? $name),
            'input' => match (true) {
                isset(self::CHOICES[$name]) => 'select',
                isset(self::LIMITS[$name]) => 'number',
                in_array($name, ['date', 'date_to'], true) => 'date',
                $name === 'time' => 'time',
                $name === 'notes' => 'textarea',
                default => 'text',
            },
            'required' => in_array($name, $required, true),
            'choices' => self::CHOICES[$name] ?? [],
            'max' => self::LIMITS[$name] ?? ($name === 'notes' ? 1000 : self::TEXT_LIMIT),
        ], $names);
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, string> every field of this kind plus the contact fields
     */
    public function normalize(array $raw): array
    {
        $input = [
            'name' => BookingInput::text($raw, 'name'),
            'phone_iso' => strtoupper(mb_substr(BookingInput::text($raw, 'phone_iso'), 0, 2)),
            'whatsapp' => BookingInput::text($raw, 'whatsapp'),
            'email' => BookingInput::text($raw, 'email'),
        ];
        foreach ($this->fields() as $field) {
            $value = BookingInput::text($raw, $field['name'], $field['input'] === 'textarea');
            $input[$field['name']] = $field['choices'] !== [] && !in_array($value, $field['choices'], true) ? $field['choices'][0] : $value;
        }

        return $input;
    }

    /**
     * @param array<string, string> $input
     * @return list<array{field: string, code: string, params: array<string, mixed>}>
     */
    public function check(array $input): array
    {
        $errors = [];
        $fail = static function (string $field, string $code, array $params = []) use (&$errors): void {
            $errors[] = ['field' => $field, 'code' => $code, 'params' => $params];
        };
        if ($input['email'] !== '' && (mb_strlen($input['email']) > 191 || filter_var($input['email'], FILTER_VALIDATE_EMAIL) === false)) {
            $fail('email', 'email_invalid');
        }
        foreach ($this->fields() as $field) {
            $name = $field['name'];
            $value = $input[$name];
            if ($value === '') {
                if ($field['required']) {
                    $fail($name, 'field_required');
                }
                continue;
            }
            if ($field['input'] === 'number') {
                $number = BookingInput::integer($value);
                if ($number === null || $number < 1 || $number > $field['max']) {
                    $fail($name, 'people_invalid', ['max' => $field['max']]);
                }
            } elseif ($field['input'] === 'date') {
                if (BookingInput::parseDate($value) === null) {
                    $fail($name, 'date_invalid');
                } elseif ($value < self::today()) {
                    $fail($name, 'date_past');
                } elseif ($name === 'date_to' && $input['date'] !== '' && $value <= $input['date']) {
                    $fail($name, 'date_to_order');
                }
            } elseif ($field['input'] === 'time') {
                if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
                    $fail($name, 'time_invalid');
                }
            } elseif ($field['input'] === 'text' && mb_strlen($value) > $field['max']) {
                $fail($name, 'too_long', ['max' => $field['max']]);
            }
        }

        return $errors;
    }

    /**
     * Splits the answers between their own columns and the free details column.
     *
     * @param array<string, string> $input
     * @return array<string, mixed>
     */
    public function columns(array $input, string $experience = ''): array
    {
        $get = static fn (string $name): string => $input[$name] ?? '';
        $number = static fn (string $name): ?int => ($input[$name] ?? '') !== '' ? (int) $input[$name] : null;
        $details = array_filter(
            ['experience' => $experience] + array_intersect_key($input, array_flip(['hotel', 'direction', 'airport', 'scope', 'date_to', 'time', 'rooms'])),
            static fn (string $value): bool => $value !== ''
        );

        return [
            'email' => $get('email'),
            'preferred_date' => $get('date'),
            'passengers' => $number('people'),
            'luggage_count' => $number('luggage'),
            'flight_number' => mb_substr($get('flight'), 0, 64),
            'vehicle_type' => $get('vehicle'),
            'pickup_location' => $get('pickup'),
            'dropoff_location' => $get('dropoff'),
            'details_json' => $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'message' => $get('notes'),
        ];
    }

    public static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Africa/Cairo')))->format('Y-m-d');
    }
}
