<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var array<string, mixed> $input */
/** @var array<string, string> $errors */
/** @var list<array{iso: string, dial: string, name_en: string, name_ar: string}> $dialCodes */

$locale = $lang->locale();
$countries = ['' => $lang->get('booking_choose')];
foreach ($dialCodes as $country) {
    $countries[$country['iso']] = $country['name_' . $locale] . ' +' . $country['dial'];
}
$defaultCountry = $locale === 'ar' ? 'EG' : '';
?>
<div class="phone-field">
    <?= $view->render('partials/field', [
        'name' => 'phone_iso',
        'label' => $lang->get('booking_country_code'),
        'type' => 'select',
        'value' => $input['phone_iso'] !== '' ? $input['phone_iso'] : $defaultCountry,
        'choices' => $countries,
        'attributes' => ['autocomplete' => 'country'],
    ]) ?>
    <?= $view->render('partials/field', [
        'name' => 'whatsapp',
        'label' => $lang->get('booking_whatsapp'),
        'type' => 'tel',
        'value' => $input['whatsapp'],
        'hint' => $lang->get('booking_whatsapp_hint'),
        'error' => $errors['whatsapp'] ?? '',
        'required' => $lang->get('booking_error_phone_required'),
        'attributes' => ['autocomplete' => 'tel-national', 'maxlength' => 40, 'dir' => 'ltr'],
    ]) ?>
</div>
