<?php

declare(strict_types=1);

use App\Services\PriceCalculator;

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var array<string, mixed> $trip */
/** @var array<string, mixed> $input */
/** @var array<string, mixed> $options */
/** @var array<string, string> $errors */

$groupMax = $options['max_people'];
$adultsHint = $lang->get('booking_adults_hint');
if ($groupMax !== null) {
    $adultsHint .= ' ' . $lang->get('booking_group_max', ['max' => $groupMax]);
}
$children = $input['children'];
$child = static fn (string $index, string $number, array $data): string => $view->render('booking/child-row', [
    'index' => $index,
    'number' => $number,
    'child' => $data,
    'asksDiving' => (bool) $trip['asks_child_diving'],
    'asksRiding' => (bool) $trip['asks_child_riding'],
]);
$blankChild = ['age' => null, 'diving' => false, 'riding_alone' => false];
?>
<?= $view->render('partials/stepper', [
    'name' => 'adults',
    'label' => $lang->get('booking_adults'),
    'hint' => $adultsHint,
    'value' => $input['adults'],
    'min' => 1,
    'max' => $groupMax ?? PriceCalculator::MAX_ADULTS,
    'error' => $errors['adults'] ?? '',
]) ?>

<?php if ($options['allows_children']): ?>
    <?= $view->render('partials/stepper', [
        'name' => 'children_count',
        'label' => $lang->get('booking_children'),
        'hint' => $lang->get($groupMax !== null ? 'booking_children_hint_group' : 'booking_children_hint'),
        'value' => count($children),
        'min' => 0,
        'max' => PriceCalculator::MAX_CHILDREN,
        'error' => $errors['children'] ?? '',
        'errorKey' => 'children',
    ]) ?>
    <div class="child-rows" data-child-rows>
        <?php foreach ($children as $index => $data): ?>
            <?= $child((string) $index, (string) ($index + 1), $data) ?>
        <?php endforeach; ?>
    </div>
    <template data-child-template><?= $child('__i__', '__n__', $blankChild) ?></template>
<?php else: ?>
    <?= $view->render('partials/notice', [
        'message' => $lang->get('booking_error_' . ($trip['child_mode'] === 'adults_only' ? 'adults_only' : 'children_not_allowed')),
        'title' => null,
        'tone' => 'warning',
    ]) ?>
<?php endif; ?>
