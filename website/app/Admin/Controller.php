<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;

abstract class Controller
{
    protected const PER_PAGE = 25;

    protected Db $db;

    public function __construct(protected Panel $panel)
    {
        $this->db = $panel->db;
    }

    /** @param array<string, string> $params */
    protected static function id(array $params): int
    {
        $id = (string) ($params['id'] ?? '');

        return ctype_digit($id) && strlen($id) < 10 ? (int) $id : 0;
    }

    /** One trimmed text value from the address, safe to show and to search with. */
    protected static function filter(Request $request, string $key, int $max = 100): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    protected static function typed(Request $request, string $key): string
    {
        $value = $request->post($key, '');

        return is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
    }

    /** A LIKE pattern in which % and _ are ordinary characters. */
    protected static function like(string $text): string
    {
        return '%' . addcslashes($text, '%_\\') . '%';
    }

    protected static function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    protected function paginate(Request $request, string $columns, string $from, array $params, string $order): array
    {
        $total = (int) $this->db->value("SELECT COUNT(*) {$from}", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) self::filter($request, 'page', 6)));
        $offset = ($page - 1) * self::PER_PAGE;

        return [
            'rows' => $this->db->rows("SELECT {$columns} {$from} ORDER BY {$order} LIMIT " . self::PER_PAGE . " OFFSET {$offset}", $params),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    protected function userId(): ?int
    {
        $user = $this->panel->auth->user();

        return $user !== null ? (int) $user['id'] : null;
    }

    protected function rules(): PriceRules
    {
        return new PriceRules($this->db, $this->panel->prices);
    }

    protected function imageStore(): ImageStore
    {
        return new ImageStore($this->panel->rootDir . '/public');
    }
}
