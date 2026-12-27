<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PricingRepository;

/**
 * Builds the frozen, public description of a booking: what was chosen and what it costs.
 * The same structure feeds the review page, the stored record and the WhatsApp message.
 */
final class BookingSnapshot
{
    public function __construct(private PricingRepository $pricing)
    {
    }

    /**
     * @param array<string, mixed> $trip public trip data
     * @param array<string, mixed> $input normalized booking input
     * @param array<string, mixed> $price public calculator result
     * @return array<string, mixed>
     */
    public function build(array $trip, array $input, array $price, string $cancellationText): array
    {
        $tripId = (int) $trip['id'];
        $option = is_array($price['option']) ? $price['option'] : null;
        $isSplit = ($trip['audience_scope'] ?? 'all') === 'split';

        return [
            'trip' => ['slug' => (string) $trip['slug']] + $this->pricing->tripNames($tripId),
            'tier' => $option !== null ? $option['tier'] : $input['tier'],
            'audience' => $isSplit ? $input['audience'] : 'all',
            'transfer' => $input['transfer'],
            'zone' => $input['transfer'] === 'with' ? $this->zone($tripId, $input['zone']) : null,
            'date' => $input['date'],
            'slot' => $price['slot'],
            'adults' => $input['adults'],
            'children' => $input['children'],
            'extras' => $this->extras($tripId, $input['extras']),
            'hotel_name' => $input['hotel_name'],
            'hotel_location' => $input['hotel_location'],
            'notes' => $input['notes'],
            'customer_name' => $input['name'],
            'price' => [
                'status' => $price['status'],
                'manual_reasons' => $price['manual_reasons'],
                'lines' => $price['lines'],
                'totals' => $price['totals'],
            ],
            'cancellation' => ['type' => (string) $trip['cancellation'], 'text' => $cancellationText],
        ];
    }

    /** Changes whenever anything the customer agreed to about the price changes. */
    public static function priceFingerprint(array $price): string
    {
        return hash('sha256', json_encode(
            [$price['status'], $price['manual_reasons'], $price['lines'], $price['totals']],
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION
        ));
    }

    /** @return array{slug: string, en: string, ar: string} */
    private function zone(int $tripId, string $slug): array
    {
        $zone = $this->pricing->zone($tripId, $slug);

        return [
            'slug' => $slug,
            'en' => (string) ($zone['name_en'] ?? ''),
            'ar' => (string) ($zone['name_ar'] ?? ''),
        ];
    }

    /**
     * @param array<int, int> $chosen
     * @return list<array{id: int, qty: int, en: string, ar: string}>
     */
    private function extras(int $tripId, array $chosen): array
    {
        if ($chosen === []) {
            return [];
        }

        $extras = [];
        foreach ($this->pricing->extras($tripId) as $extra) {
            $id = (int) $extra['id'];
            if (isset($chosen[$id])) {
                $extras[] = [
                    'id' => $id,
                    'qty' => $chosen[$id],
                    'en' => (string) $extra['name_en'],
                    'ar' => (string) $extra['name_ar'],
                ];
            }
        }

        return $extras;
    }
}
