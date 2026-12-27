<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Services\PriceService $priceService */
/** @var string $honeypot */
/** @var array<string, mixed> $trip */
/** @var array<string, mixed> $input */
/** @var array<string, mixed> $options */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $price */
/** @var list<array<string, string>> $priceLines */
/** @var list<string> $totals */
/** @var list<string> $priceNotes */
/** @var list<string> $priceErrors */
/** @var list<array<string, string>> $dialCodes */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();
$separator = $lang->get('list_separator');
$dayNames = static fn (array $days): string => implode(
    $separator,
    array_map(static fn (string $day): string => $lang->get('day_' . $day), $days)
);
$dateHint = $trip['is_daily'] || $trip['weekdays'] === []
    ? $lang->get('booking_date_daily')
    : $lang->get('booking_date_days', ['days' => $dayNames($trip['weekdays'])]);
if ($trip['requires_advance_days'] > 0) {
    $dateHint .= ' ' . $lang->get('booking_error_date_advance', ['days' => $trip['requires_advance_days']]);
}
if ($trip['quote_weekdays'] !== []) {
    $dateHint .= ' ' . $lang->get('booking_date_quote', ['days' => $dayNames($trip['quote_weekdays'])]);
}
$steps = [
    'package' => ['fields' => 'trip audience tier transfer zone', 'heading' => 'booking_package_heading'],
    'date' => ['fields' => 'date slot', 'heading' => 'booking_date_heading'],
    'people' => ['fields' => 'adults children extras promo_code', 'heading' => 'booking_people_heading'],
    'contact' => ['fields' => 'name whatsapp hotel_name hotel_location notes', 'heading' => 'booking_contact_heading'],
];
$openStep = static function (string $name) use ($steps, $lang): string {
    $heading = e($lang->get($steps[$name]['heading']));

    return '<section class="booking-step" data-step-name="' . $name . '" data-fields="' . $steps[$name]['fields'] . '">'
        . '<h2 class="booking-step__title" tabindex="-1">' . $heading . '</h2>';
};
$tripHref = $url->localized('trips/' . $trip['slug'], $locale);

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => [
        ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
        ['label' => $trip['name'], 'href' => $tripHref],
        ['label' => $lang->get('trip_book_cta')],
    ]]) ?>

    <h1 class="page-title"><?= e($lang->get('booking_heading', ['trip' => $trip['name']])) ?></h1>

    <div class="booking-layout">
        <form
            class="booking-form"
            method="post"
            action="<?= e($url->localized('book/' . $trip['slug'], $locale)) ?>"
            data-booking-form
            data-quote-url="<?= e($url->localized('api/trips/' . $trip['slug'] . '/quote', $locale)) ?>"
            data-text-loading="<?= e($lang->get('price_loading')) ?>"
            data-text-offline="<?= e($lang->get('price_offline')) ?>"
        >
            <?= $view->render('partials/form-guard', ['csrf' => $csrf, 'honeypot' => $honeypot]) ?>

            <ol class="booking-progress" aria-label="<?= e($lang->get('booking_steps_label')) ?>" data-booking-progress hidden>
                <?php foreach (array_keys($steps) as $name): ?>
                    <li><?= e($lang->get('booking_step_' . $name)) ?></li>
                <?php endforeach; ?>
            </ol>

            <?php if ($errors !== []): ?>
                <?= $view->render('partials/notice', [
                    'title' => $lang->get('booking_errors_title'),
                    'message' => implode(' ', array_unique($errors)),
                    'tone' => 'danger',
                ]) ?>
            <?php endif; ?>

            <?= $openStep('package') ?>
                <?= $view->render('booking/fields-package', [
                    'trip' => $trip,
                    'input' => $input,
                    'options' => $options,
                    'errors' => $errors,
                ]) ?>
            </section>

            <?= $openStep('date') ?>
                <?= $view->render('partials/field', [
                    'name' => 'date',
                    'label' => $lang->get('booking_date'),
                    'type' => 'date',
                    'value' => $input['date'],
                    'hint' => $dateHint,
                    'error' => $errors['date'] ?? '',
                    'required' => $lang->get('booking_error_date_required'),
                    'attributes' => ['min' => $options['min_date'], 'max' => $options['max_date']],
                ]) ?>
                <?php if ($trip['slots'] !== []): ?>
                    <?= $view->render('partials/choices', [
                        'name' => 'slot',
                        'label' => $lang->get('booking_time'),
                        'value' => $input['slot'] === '' && count($trip['slots']) === 1 ? $trip['slots'][0]['code'] : $input['slot'],
                        'error' => $errors['slot'] ?? '',
                        'required' => $lang->get('booking_error_slot_required'),
                        'choices' => array_map(
                            static fn (array $slot): array => ['value' => $slot['code'], 'label' => $slot['label']],
                            $trip['slots']
                        ),
                    ]) ?>
                <?php endif; ?>
            </section>

            <?= $openStep('people') ?>
                <?= $view->render('booking/fields-people', [
                    'trip' => $trip,
                    'input' => $input,
                    'options' => $options,
                    'errors' => $errors,
                ]) ?>

                <?php if ($trip['extras'] !== []): ?>
                    <div class="booking-extras">
                        <h3><?= e($lang->get('booking_extras')) ?></h3>
                        <?php foreach ($trip['extras'] as $extra): ?>
                            <?php
                            $extraPrice = $priceService::formatMoney((float) $extra['sale_price'], (string) $extra['currency'], $locale);
                            $extraNote = $extra['audience'] === 'all'
                                ? ''
                                : ' · ' . $lang->get('booking_extra_audience', ['audience' => $lang->get('audience_' . $extra['audience'])]);
                            ?>
                            <?= $view->render('partials/stepper', [
                                'name' => 'extras[' . $extra['id'] . ']',
                                'label' => $extra['name'],
                                'hint' => $extraPrice . $extraNote,
                                'value' => $input['extras'][$extra['id']] ?? 0,
                                'min' => 0,
                                'max' => 50,
                                'errorKey' => 'extra-' . $extra['id'],
                            ]) ?>
                        <?php endforeach; ?>
                        <p class="field__error" data-error-for="extras"<?= isset($errors['extras']) ? '' : ' hidden' ?>><?= e($errors['extras'] ?? '') ?></p>
                    </div>
                <?php endif; ?>

                <?= $view->render('partials/field', [
                    'name' => 'promo_code',
                    'label' => $lang->get('booking_promo'),
                    'value' => $input['promo_code'],
                    'error' => $errors['promo_code'] ?? '',
                    'optional' => true,
                    'attributes' => ['maxlength' => 64, 'autocomplete' => 'off', 'dir' => 'ltr'],
                ]) ?>
            </section>

            <?= $openStep('contact') ?>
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
                <?php foreach (['hotel_name', 'hotel_location'] as $field): ?>
                    <?= $view->render('partials/field', [
                        'name' => $field,
                        'label' => $lang->get('booking_' . $field),
                        'value' => $input[$field],
                        'error' => $errors[$field] ?? '',
                        'optional' => true,
                        'attributes' => ['maxlength' => 200],
                    ]) ?>
                <?php endforeach; ?>
                <?= $view->render('partials/field', [
                    'name' => 'notes',
                    'label' => $lang->get('booking_notes'),
                    'type' => 'textarea',
                    'value' => $input['notes'],
                    'error' => $errors['notes'] ?? '',
                    'optional' => true,
                    'attributes' => ['maxlength' => 1000],
                ]) ?>
            </section>

            <div class="booking-actions">
                <p class="booking-actions__total" data-price-compact hidden>
                    <span><?= e($lang->get('price_total')) ?></span>
                    <strong data-price-compact-value></strong>
                </p>
                <button type="button" class="btn btn--outline" data-booking-back hidden><?= e($lang->get('booking_back')) ?></button>
                <button type="button" class="btn btn--book" data-booking-next hidden><?= e($lang->get('booking_next')) ?></button>
                <button type="submit" class="btn btn--book" data-booking-submit><?= e($lang->get('booking_to_review')) ?></button>
            </div>
        </form>

        <aside class="booking-summary" aria-labelledby="summary-title">
            <h2 class="booking-summary__title" id="summary-title"><?= e($lang->get('price_summary_title')) ?></h2>
            <p class="booking-summary__trip"><?= e($trip['name']) ?></p>
            <?= $view->render('booking/price-summary', [
                'price' => $price,
                'priceLines' => $priceLines,
                'totals' => $totals,
                'priceNotes' => $priceNotes,
                'priceErrors' => $priceErrors,
            ]) ?>
            <p class="booking-summary__note"><?= e($lang->get('price_pay_note')) ?></p>
        </aside>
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
