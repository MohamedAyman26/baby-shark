<?php

declare(strict_types=1);

/**
 * Number input with buttons that appear when JavaScript is available.
 *
 * @var \App\Core\View $view
 * @var \App\Core\Lang $lang
 * @var string $name
 * @var string $label
 * @var int $value
 * @var int $min
 * @var int $max
 * @var string $hint
 * @var string $error
 */

$hint = $hint ?? '';
$error = $error ?? '';
$errorKey = $errorKey ?? $name;
$id = 'f-' . trim(preg_replace('/[^a-z0-9_]+/i', '-', $name) ?? '', '-');
?>
<div class="field stepper-field">
    <div class="stepper-field__text">
        <label class="field__label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <?php if ($hint !== ''): ?>
            <p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p>
        <?php endif; ?>
    </div>
    <div class="stepper" data-stepper>
        <button type="button" class="stepper__button" data-step="-1" aria-label="<?= e($lang->get('booking_decrease', ['label' => $label])) ?>" hidden>
            <?= $view->render('partials/icon', ['name' => 'minus', 'class' => 'icon icon--sm']) ?>
        </button>
        <input
            class="field__control stepper__input"
            id="<?= e($id) ?>"
            type="number"
            inputmode="numeric"
            name="<?= e($name) ?>"
            value="<?= e($value) ?>"
            min="<?= e($min) ?>"
            max="<?= e($max) ?>"
            aria-describedby="<?= $hint !== '' ? e($id) . '-hint ' : '' ?><?= e($id) ?>-error"
        >
        <button type="button" class="stepper__button" data-step="1" aria-label="<?= e($lang->get('booking_increase', ['label' => $label])) ?>" hidden>
            <?= $view->render('partials/icon', ['name' => 'plus', 'class' => 'icon icon--sm']) ?>
        </button>
    </div>
    <p class="field__error" id="<?= e($id) ?>-error" data-error-for="<?= e($errorKey) ?>"<?= $error === '' ? ' hidden' : '' ?>><?= e($error) ?></p>
</div>
