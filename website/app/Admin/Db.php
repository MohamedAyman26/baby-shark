<?php

declare(strict_types=1);

namespace App\Admin;

use InvalidArgumentException;
use PDO;
use Throwable;

/** Small prepared-statement helper for the admin panel. Identifiers come from code, never from requests. */
final class Db
{
    public function __construct(public readonly PDO $pdo)
    {
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function rows(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function row(string $sql, array $params = []): ?array
    {
        return $this->rows($sql, $params)[0] ?? null;
    }

    /** @param array<int|string, mixed> $params */
    public function value(string $sql, array $params = []): mixed
    {
        $row = $this->row($sql, $params);

        return $row === null ? null : reset($row);
    }

    /** @param array<int|string, mixed> $params */
    public function run(string $sql, array $params = []): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount();
    }

    /** @return array<string, mixed>|null */
    public function find(string $table, int $id): ?array
    {
        return $this->row('SELECT * FROM ' . self::name($table) . ' WHERE id = ?', [$id]);
    }

    /** @param array<string, mixed> $values */
    public function insert(string $table, array $values): int
    {
        $columns = implode(', ', array_map(self::name(...), array_keys($values)));
        $marks = implode(', ', array_fill(0, count($values), '?'));
        $this->run('INSERT INTO ' . self::name($table) . " ({$columns}) VALUES ({$marks})", array_values($values));

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $values */
    public function update(string $table, int $id, array $values): void
    {
        if ($values === []) {
            return;
        }
        $sets = implode(', ', array_map(static fn (string $column): string => self::name($column) . ' = ?', array_keys($values)));
        $this->run('UPDATE ' . self::name($table) . " SET {$sets} WHERE id = ?", [...array_values($values), $id]);
    }

    public function delete(string $table, int $id): void
    {
        $this->run('DELETE FROM ' . self::name($table) . ' WHERE id = ?', [$id]);
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    private static function name(string $identifier): string
    {
        if (preg_match('/^[a-z_]+$/', $identifier) !== 1) {
            throw new InvalidArgumentException('Invalid identifier.');
        }

        return '`' . $identifier . '`';
    }
}
