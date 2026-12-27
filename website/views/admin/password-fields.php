<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var array<string, string> $errors */
/** @var string $label */

foreach (['password' => $label, 'password_repeat' => 'أعد كتابة ' . $label] as $name => $text) {
    echo $view->render('partials/field', [
        'name' => $name,
        'label' => $text,
        'type' => 'password',
        'error' => $errors[$name] ?? '',
        'hint' => $name === 'password' ? 'لا تقل عن ' . \App\Admin\Auth::MIN_PASSWORD . ' أحرف.' : '',
        'attributes' => ['autocomplete' => 'new-password', 'dir' => 'ltr'],
    ]);
}
