<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\ReferenceGenerator;
use PDO;
use PDOException;
use RuntimeException;

final class QuoteRequestRepository
{
    private const MAX_REFERENCE_ATTEMPTS = 5;

    /** Optional columns a request form may fill. */
    private const OPTIONAL_COLUMNS = [
        'trip_id', 'transfer_zone_id', 'email', 'preferred_date', 'flight_number', 'passengers',
        'luggage_count', 'vehicle_type', 'pickup_location', 'dropoff_location', 'details_json', 'message',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Saves a request once per idempotency key and returns its reference.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data, string $idempotencyKey): string
    {
        $existing = $this->referenceForKey($idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        $values = [
            'idempotency_key' => $idempotencyKey,
            'request_type' => $data['request_type'],
            'locale' => $data['locale'],
            'customer_name' => $data['customer_name'],
            'whatsapp_raw' => $data['whatsapp_raw'],
            'whatsapp_normalized' => $data['whatsapp_normalized'],
        ];
        foreach (self::OPTIONAL_COLUMNS as $column) {
            $value = $data[$column] ?? null;
            $values[$column] = $value === '' ? null : $value;
        }

        $columns = implode(', ', array_merge(['reference'], array_keys($values)));
        $marks = ':reference, :' . implode(', :', array_keys($values));
        $insert = $this->pdo->prepare("INSERT INTO quote_requests ({$columns}) VALUES ({$marks})");

        for ($attempt = 1; $attempt <= self::MAX_REFERENCE_ATTEMPTS; $attempt++) {
            $reference = ReferenceGenerator::make('BQ');
            try {
                $insert->execute(['reference' => $reference] + $values);

                return $reference;
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() !== '23000') {
                    throw $exception;
                }
                $existing = $this->referenceForKey($idempotencyKey);
                if ($existing !== null) {
                    return $existing;
                }
                if (!str_contains($exception->getMessage(), 'uq_quote_requests_reference')) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Could not create a unique request reference.');
    }

    private function referenceForKey(string $key): ?string
    {
        $statement = $this->pdo->prepare('SELECT reference FROM quote_requests WHERE idempotency_key = :key');
        $statement->execute(['key' => $key]);
        $reference = $statement->fetchColumn();

        return is_string($reference) ? $reference : null;
    }
}
