<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var string $index */
/** @var string $number */
/** @var array{age: ?int, diving: bool, riding_alone: bool} $child */
/** @var bool $asksDiving */
/** @var bool $asksRiding */

$ages = ['' => $lang->get('booking_choose')];
for ($age = 0; $age <= 17; $age++) {
    $form = match (true) {
        $age === 0 => 'zero',
        $age === 1 => 'one',
        $age === 2 => 'two',
        $age <= 10 => 'few',
        default => 'many',
    };
    $ages[(string) $age] = $lang->get('age_' . $form, ['count' => $age]);
}
$flags = [];
if ($asksDiving) {
    $flags['diving'] = 'booking_child_diving';
}
if ($asksRiding) {
    $flags['riding_alone'] = 'booking_child_riding';
}
?>
<div class="child-row" data-child-row>
    <?= $view->render('partials/field', [
        'name' => 'children[' . $index . '][age]',
        'label' => $lang->get('booking_child_age', ['number' => $number]),
        'type' => 'select',
        'value' => $child['age'] !== null ? (string) $child['age'] : '',
        'choices' => $ages,
        'required' => $lang->get('booking_error_child_age_required'),
        'errorKey' => 'child-' . $index,
    ]) ?>
    <?php foreach ($flags as $flag => $labelKey): ?>
        <label class="check">
            <input type="checkbox" name="children[<?= e($index) ?>][<?= e($flag) ?>]" value="1"<?= $child[$flag] ? ' checked' : '' ?>>
            <span><?= e($lang->get($labelKey)) ?></span>
        </label>
    <?php endforeach; ?>
</div>
