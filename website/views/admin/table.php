<?php

declare(strict_types=1);

/**
 * A table that turns into stacked rows on phones.
 *
 * @var list<string> $head
 * @var list<list<string|array{text: string, href?: string, status?: string}>> $rows
 * @var string $caption
 * @var string $empty
 */

if ($rows === []): ?>
    <p class="admin-empty"><?= e($empty) ?></p>
    <?php return; ?>
<?php endif; ?>
<table class="admin-table">
    <caption class="sr-only"><?= e($caption) ?></caption>
    <thead><tr><?php foreach ($head as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <?php foreach ($row as $index => $cell): ?>
                    <?php $cell = is_array($cell) ? $cell : ['text' => $cell]; ?>
                    <td data-label="<?= e($head[$index]) ?>">
                        <?php if (isset($cell['href'])): ?>
                            <a href="<?= e($cell['href']) ?>"><bdi><?= e($cell['text']) ?></bdi></a>
                        <?php elseif (isset($cell['status'])): ?>
                            <span class="status status--<?= e($cell['status']) ?>"><?= e($cell['text']) ?></span>
                        <?php else: ?>
                            <bdi><?= e($cell['text'] !== '' ? $cell['text'] : '—') ?></bdi>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
