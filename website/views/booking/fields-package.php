<?php

declare(strict_types=1);

use App\Services\PriceCalculator;
use App\Services\PriceService;

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var array<string, mixed> $trip */
/** @var array<string, mixed> $input */
/** @var array<string, mixed> $options */
/** @var array<string, string> $errors */

$locale = $lang->locale();
$tierChoices = [];
foreach ($options['tiers'] as $tier) {
    $prices = [];
    foreach ($tier['from'] as $currency => $amount) {
        $prices[] = PriceService::formatMoney((float) $amount, (string) $currency, $locale);
    }
    $tierChoices[] = [
        'value' => $tier['code'],
        'label' => $lang->get('tier_' . $tier['code']),
        'detail' => $prices === [] ? '' : $lang->get('booking_from_price', ['price' => implode(' / ', $prices)]),
    ];
}
$zones = [PriceCalculator::HOME_ZONE => $lang->get('zone_hurghada')];
foreach ($options['zones'] as $zone) {
    $zones[$zone['slug']] = $zone['name'];
}
$zones[PriceCalculator::OTHER_ZONE] = $lang->get('zone_other');
$hasTransfer = in_array('with', $options['transfers'], true);
?>
<?php if ($trip['audience_scope'] === 'split'): ?>
    <?= $view->render('partials/choices', [
        'name' => 'audience',
        'label' => $lang->get('booking_nationality'),
        'hint' => $lang->get('booking_nationality_hint'),
        'value' => $input['audience'],
        'error' => $errors['audience'] ?? '',
        'required' => $lang->get('booking_error_audience_required'),
        'choices' => [
            ['value' => 'egyptian', 'label' => $lang->get('audience_egyptian')],
            ['value' => 'foreign_arab', 'label' => $lang->get('audience_foreign_arab')],
        ],
    ]) ?>
<?php endif; ?>

<?= $view->render('partials/choices', [
    'name' => 'tier',
    'label' => $lang->get('booking_label_package'),
    'value' => $input['tier'],
    'error' => $errors['tier'] ?? '',
    'required' => $lang->get('booking_error_tier_required'),
    'choices' => $tierChoices,
]) ?>

<?= $view->render('partials/choices', [
    'name' => 'transfer',
    'label' => $lang->get('booking_transfer'),
    'value' => $input['transfer'],
    'error' => $errors['transfer'] ?? '',
    'required' => $lang->get('booking_choose'),
    'choices' => array_map(
        static fn (string $transfer): array => ['value' => $transfer, 'label' => $lang->get('transfer_' . $transfer)],
        $options['transfers']
    ),
]) ?>

<?php if ($hasTransfer): ?>
    <div data-zone-field>
        <?= $view->render('partials/field', [
            'name' => 'zone',
            'label' => $lang->get('booking_zone'),
            'type' => 'select',
            'hint' => $lang->get('booking_zone_hint'),
            'value' => $input['zone'],
            'error' => $errors['zone'] ?? '',
            'choices' => $zones,
        ]) ?>
    </div>
<?php endif; ?>
