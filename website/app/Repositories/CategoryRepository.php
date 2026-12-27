<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoryRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return list<array{id: int, slug: string, name: string, description: string, sort_order: int, trip_count: int}>
     */
    public function allActive(string $locale): array
    {
        $isAr = $locale === 'ar';
        $sql = 'SELECT c.id, c.slug, c.name_en, c.name_ar, c.description_en, c.description_ar, c.sort_order,
                       COUNT(t.id) AS trip_count
                FROM categories c
                LEFT JOIN trips t
                    ON t.category_id = c.id
                   AND t.is_active = 1
                   AND t.archived_at IS NULL
                WHERE c.is_active = 1
                GROUP BY c.id, c.slug, c.name_en, c.name_ar, c.description_en, c.description_ar, c.sort_order
                ORDER BY c.sort_order ASC, c.id ASC';

        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'name' => $isAr ? (string) $row['name_ar'] : (string) $row['name_en'],
                'description' => $isAr ? (string) ($row['description_ar'] ?? '') : (string) ($row['description_en'] ?? ''),
                'sort_order' => (int) $row['sort_order'],
                'trip_count' => (int) $row['trip_count'],
            ];
        }

        return $items;
    }

    /**
     * @return array{id: int, slug: string, name: string, description: string, sort_order: int, trip_count: int}|null
     */
    public function findBySlug(string $slug, string $locale): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.slug, c.name_en, c.name_ar, c.description_en, c.description_ar, c.sort_order,
                    COUNT(t.id) AS trip_count
             FROM categories c
             LEFT JOIN trips t
                 ON t.category_id = c.id
                AND t.is_active = 1
                AND t.archived_at IS NULL
             WHERE c.slug = :slug AND c.is_active = 1
             GROUP BY c.id, c.slug, c.name_en, c.name_ar, c.description_en, c.description_ar, c.sort_order
             LIMIT 1'
        );
        $stmt->execute(['slug' => trim($slug)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        $isAr = $locale === 'ar';
        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'name' => $isAr ? (string) $row['name_ar'] : (string) $row['name_en'],
            'description' => $isAr ? (string) ($row['description_ar'] ?? '') : (string) ($row['description_en'] ?? ''),
            'sort_order' => (int) $row['sort_order'],
            'trip_count' => (int) $row['trip_count'],
        ];
    }
}
