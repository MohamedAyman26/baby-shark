<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var array<string, string> $errors */

if ($errors !== []) {
    echo $view->render('partials/notice', ['tone' => 'danger', 'message' => 'لم يُحفظ شيء. راجع الحقول المكتوب تحتها ملاحظة بالأحمر.']);
}
