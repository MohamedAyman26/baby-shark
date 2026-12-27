<?php

declare(strict_types=1);

/**
 * A radio group drawn as large options.
 *
 * @var string $name
 * @var string $label
 * @var string $value
 * @var string $hint
 * @var string $error
 * @var string $required
 * @var list<array{value: string, label: string, detail?: string}> $choices
 */

$hint = $hint ?? '';
$error = $error ?? '';
$id = 'f-' . $name;
?>
<fieldset class="field choice-field" id="<?= e($id) ?>" aria-describedby="<?= $hint !== '' ? e($id) . '-hint ' : '' ?><?= e($id) ?>-error">
    <legend class="field__label"><?= e($label) ?></legend>
    <?php if ($hint !== ''): ?>
        <p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p>
    <?php endif; ?>
    <div class="choice-group">
        <?php foreach ($choices as $choice): ?>
            <label class="choice">
                <input
                    type="radio"
                    name="<?= e($name) ?>"
                    value="<?= e($choice['value']) ?>"
                    <?= $choice['value'] === $value ? 'checked' : '' ?>
                    required
                    data-required="<?= e($required) ?>"
                >
                <span class="choice__label"><?= e($choice['label']) ?></span>
                <?php if (($choice['detail'] ?? '') !== ''): ?>
                    <span class="choice__detail"><?= e($choice['detail']) ?></span>
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
    </div>
    <p class="field__error" id="<?= e($id) ?>-error" data-error-for="<?= e($name) ?>"<?= $error === '' ? ' hidden' : '' ?>><?= e($error) ?></p>
</fieldset>
