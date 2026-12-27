<?php

declare(strict_types=1);

/** Draws every field of a form described as data (see App\Admin\Fields). */
/** @var \App\Core\View $view */
/** @var \App\Services\ImageUrl $imageUrl */
/** @var array<string, array<string, mixed>> $fields */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */

$inputTypes = ['int' => 'text', 'decimal' => 'text', 'datetime' => 'datetime-local', 'date' => 'date', 'email' => 'email', 'url' => 'url', 'digits' => 'tel'];
$inputModes = ['int' => 'numeric', 'decimal' => 'decimal', 'digits' => 'tel'];
?>
<div class="admin-fields">
    <?php foreach ($fields as $name => $field): ?>
        <?php
        $isLong = in_array($field['type'], ['textarea', 'lines'], true);
        $error = $errors[$name] ?? '';
        $attributes = [];
        if (isset($inputModes[$field['type']])) {
            $attributes['inputmode'] = $inputModes[$field['type']];
        }
        if (str_ends_with($name, '_en') || in_array($field['type'], ['slug', 'url', 'email', 'digits', 'int', 'decimal'], true)) {
            $attributes['dir'] = 'ltr';
        }
        if (isset($field['max']) && in_array($field['type'], ['text', 'textarea'], true)) {
            $attributes['maxlength'] = $field['max'];
        }
        ?>
        <div class="admin-fields__item<?= !empty($field['wide']) ? ' admin-fields__item--wide' : '' ?>">
            <?php if ($field['type'] === 'bool'): ?>
                <label class="check">
                    <input type="checkbox" name="<?= e($name) ?>" value="1"<?= $values[$name] === '1' ? ' checked' : '' ?>>
                    <span><?= e($field['label']) ?></span>
                </label>
                <?php if ($error !== ''): ?><p class="field__error"><?= e($error) ?></p><?php endif; ?>
            <?php elseif ($field['type'] === 'image'): ?>
                <?php if ($values[$name] !== ''): ?>
                    <img class="admin-thumb" src="<?= e($imageUrl->resolve($values[$name], 480)) ?>" alt="الصورة الحالية" width="480" height="320" loading="lazy">
                <?php endif; ?>
                <?= $view->render('partials/field', [
                    'name' => $name, 'label' => $field['label'], 'type' => 'file', 'value' => '', 'error' => $error,
                    'hint' => 'JPG أو PNG أو WebP حتى 8 ميجابايت.',
                    'attributes' => ['accept' => 'image/jpeg,image/png,image/webp'],
                ]) ?>
            <?php else: ?>
                <?= $view->render('partials/field', [
                    'name' => $name,
                    'label' => $field['label'],
                    'type' => $isLong ? 'textarea' : ($field['type'] === 'select' ? 'select' : ($inputTypes[$field['type']] ?? 'text')),
                    'value' => $values[$name],
                    'hint' => $field['hint'] ?? '',
                    'error' => $error,
                    'optional' => empty($field['required']),
                    'attributes' => $attributes,
                    'choices' => $field['options'] ?? [],
                ]) ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
