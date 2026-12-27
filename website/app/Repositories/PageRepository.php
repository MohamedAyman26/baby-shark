<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/** Texts, questions and hotels that administrators edit. */
final class PageRepository
{
    private const EXPERIENCE_PREFIX = 'hurghada/';

    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{slug: string, title: string, content: string, description: string}|null */
    public function find(string $slug, string $locale): ?array
    {
        $statement = $this->pdo->prepare($this->select($locale) . ' AND slug = ?');
        $statement->execute([$slug]);

        return $statement->fetch() ?: null;
    }

    /** @return list<array{slug: string, title: string, content: string, description: string}> */
    public function experiences(string $locale): array
    {
        $statement = $this->pdo->prepare($this->select($locale) . ' AND slug LIKE ? ORDER BY id');
        $statement->execute([self::EXPERIENCE_PREFIX . '%']);

        return $statement->fetchAll();
    }

    /** @return list<array{question: string, answer: string}> */
    public function faqs(string $locale): array
    {
        $suffix = self::suffix($locale);

        return $this->pdo->query(
            "SELECT question_{$suffix} AS question, answer_{$suffix} AS answer FROM faqs WHERE is_active = 1 ORDER BY sort_order, id"
        )->fetchAll();
    }

    /** @return list<array<string, mixed>> active hotels with their active rooms */
    public function hotels(string $locale): array
    {
        $suffix = self::suffix($locale);
        $rooms = [];
        foreach ($this->pdo->query(
            "SELECT hotel_id, name_{$suffix} AS name, description_{$suffix} AS description, max_guests
             FROM hotel_rooms WHERE is_active = 1 ORDER BY sort_order, id"
        ) as $room) {
            $rooms[(int) $room['hotel_id']][] = $room;
        }

        return array_map(
            static fn (array $hotel): array => $hotel + ['rooms' => $rooms[(int) $hotel['id']] ?? []],
            $this->pdo->query(
                "SELECT id, slug, name_{$suffix} AS name, area_{$suffix} AS area, description_{$suffix} AS description, image_path
                 FROM hotels WHERE is_active = 1 ORDER BY sort_order, id"
            )->fetchAll()
        );
    }

    /** @return list<string> addresses of every published page, for the sitemap */
    public function publishedSlugs(): array
    {
        return $this->pdo->query('SELECT slug FROM pages WHERE is_published = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    }

    private function select(string $locale): string
    {
        $suffix = self::suffix($locale);

        return "SELECT slug, title_{$suffix} AS title, COALESCE(content_{$suffix}, '') AS content,
                COALESCE(meta_description_{$suffix}, '') AS description FROM pages WHERE is_published = 1";
    }

    private static function suffix(string $locale): string
    {
        return $locale === 'ar' ? 'ar' : 'en';
    }
}
