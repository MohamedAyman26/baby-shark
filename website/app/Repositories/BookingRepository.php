<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/** Customer-facing booking reads. */
final class BookingRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{reference: string, status: string, created_at: string, snapshot: array<string, mixed>}|null */
    public function findPublic(string $reference): ?array
    {
        return $this->findManyPublic([$reference])[0] ?? null;
    }

    /**
     * @param list<string> $references
     * @return list<array{reference: string, status: string, created_at: string, snapshot: array<string, mixed>}>
     */
    public function findManyPublic(array $references): array
    {
        if ($references === []) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($references), '?'));
        $statement = $this->pdo->prepare(
            "SELECT reference, status, created_at, price_snapshot_json
             FROM bookings
             WHERE reference IN ({$marks})
             ORDER BY created_at DESC, id DESC"
        );
        $statement->execute(array_values($references));

        return array_map(static fn (array $row): array => [
            'reference' => (string) $row['reference'],
            'status' => (string) $row['status'],
            'created_at' => (string) $row['created_at'],
            'snapshot' => json_decode((string) $row['price_snapshot_json'], true, 512, JSON_THROW_ON_ERROR),
        ], $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function whatsappFor(string $reference): ?string
    {
        $statement = $this->pdo->prepare('SELECT whatsapp_normalized FROM bookings WHERE reference = :reference');
        $statement->execute(['reference' => $reference]);
        $phone = $statement->fetchColumn();

        return is_string($phone) ? $phone : null;
    }
}
