<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $rows */
/** @var int $page */
/** @var int $pages */
/** @var string $title */

use App\Admin\Labels;

$value = static function (array $row, string $key): string {
    $value = $row[$key];
    if ($value === null) {
        return 'فارغ';
    }

    return match ($row['field_name']) {
        'is_active' => $value === '1' ? 'نعم' : 'لا',
        'price_status' => $value === 'ready' ? 'معتمد' : 'غير معتمد',
        'percent' => $value . '%',
        default => $value,
    };
};
?>
<?= $view->render('admin/heading', ['title' => $title]) ?>
<?= $view->render('admin/table', [
    'caption' => $title,
    'empty' => 'لم يتغير أي سعر بعد.',
    'head' => ['الوقت', 'على', 'النوع', 'البند', 'قبل', 'بعد', 'بواسطة'],
    'rows' => array_map(static fn (array $row): array => [
        substr((string) $row['created_at'], 0, 16),
        $row['target'],
        Labels::PRICE_ENTITIES[$row['entity_type']] . ' رقم ' . $row['entity_id'],
        Labels::PRICE_FIELDS[$row['field_name']] ?? $row['field_name'],
        $value($row, 'old_value'),
        $value($row, 'new_value'),
        $row['user_name'] ?? 'حساب محذوف',
    ], $rows),
]) ?>
<?= $view->render('admin/pager', ['admin' => $admin, 'path' => 'price-history', 'page' => $page, 'pages' => $pages, 'filters' => []]) ?>
