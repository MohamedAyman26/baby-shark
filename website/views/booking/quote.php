<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Core\Csrf $csrf */
/** @var string $honeypot */
/** @var array{path: string, title: string, lead: string, name: string, back: array{0: string, 1: string}|null} $subject */
/** @var list<array{name: string, label: string, input: string, required: bool, choices: list<string>, max: int}> $fields */
/** @var array<string, string> $input */
/** @var array<string, string> $errors */
/** @var string $requestToken */
/** @var string $minDate */
/** @var list<array<string, string>> $dialCodes */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();
$control = static function (array $field) use ($view, $lang, $input, $errors, $minDate): string {
    $choices = [];
    foreach ($field['choices'] as $choice) {
        $choices[$choice] = $lang->get('request_' . $field['name'] . '_' . $choice);
    }

    return $view->render('partials/field', [
        'name' => $field['name'],
        'label' => $lang->get($field['label']),
        'type' => $field['input'],
        'choices' => $choices,
        'value' => $input[$field['name']],
        'error' => $errors[$field['name']] ?? '',
        'required' => $field['required'] ? $lang->get('booking_error_field_required') : '',
        'optional' => !$field['required'] && $choices === [],
        'attributes' => match ($field['input']) {
            'date' => ['min' => $minDate],
            'number' => ['min' => 1, 'max' => $field['max'], 'inputmode' => 'numeric'],
            'text', 'textarea' => ['maxlength' => $field['max']] + ($field['name'] === 'flight' ? ['dir' => 'ltr', 'autocapitalize' => 'characters'] : []),
            default => [],
        },
    ]);
};
$isShort = static fn (array $field): bool => !in_array($field['input'], ['text', 'textarea'], true) || $field['name'] === 'flight';

ob_start();
?>
<div class="container section--tight">
    <div class="form-page">
        <?php if ($subject['back'] !== null): ?>
            <?= $view->render('partials/breadcrumb', ['items' => [
                ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
                ['label' => $subject['back'][1], 'href' => $url->localized($subject['back'][0], $locale)],
                ['label' => $subject['title']],
            ]]) ?>
        <?php elseif ($subject['name'] !== ''): ?>
            <p class="section-head__eyebrow"><?= e($subject['name']) ?></p>
        <?php endif; ?>
        <h1 class="page-title"><?= e($subject['title']) ?></h1>
        <p class="muted page-lead"><?= e($subject['lead']) ?></p>
        <?php if ($errors !== []): ?>
            <?= $view->render('partials/notice', [
                'title' => $lang->get('booking_errors_title'),
                'message' => implode(' ', array_unique($errors)),
                'tone' => 'danger',
            ]) ?>
        <?php endif; ?>
        <form method="post" action="<?= e($url->localized($subject['path'], $locale)) ?>" class="form-stack" data-single-submit>
            <?= $view->render('partials/form-guard', ['csrf' => $csrf, 'honeypot' => $honeypot]) ?>
            <input type="hidden" name="request_token" value="<?= e($requestToken) ?>">
            <?= $view->render('partials/field', [
                'name' => 'name',
                'label' => $lang->get('booking_name'),
                'value' => $input['name'],
                'error' => $errors['name'] ?? '',
                'required' => $lang->get('booking_error_name_required'),
                'attributes' => ['autocomplete' => 'name', 'maxlength' => 150],
            ]) ?>
            <?= $view->render('partials/phone-field', [
                'input' => $input,
                'errors' => $errors,
                'dialCodes' => $dialCodes,
            ]) ?>
            <?= $view->render('partials/field', [
                'name' => 'email',
                'label' => $lang->get('quote_email'),
                'type' => 'email',
                'value' => $input['email'],
                'error' => $errors['email'] ?? '',
                'optional' => true,
                'attributes' => ['autocomplete' => 'email', 'maxlength' => 191, 'dir' => 'ltr'],
            ]) ?>
            <?php foreach ($fields as $index => $field): ?>
                <?php $startsRow = $isShort($field) && ($index === 0 || !$isShort($fields[$index - 1])); ?>
                <?php $endsRow = $isShort($field) && (!isset($fields[$index + 1]) || !$isShort($fields[$index + 1])); ?>
                <?php if ($startsRow): ?><div class="field-row"><?php endif; ?>
                <?= $control($field) ?>
                <?php if ($endsRow): ?></div><?php endif; ?>
            <?php endforeach; ?>
            <button type="submit" class="btn btn--book"><?= e($lang->get('quote_submit')) ?></button>
        </form>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
    'extraCss' => ['css/booking.css'],
    'loadBookingJs' => true,
    'hideFab' => true,
]);
