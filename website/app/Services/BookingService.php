<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use RuntimeException;

/** Stores a reviewed booking. Submitting the same draft again returns the first booking. */
final class BookingService
{
    private const MAX_REFERENCE_ATTEMPTS = 5;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param array<string, mixed> $input normalized booking input
     * @param array<string, mixed> $price result of a calculation made for this very request
     * @param array<string, mixed> $snapshot
     */
    public function place(
        int $tripId,
        array $input,
        array $price,
        array $snapshot,
        string $phone,
        string $locale,
        string $idempotencyKey,
        bool $acceptsNonRefundable
    ): string {
        if (!in_array($price['status'], ['ok', 'manual'], true)) {
            throw new RuntimeException('Only a valid booking can be stored.');
        }

        $existing = $this->referenceForKey($idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        for ($attempt = 1; $attempt <= self::MAX_REFERENCE_ATTEMPTS; $attempt++) {
            $reference = ReferenceGenerator::make('BS');
            $this->pdo->beginTransaction();
            try {
                $bookingId = $this->insertBooking(
                    $reference,
                    $idempotencyKey,
                    $this->customerId($input, $phone, $locale),
                    $input,
                    $snapshot,
                    $phone,
                    $locale,
                    $acceptsNonRefundable
                );
                $this->insertItem($bookingId, $tripId, $input, $price);
                $this->insertTotals($bookingId, $price['totals']);
                $this->insertInitialStatus($bookingId);
                $this->pdo->commit();

                return $reference;
            } catch (PDOException $exception) {
                $this->pdo->rollBack();
                if ((string) $exception->getCode() !== '23000') {
                    throw $exception;
                }
                // Either the same draft was saved a moment ago, or the random reference is taken.
                $existing = $this->referenceForKey($idempotencyKey);
                if ($existing !== null) {
                    return $existing;
                }
                if (!str_contains($exception->getMessage(), 'uq_bookings_reference')) {
                    throw $exception;
                }
            } catch (\Throwable $exception) {
                $this->pdo->rollBack();
                throw $exception;
            }
        }

        throw new RuntimeException('Could not create a unique booking reference.');
    }

    private function referenceForKey(string $key): ?string
    {
        $statement = $this->pdo->prepare('SELECT reference FROM bookings WHERE idempotency_key = :key');
        $statement->execute(['key' => $key]);
        $reference = $statement->fetchColumn();

        return is_string($reference) ? $reference : null;
    }

    /** @param array<string, mixed> $input */
    private function customerId(array $input, string $phone, string $locale): int
    {
        $find = $this->pdo->prepare(
            'SELECT id FROM customers WHERE whatsapp_normalized = :phone ORDER BY id LIMIT 1'
        );
        $find->execute(['phone' => $phone]);
        $customerId = $find->fetchColumn();
        if ($customerId !== false) {
            return (int) $customerId;
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO customers (full_name, whatsapp_raw, whatsapp_normalized, preferred_locale)
             VALUES (:name, :raw, :phone, :locale)'
        );
        $insert->execute([
            'name' => $input['name'],
            'raw' => $input['whatsapp'],
            'phone' => $phone,
            'locale' => $locale,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $snapshot
     */
    private function insertBooking(
        string $reference,
        string $key,
        int $customerId,
        array $input,
        array $snapshot,
        string $phone,
        string $locale,
        bool $acceptsNonRefundable
    ): int {
        $insert = $this->pdo->prepare(
            "INSERT INTO bookings (
                reference, idempotency_key, customer_id, status, locale, customer_name, whatsapp_raw,
                whatsapp_normalized, hotel_name, hotel_location, transfer_zone_id, notes,
                consent_terms, consent_non_refundable, price_snapshot_json
             ) VALUES (
                :reference, :key, :customer, 'pending', :locale, :name, :raw,
                :phone, :hotel_name, :hotel_location,
                (SELECT id FROM transfer_zones WHERE slug = :zone), :notes,
                1, :non_refundable, :snapshot
             )"
        );
        $insert->execute([
            'reference' => $reference,
            'key' => $key,
            'customer' => $customerId,
            'locale' => $locale,
            'name' => $input['name'],
            'raw' => $input['whatsapp'],
            'phone' => $phone,
            'hotel_name' => $input['hotel_name'] ?: null,
            'hotel_location' => $input['hotel_location'] ?: null,
            'zone' => $input['transfer'] === 'with' ? $input['zone'] : null,
            'notes' => $input['notes'] ?: null,
            'non_refundable' => $acceptsNonRefundable ? 1 : 0,
            'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $price
     */
    private function insertItem(int $bookingId, int $tripId, array $input, array $price): void
    {
        $option = is_array($price['option']) ? $price['option'] : null;
        $currency = $option['currency'] ?? 'EGP';
        $insert = $this->pdo->prepare(
            'INSERT INTO booking_items (
                booking_id, trip_id, option_id, trip_date, time_slot, tier, audience, transfer,
                adults_count, children_json, extras_json, currency, unit_sale_price, subtotal, requires_manual_quote
             ) VALUES (
                :booking, :trip, :option, :date, :slot, :tier, :audience, :transfer,
                :adults, :children, :extras, :currency, :unit_price, :subtotal, :manual
             )'
        );
        $insert->execute([
            'booking' => $bookingId,
            'trip' => $tripId,
            'option' => $option['id'] ?? null,
            'date' => $input['date'],
            'slot' => $price['slot']['code'] ?? null,
            'tier' => $option['tier'] ?? ($input['tier'] ?: null),
            'audience' => $input['audience'] ?: 'all',
            'transfer' => $input['transfer'],
            'adults' => $input['adults'],
            'children' => json_encode($input['children'], JSON_THROW_ON_ERROR),
            'extras' => json_encode((object) $input['extras'], JSON_THROW_ON_ERROR),
            'currency' => $currency,
            'unit_price' => $option['unit_price'] ?? null,
            'subtotal' => $price['totals'][$currency] ?? null,
            'manual' => $price['status'] === 'manual' ? 1 : 0,
        ]);
    }

    /** @param array<string, float> $totals */
    private function insertTotals(int $bookingId, array $totals): void
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO booking_totals (booking_id, currency, amount) VALUES (:booking, :currency, :amount)'
        );
        foreach ($totals as $currency => $amount) {
            $insert->execute(['booking' => $bookingId, 'currency' => $currency, 'amount' => $amount]);
        }
    }

    private function insertInitialStatus(int $bookingId): void
    {
        $insert = $this->pdo->prepare(
            "INSERT INTO booking_status_log (booking_id, old_status, new_status) VALUES (:booking, NULL, 'pending')"
        );
        $insert->execute(['booking' => $bookingId]);
    }
}
