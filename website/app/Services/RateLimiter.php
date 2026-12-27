<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/** Fixed-window attempt counter stored in the database; identifiers are kept only as hashes. */
final class RateLimiter
{
    public function __construct(private PDO $pdo)
    {
    }

    public function allow(string $action, string $identifier, int $limit, int $windowSeconds, ?int $now = null): bool
    {
        $now ??= time();
        $key = ['action' => $action, 'hash' => hash('sha256', $action . '|' . $identifier)];
        $windowStart = date('Y-m-d H:i:s', $now - $windowSeconds);

        // A single upsert keeps concurrent requests from losing counts.
        $upsert = $this->pdo->prepare(
            'INSERT INTO rate_limits (action_key, identifier_hash, attempts, window_started_at)
             VALUES (:action, :hash, 1, :now)
             ON DUPLICATE KEY UPDATE
                attempts = IF(window_started_at <= :expired_a, 1, attempts + 1),
                window_started_at = IF(window_started_at <= :expired_b, :restart, window_started_at)'
        );
        $timestamp = date('Y-m-d H:i:s', $now);
        $upsert->execute($key + [
            'now' => $timestamp,
            'expired_a' => $windowStart,
            'expired_b' => $windowStart,
            'restart' => $timestamp,
        ]);

        $select = $this->pdo->prepare(
            'SELECT attempts FROM rate_limits WHERE action_key = :action AND identifier_hash = :hash'
        );
        $select->execute($key);

        return (int) $select->fetchColumn() <= $limit;
    }
}
