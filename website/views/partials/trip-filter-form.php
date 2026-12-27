<?php

declare(strict_types=1);

/** @var \App\Core\Lang $lang */
/** @var string $formAction */
/** @var string $clearAllUrl */
/** @var string $idPrefix */
/** @var array<string, string> $filters */
/** @var list<array{slug: string, name: string, trip_count: int}> $categories */
/** @var array{slug: string}|null $activeCategory */
/** @var list<string> $tiers */
/** @var list<string> $currencies */
/** @var string $todayIso */
/** @var bool $autoSubmit */

$hasCurrency = $filters['currency'] !== '';
$weekdays = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
?>
<form
    class="filter-form"
    method="get"
    action="<?= e($formAction) ?>"
    data-filter-form
    <?= !empty($autoSubmit) ? 'data-auto-submit' : '' ?>
>
    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-q"><?= e($lang->get('filter_search')) ?></label>
        <input
            class="field__control"
            type="search"
            id="<?= e($idPrefix) ?>-q"
            name="q"
            value="<?= e($filters['q']) ?>"
            placeholder="<?= e($lang->get('filter_search_placeholder')) ?>"
        >
    </div>

    <?php if ($activeCategory === null): ?>
        <div class="field">
            <label class="field__label" for="<?= e($idPrefix) ?>-category"><?= e($lang->get('filter_category')) ?></label>
            <select class="field__control" id="<?= e($idPrefix) ?>-category" name="category">
                <option value=""><?= e($lang->get('filter_all_categories')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-tier"><?= e($lang->get('filter_tier')) ?></label>
        <select class="field__control" id="<?= e($idPrefix) ?>-tier" name="tier">
            <option value=""><?= e($lang->get('filter_all_tiers')) ?></option>
            <?php foreach ($tiers as $tier): ?>
                <option value="<?= e($tier) ?>" <?= $filters['tier'] === $tier ? 'selected' : '' ?>>
                    <?= e($lang->get('tier_' . $tier)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-weekday"><?= e($lang->get('filter_weekday')) ?></label>
        <select class="field__control" id="<?= e($idPrefix) ?>-weekday" name="weekday">
            <option value=""><?= e($lang->get('filter_any_day')) ?></option>
            <?php foreach ($weekdays as $day): ?>
                <option value="<?= e($day) ?>" <?= $filters['weekday'] === $day ? 'selected' : '' ?>>
                    <?= e($lang->get('day_' . $day)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-date"><?= e($lang->get('filter_date')) ?></label>
        <input
            class="field__control"
            type="date"
            id="<?= e($idPrefix) ?>-date"
            name="date"
            min="<?= e($todayIso) ?>"
            value="<?= e($filters['date']) ?>"
        >
    </div>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-people"><?= e($lang->get('filter_people')) ?></label>
        <input
            class="field__control"
            type="number"
            id="<?= e($idPrefix) ?>-people"
            name="people"
            min="1"
            max="50"
            value="<?= e($filters['people']) ?>"
        >
    </div>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-audience"><?= e($lang->get('filter_audience')) ?></label>
        <select class="field__control" id="<?= e($idPrefix) ?>-audience" name="audience">
            <option value=""><?= e($lang->get('filter_all_audiences')) ?></option>
            <option value="egyptian" <?= $filters['audience'] === 'egyptian' ? 'selected' : '' ?>><?= e($lang->get('audience_egyptian')) ?></option>
            <option value="foreign_arab" <?= $filters['audience'] === 'foreign_arab' ? 'selected' : '' ?>><?= e($lang->get('audience_foreign_arab')) ?></option>
        </select>
    </div>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-currency"><?= e($lang->get('filter_currency')) ?></label>
        <select class="field__control" id="<?= e($idPrefix) ?>-currency" name="currency" data-filter-currency>
            <option value=""><?= e($lang->get('filter_any_currency')) ?></option>
            <?php foreach ($currencies as $curr): ?>
                <option value="<?= e($curr) ?>" <?= $filters['currency'] === $curr ? 'selected' : '' ?>>
                    <?= e($curr) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="field__hint"><?= e($lang->get('filter_price_hint')) ?></p>
    </div>

    <div class="field-row">
        <div class="field">
            <label class="field__label" for="<?= e($idPrefix) ?>-min"><?= e($lang->get('filter_min_price')) ?></label>
            <input
                class="field__control"
                type="number"
                id="<?= e($idPrefix) ?>-min"
                name="min_price"
                min="0"
                step="10"
                value="<?= e($filters['min_price']) ?>"
                <?= !$hasCurrency ? 'disabled' : '' ?>
                data-price-dependent
            >
        </div>
        <div class="field">
            <label class="field__label" for="<?= e($idPrefix) ?>-max"><?= e($lang->get('filter_max_price')) ?></label>
            <input
                class="field__control"
                type="number"
                id="<?= e($idPrefix) ?>-max"
                name="max_price"
                min="0"
                step="10"
                value="<?= e($filters['max_price']) ?>"
                <?= !$hasCurrency ? 'disabled' : '' ?>
                data-price-dependent
            >
        </div>
    </div>

    <div class="field">
        <label class="field__label" for="<?= e($idPrefix) ?>-sort"><?= e($lang->get('filter_sort')) ?></label>
        <select class="field__control" id="<?= e($idPrefix) ?>-sort" name="sort">
            <option value="recommended" <?= $filters['sort'] === 'recommended' ? 'selected' : '' ?>><?= e($lang->get('sort_recommended')) ?></option>
            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?> <?= !$hasCurrency ? 'disabled' : '' ?> data-price-dependent><?= e($lang->get('sort_price_asc')) ?></option>
            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?> <?= !$hasCurrency ? 'disabled' : '' ?> data-price-dependent><?= e($lang->get('sort_price_desc')) ?></option>
            <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>><?= e($lang->get('sort_name')) ?></option>
        </select>
    </div>

    <div class="filter-form__actions">
        <button type="submit" class="btn btn--secondary btn--full"><?= e($lang->get('filters_apply')) ?></button>
        <a class="btn btn--outline btn--full" href="<?= e($clearAllUrl) ?>"><?= e($lang->get('filters_clear_all')) ?></a>
    </div>
</form>
