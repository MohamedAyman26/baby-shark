<?php

declare(strict_types=1);

/**
 * One labelled form control with its hint and error.
 *
 * @var \App\Core\Lang $lang
 * @var string $name
 * @var string $label
 * @var string $type input type, "textarea" or "select"
 * @var string|int $value
 * @var string $hint
 * @var string $error
 * @var bool $optional
 * @var string $required message shown when the field is empty; makes the field mandatory
 * @var array<string, string|int> $attributes
 * @var array<string, string> $choices options for a select, value => label
 */

$type = $type ?? 'text';
$value = (string) ($value ?? '');
$hint = $hint ?? '';
$error = $error ?? '';
$required = $required ?? '';
$id = 'f-' . trim(preg_replace('/[^a-z0-9_]+/i', '-', $name) ?? '', '-');
$errorKey = $errorKey ?? $name;

$attributes = ($attributes ?? []) + ['id' => $id, 'name' => $name, 'class' => 'field__control'];
$describedBy = array_filter([$hint !== '' ? $id . '-hint' : '', $id . '-error']);
$attributes['aria-describedby'] = implode(' ', $describedBy);
if ($error !== '') {
    $attributes['aria-invalid'] = 'true';
}
$html = '';
foreach ($attributes as $attribute => $attributeValue) {
    $html .= ' ' . $attribute . '="' . e($attributeValue) . '"';
}
if ($required !== '') {
    $html .= ' required data-required="' . e($required) . '"';
}
?>
<div class="field">
    <label class="field__label" for="<?= e($id) ?>">
        <?= e($label) ?>
        <?php if (!empty($optional)): ?>
            <span class="field__optional">(<?= e($lang->get('booking_optional')) ?>)</span>
        <?php endif; ?>
    </label>
    <?php if ($hint !== ''): ?>
        <p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p>
    <?php endif; ?>
    <?php if ($type === 'textarea'): ?>
        <textarea<?= $html ?> rows="4"><?= e($value) ?></textarea>
    <?php elseif ($type === 'select'): ?>
        <select<?= $html ?>>
            <?php foreach ($choices as $choiceValue => $choiceLabel): ?>
                <option value="<?= e($choiceValue) ?>"<?= (string) $choiceValue === $value ? ' selected' : '' ?>><?= e($choiceLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input type="<?= e($type) ?>"<?= $html ?> value="<?= e($value) ?>">
    <?php endif; ?>
    <p class="field__error" id="<?= e($id) ?>-error" data-error-for="<?= e($errorKey) ?>"<?= $error === '' ? ' hidden' : '' ?>><?= e($error) ?></p>
</div>
