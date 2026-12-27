<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\PriceService;
use DateTimeImmutable;
use PDO;

/**
 * Public read repository for trips.
 *
 * SECURITY: Every returned DTO is built from an explicit allow-list.
 * Confidential columns (net_price, min_sale, multiplier, manual_sale_price,
 * fixed_net_price, review_items, admin_edited*) NEVER leave this class.
 */
final class TripRepository
{
    /** @var list<string> */
    public const VALID_WEEKDAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** @var list<string> */
    public const VALID_AUDIENCES = ['egyptian', 'foreign_arab'];

    /** @var list<string> */
    public const VALID_CURRENCIES = ['EGP', 'USD', 'EUR'];

    /** @var list<string> */
    public const VALID_TIERS = ['normal', 'vip', 'super_vip', 'standard', 'private', 'families', 'youth'];

    /** @var list<string> */
    public const VALID_SORTS = ['recommended', 'price_asc', 'price_desc', 'name'];

    /** @var array<string, int> */
    private const TIER_ORDER = [
        'normal' => 1,
        'standard' => 2,
        'vip' => 3,
        'super_vip' => 4,
        'private' => 5,
        'families' => 6,
        'youth' => 7,
    ];

    /** @var array<string, int> */
    private const CURRENCY_ORDER = ['EGP' => 1, 'USD' => 2, 'EUR' => 3];

    private PDO $pdo;
    private PriceService $priceService;

    public function __construct(PDO $pdo, PriceService $priceService)
    {
        $this->pdo = $pdo;
        $this->priceService = $priceService;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFeatured(string $locale, int $limit = 6): array
    {
        $safeLimit = max(1, min(12, $limit));
        $sql = 'SELECT t.id, t.slug, t.category_id, t.price_status, t.cancellation,
                       t.multiplier AS trip_multiplier, t.duration_text_en, t.duration_text_ar,
                       t.is_daily, t.is_featured, t.sort_order,
                       c.slug AS category_slug, c.name_en AS category_name_en, c.name_ar AS category_name_ar,
                       tt.name, tt.summary
                FROM trips t
                INNER JOIN categories c ON c.id = t.category_id AND c.is_active = 1
                INNER JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :locale
                WHERE t.is_active = 1 AND t.archived_at IS NULL AND t.is_featured = 1
                ORDER BY t.sort_order ASC, t.id ASC
                LIMIT ' . $safeLimit;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['locale' => self::normalizeLocale($locale)]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->hydrateTripCards($rows, self::normalizeLocale($locale));
    }

    /**
     * Builds factual VIP vs Super VIP showcase strictly from real ready trips and options.
     *
     * @return array{
     *   vip_count: int,
     *   super_vip_count: int,
     *   vip: list<array{slug: string, name: string, category_name: string, from_prices: list<array{audience: string, currency: string, amount: float, unit: string}>}>,
     *   super_vip: list<array{slug: string, name: string, category_name: string, from_prices: list<array{audience: string, currency: string, amount: float, unit: string}>}>
     * }
     */
    public function getTierShowcase(string $locale, int $limitPerTier = 5): array
    {
        $loc = self::normalizeLocale($locale);
        $isAr = $loc === 'ar';

        $sql = "SELECT t.id, t.slug, t.multiplier AS trip_multiplier,
                       c.name_en AS category_name_en, c.name_ar AS category_name_ar,
                       tt.name,
                       o.tier, o.audience, o.unit, o.currency,
                       o.net_price, o.multiplier, o.manual_sale_price, o.min_sale
                FROM trips t
                INNER JOIN categories c ON c.id = t.category_id AND c.is_active = 1
                INNER JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :locale
                INNER JOIN trip_options o ON o.trip_id = t.id AND o.is_active = 1
                WHERE t.is_active = 1
                  AND t.archived_at IS NULL
                  AND t.price_status = 'ready'
                  AND o.tier IN ('vip', 'super_vip')
                ORDER BY t.is_featured DESC, t.sort_order ASC, t.id ASC, o.sort_order ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['locale' => $loc]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        /** @var array<string, array<int, array{slug: string, name: string, category_name: string, options: list<array{audience: string, currency: string, sale_price: float, unit: string}>}>> $grouped */
        $grouped = ['vip' => [], 'super_vip' => []];

        foreach ($rows as $row) {
            $tier = (string) $row['tier'];
            if ($tier !== 'vip' && $tier !== 'super_vip') {
                continue;
            }
            $tripId = (int) $row['id'];
            if (!isset($grouped[$tier][$tripId])) {
                $grouped[$tier][$tripId] = [
                    'slug' => (string) $row['slug'],
                    'name' => (string) $row['name'],
                    'category_name' => $isAr ? (string) $row['category_name_ar'] : (string) $row['category_name_en'],
                    'options' => [],
                ];
            }

            $tripMult = $row['trip_multiplier'] !== null ? (float) $row['trip_multiplier'] : null;
            $salePrice = $this->priceService->computeOptionSalePrice($row, $tripMult);

            $grouped[$tier][$tripId]['options'][] = [
                'audience' => (string) $row['audience'],
                'currency' => strtoupper((string) $row['currency']),
                'sale_price' => $salePrice,
                'unit' => (string) $row['unit'],
            ];
        }

        $result = [
            'vip_count' => count($grouped['vip']),
            'super_vip_count' => count($grouped['super_vip']),
            'vip' => [],
            'super_vip' => [],
        ];

        foreach (['vip', 'super_vip'] as $tier) {
            $count = 0;
            foreach ($grouped[$tier] as $item) {
                if ($count >= $limitPerTier) {
                    break;
                }
                $result[$tier][] = [
                    'slug' => $item['slug'],
                    'name' => $item['name'],
                    'category_name' => $item['category_name'],
                    'from_prices' => $this->priceService->buildFromPrices($item['options']),
                ];
                $count++;
            }
        }

        return $result;
    }

    /**
     * Lists public trips with server-side GET filters and pagination.
     *
     * @param array<string, mixed> $rawFilters
     * @return array{
     *   items: list<array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int,
     *   total_pages: int,
     *   filters: array{
     *     category: string,
     *     tier: string,
     *     weekday: string,
     *     date: string,
     *     audience: string,
     *     currency: string,
     *     min_price: string,
     *     max_price: string,
     *     q: string,
     *     sort: string,
     *     people: string
     *   }
     * }
     */
    public function list(string $locale, array $rawFilters = [], int $page = 1, int $perPage = 12): array
    {
        $loc = self::normalizeLocale($locale);
        $filters = $this->normalizeFilters($rawFilters);
        $safePerPage = max(1, min(48, $perPage));
        $safePage = max(1, $page);

        $where = ['t.is_active = 1', 't.archived_at IS NULL'];
        /** @var array<string, mixed> $params */
        $params = ['locale' => $loc];

        if ($filters['category'] !== '') {
            $where[] = 'c.slug = :category';
            $params['category'] = $filters['category'];
        }

        if ($filters['weekday'] !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM trip_days td WHERE td.trip_id = t.id AND td.weekday = :weekday)';
            $params['weekday'] = $filters['weekday'];
        }

        if ($filters['q'] !== '') {
            $escaped = self::escapeLike($filters['q']);
            $like = '%' . $escaped . '%';
            $catCol = $loc === 'ar' ? 'c.name_ar' : 'c.name_en';
            $where[] = "(tt.name LIKE :q1 ESCAPE '\\\\' OR tt.summary LIKE :q2 ESCAPE '\\\\' OR tt.description LIKE :q3 ESCAPE '\\\\' OR {$catCol} LIKE :q4 ESCAPE '\\\\')";
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        // Price/tier/currency/audience filters only apply to ready trips (never expose needs_review prices).
        if ($filters['tier'] !== '') {
            $where[] = "t.price_status = 'ready'";
            $where[] = 'EXISTS (SELECT 1 FROM trip_options o2 WHERE o2.trip_id = t.id AND o2.is_active = 1 AND o2.tier = :tier)';
            $params['tier'] = $filters['tier'];
        }

        if ($filters['people'] !== '' && ctype_digit($filters['people'])) {
            $peopleCount = (int) $filters['people'];
            if ($peopleCount > 0) {
                $where[] = "(t.price_status = 'needs_review' OR EXISTS (
                    SELECT 1 FROM trip_options op WHERE op.trip_id = t.id AND op.is_active = 1
                      AND (op.max_people IS NULL OR op.max_people >= :people)
                ))";
                $params['people'] = $peopleCount;
            }
        }

        $sql = 'SELECT t.id, t.slug, t.category_id, t.price_status, t.cancellation,
                       t.multiplier AS trip_multiplier, t.duration_text_en, t.duration_text_ar,
                       t.is_daily, t.is_featured, t.sort_order,
                       c.slug AS category_slug, c.name_en AS category_name_en, c.name_ar AS category_name_ar,
                       tt.name, tt.summary
                FROM trips t
                INNER JOIN categories c ON c.id = t.category_id AND c.is_active = 1
                INNER JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :locale
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY t.is_featured DESC, t.sort_order ASC, t.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            return [
                'items' => [],
                'total' => 0,
                'page' => 1,
                'per_page' => $safePerPage,
                'total_pages' => 1,
                'filters' => $filters,
            ];
        }

        // Batch-load active options for matched trips so price filtering & sorting
        // strictly use PriceService::computeSalePrice (single source of truth).
        $tripIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $optionsByTrip = $this->fetchRawOptionsByTrip($tripIds);

        $currency = $filters['currency'];
        $audience = $filters['audience'];
        $tier = $filters['tier'];
        $minPrice = $filters['min_price'] !== '' ? (float) $filters['min_price'] : null;
        $maxPrice = $filters['max_price'] !== '' ? (float) $filters['max_price'] : null;
        $hasPriceBound = $currency !== '' && ($minPrice !== null || $maxPrice !== null);

        $matched = [];
        foreach ($rows as $row) {
            $tripId = (int) $row['id'];
            $isReady = (string) $row['price_status'] === 'ready';
            $tripMult = $row['trip_multiplier'] !== null ? (float) $row['trip_multiplier'] : null;
            $rawOpts = $isReady ? ($optionsByTrip[$tripId] ?? []) : [];

            // Compute sale prices strictly for filtering/sorting internally.
            $sortPrice = null;
            $passesPriceFilter = true;

            if ($hasPriceBound || ($currency !== '' && ($filters['sort'] === 'price_asc' || $filters['sort'] === 'price_desc'))) {
                if (!$isReady) {
                    $passesPriceFilter = !$hasPriceBound;
                } else {
                    $matchingPrices = [];
                    foreach ($rawOpts as $opt) {
                        if (strtoupper((string) $opt['currency']) !== $currency) {
                            continue;
                        }
                        if ($audience !== '' && (string) $opt['audience'] !== 'all' && (string) $opt['audience'] !== $audience) {
                            continue;
                        }
                        if ($tier !== '' && (string) $opt['tier'] !== $tier) {
                            continue;
                        }

                        $sale = $this->priceService->computeOptionSalePrice($opt, $tripMult);
                        if ($minPrice !== null && $sale < $minPrice) {
                            continue;
                        }
                        if ($maxPrice !== null && $sale > $maxPrice) {
                            continue;
                        }
                        $matchingPrices[] = $sale;
                    }

                    if ($matchingPrices !== []) {
                        $sortPrice = min($matchingPrices);
                    } elseif ($hasPriceBound) {
                        $passesPriceFilter = false;
                    }
                }
            } elseif ($currency !== '' && $isReady) {
                // Currency selected without min/max: require trip to offer at least one price in that currency.
                $foundCurrency = false;
                foreach ($rawOpts as $opt) {
                    if (strtoupper((string) $opt['currency']) !== $currency) {
                        continue;
                    }
                    if ($audience !== '' && (string) $opt['audience'] !== 'all' && (string) $opt['audience'] !== $audience) {
                        continue;
                    }
                    $foundCurrency = true;
                    break;
                }
                if (!$foundCurrency) {
                    $passesPriceFilter = false;
                }
            } elseif ($currency !== '' && !$isReady) {
                $passesPriceFilter = false;
            }

            if (!$passesPriceFilter) {
                continue;
            }

            $row['_sort_price'] = $sortPrice;
            $matched[] = $row;
        }

        // Apply sort.
        $sort = $filters['sort'];
        if ($sort === 'name') {
            usort($matched, static function (array $a, array $b): int {
                return strcmp((string) $a['name'], (string) $b['name']);
            });
        } elseif (($sort === 'price_asc' || $sort === 'price_desc') && $currency !== '') {
            $asc = $sort === 'price_asc';
            usort($matched, static function (array $a, array $b) use ($asc): int {
                $pa = $a['_sort_price'];
                $pb = $b['_sort_price'];
                if ($pa === null && $pb === null) {
                    return ((int) $a['sort_order']) <=> ((int) $b['sort_order']);
                }
                if ($pa === null) {
                    return 1;
                }
                if ($pb === null) {
                    return -1;
                }
                $cmp = $asc ? ($pa <=> $pb) : ($pb <=> $pa);
                return $cmp !== 0 ? $cmp : (((int) $a['sort_order']) <=> ((int) $b['sort_order']));
            });
        } else {
            // Recommended: featured first, then sort_order.
            usort($matched, static function (array $a, array $b): int {
                $featCmp = ((int) $b['is_featured']) <=> ((int) $a['is_featured']);
                if ($featCmp !== 0) {
                    return $featCmp;
                }
                $ordCmp = ((int) $a['sort_order']) <=> ((int) $b['sort_order']);
                return $ordCmp !== 0 ? $ordCmp : (((int) $a['id']) <=> ((int) $b['id']));
            });
        }

        $total = count($matched);
        $totalPages = max(1, (int) ceil($total / $safePerPage));
        $safePage = min($safePage, $totalPages);
        $offset = ($safePage - 1) * $safePerPage;
        $pageRows = array_slice($matched, $offset, $safePerPage);

        $pageTripIds = array_map(static fn (array $r): int => (int) $r['id'], $pageRows);
        $pageOptions = [];
        foreach ($pageTripIds as $pid) {
            if (isset($optionsByTrip[$pid])) {
                $pageOptions[$pid] = $optionsByTrip[$pid];
            }
        }

        $items = $this->hydrateTripCards($pageRows, $loc, $pageOptions, $audience !== '' ? $audience : null);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $safePage,
            'per_page' => $safePerPage,
            'total_pages' => $totalPages,
            'filters' => $filters,
        ];
    }

    /**
     * Loads full public detail DTO for one trip by slug.
     *
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug, string $locale): ?array
    {
        $loc = self::normalizeLocale($locale);
        $isAr = $loc === 'ar';

        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.slug, t.category_id, t.price_status, t.child_mode, t.cancellation,
                    t.multiplier AS trip_multiplier, t.requires_advance_days, t.quote_weekdays,
                    t.asks_child_diving, t.asks_child_riding,
                    t.duration_text_en, t.duration_text_ar,
                    t.is_daily, t.is_featured,
                    c.slug AS category_slug, c.name_en AS category_name_en, c.name_ar AS category_name_ar,
                    tt.name, tt.summary, tt.description,
                    tt.program_json, tt.not_included_json, tt.customer_notes_json
             FROM trips t
             INNER JOIN categories c ON c.id = t.category_id AND c.is_active = 1
             INNER JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :locale
             WHERE t.slug = :slug AND t.is_active = 1 AND t.archived_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([
            'slug' => trim($slug),
            'locale' => $loc,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        $tripId = (int) $row['id'];
        $isReady = (string) $row['price_status'] === 'ready';
        $tripMult = $row['trip_multiplier'] !== null ? (float) $row['trip_multiplier'] : null;

        // Images
        $imgStmt = $this->pdo->prepare(
            'SELECT file_path, alt_en, alt_ar, is_cover
             FROM trip_images
             WHERE trip_id = :trip_id
             ORDER BY is_cover DESC, sort_order ASC, id ASC'
        );
        $imgStmt->execute(['trip_id' => $tripId]);
        $images = [];
        foreach ($imgStmt->fetchAll(PDO::FETCH_ASSOC) as $img) {
            $images[] = [
                'file_path' => (string) $img['file_path'],
                'alt' => $isAr
                    ? (string) ($img['alt_ar'] ?? $img['alt_en'] ?? $row['name'])
                    : (string) ($img['alt_en'] ?? $img['alt_ar'] ?? $row['name']),
                'is_cover' => (int) $img['is_cover'] === 1,
            ];
        }

        // Days
        $dayStmt = $this->pdo->prepare('SELECT weekday FROM trip_days WHERE trip_id = :trip_id');
        $dayStmt->execute(['trip_id' => $tripId]);
        $weekdays = self::sortWeekdays($dayStmt->fetchAll(PDO::FETCH_COLUMN));

        // Slots
        $slotStmt = $this->pdo->prepare(
            'SELECT slot_code, label_en, label_ar
             FROM trip_slots
             WHERE trip_id = :trip_id AND is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $slotStmt->execute(['trip_id' => $tripId]);
        $slots = [];
        foreach ($slotStmt->fetchAll(PDO::FETCH_ASSOC) as $slot) {
            $slots[] = [
                'code' => (string) $slot['slot_code'],
                'label' => $isAr ? (string) $slot['label_ar'] : (string) $slot['label_en'],
            ];
        }

        // Options (strictly empty when needs_review)
        $options = [];
        $tiers = [];
        $hasSplitAudience = false;
        if ($isReady) {
            $rawOpts = $this->fetchRawOptionsByTrip([$tripId])[$tripId] ?? [];
            foreach ($rawOpts as $opt) {
                $tier = (string) $opt['tier'];
                $audience = (string) $opt['audience'];
                if ($audience !== 'all') {
                    $hasSplitAudience = true;
                }
                if (!in_array($tier, $tiers, true)) {
                    $tiers[] = $tier;
                }
                $options[] = [
                    'id' => (int) $opt['id'],
                    'tier' => $tier,
                    'audience' => $audience,
                    'transfer' => (string) $opt['transfer'],
                    'unit' => (string) $opt['unit'],
                    'currency' => strtoupper((string) $opt['currency']),
                    'sale_price' => $this->priceService->computeOptionSalePrice($opt, $tripMult),
                    'max_people' => $opt['max_people'] !== null ? (int) $opt['max_people'] : null,
                    'condition_code' => $opt['condition_code'] !== null ? (string) $opt['condition_code'] : null,
                ];
            }
            $tiers = self::sortTiers($tiers);
        }

        // Extras (strictly empty when needs_review)
        $extras = [];
        if ($isReady) {
            $extraStmt = $this->pdo->prepare(
                'SELECT id, name_en, name_ar, audience, currency,
                        net_price, multiplier, manual_sale_price, min_sale
                 FROM trip_extras
                 WHERE trip_id = :trip_id AND is_active = 1
                 ORDER BY sort_order ASC, id ASC'
            );
            $extraStmt->execute(['trip_id' => $tripId]);
            foreach ($extraStmt->fetchAll(PDO::FETCH_ASSOC) as $ex) {
                $extras[] = [
                    'id' => (int) $ex['id'],
                    'name' => $isAr ? (string) $ex['name_ar'] : (string) $ex['name_en'],
                    'audience' => (string) $ex['audience'],
                    'currency' => strtoupper((string) $ex['currency']),
                    'sale_price' => $this->priceService->computeOptionSalePrice($ex, $tripMult),
                ];
            }
        }

        // Child rules (strip any fixed price when trip is needs_review)
        $childStmt = $this->pdo->prepare(
            'SELECT age_from, age_to, percent, fixed_currency, fixed_net_price, multiplier, manual_sale_price
             FROM child_rules
             WHERE trip_id = :trip_id
             ORDER BY age_from ASC, sort_order ASC, id ASC'
        );
        $childStmt->execute(['trip_id' => $tripId]);
        $childRules = [];
        foreach ($childStmt->fetchAll(PDO::FETCH_ASSOC) as $cr) {
            $fixedSale = $isReady ? $this->priceService->computeChildFixedSalePrice($cr, $tripMult) : null;
            $childRules[] = [
                'age_from' => (float) $cr['age_from'],
                'age_to' => (float) $cr['age_to'],
                'percent' => $cr['percent'] !== null ? (float) $cr['percent'] : null,
                'fixed_currency' => ($isReady && $fixedSale !== null && $cr['fixed_currency'] !== null)
                    ? strtoupper((string) $cr['fixed_currency'])
                    : null,
                'fixed_sale_price' => $fixedSale,
            ];
        }

        // Transfer zone rules
        $zoneStmt = $this->pdo->prepare(
            'SELECT tz.slug AS zone_slug, tz.name_en, tz.name_ar, r.rule_type, r.note_en, r.note_ar
             FROM trip_zone_rules r
             INNER JOIN transfer_zones tz ON tz.id = r.zone_id AND tz.is_active = 1
             WHERE r.trip_id = :trip_id
             ORDER BY tz.sort_order ASC, tz.id ASC'
        );
        $zoneStmt->execute(['trip_id' => $tripId]);
        $zoneRules = [];
        foreach ($zoneStmt->fetchAll(PDO::FETCH_ASSOC) as $zr) {
            $zoneRules[] = [
                'zone_slug' => (string) $zr['zone_slug'],
                'zone_name' => $isAr ? (string) $zr['name_ar'] : (string) $zr['name_en'],
                'rule_type' => (string) $zr['rule_type'],
                'note' => $isAr ? (string) ($zr['note_ar'] ?? '') : (string) ($zr['note_en'] ?? ''),
            ];
        }

        $quoteWeekdays = self::decodeStringList($row['quote_weekdays'] ?? null);
        $fromPrices = $isReady ? $this->priceService->buildFromPrices($options) : [];

        // Explicit public allow-list DTO.
        return [
            'id' => $tripId,
            'slug' => (string) $row['slug'],
            'category_id' => (int) $row['category_id'],
            'category_slug' => (string) $row['category_slug'],
            'category_name' => $isAr ? (string) $row['category_name_ar'] : (string) $row['category_name_en'],
            'name' => (string) $row['name'],
            'summary' => (string) $row['summary'],
            'description' => (string) $row['description'],
            'program' => self::decodeStringList($row['program_json'] ?? null),
            'not_included' => self::decodeStringList($row['not_included_json'] ?? null),
            'customer_notes' => self::decodeStringList($row['customer_notes_json'] ?? null),
            'duration' => self::pickLocalizedNullable($isAr, $row['duration_text_en'] ?? null, $row['duration_text_ar'] ?? null),
            'price_status' => (string) $row['price_status'],
            'child_mode' => (string) $row['child_mode'],
            'cancellation' => (string) $row['cancellation'],
            'requires_advance_days' => (int) $row['requires_advance_days'],
            'quote_weekdays' => $quoteWeekdays,
            'asks_child_diving' => (int) $row['asks_child_diving'] === 1,
            'asks_child_riding' => (int) $row['asks_child_riding'] === 1,
            'is_daily' => (int) $row['is_daily'] === 1,
            'is_featured' => (int) $row['is_featured'] === 1,
            'weekdays' => $weekdays,
            'slots' => $slots,
            'cover_image' => $images[0] ?? null,
            'images' => $images,
            'tiers' => $tiers,
            'audience_scope' => $hasSplitAudience ? 'split' : 'all',
            'from_prices' => $fromPrices,
            'options' => $options,
            'extras' => $extras,
            'child_rules' => $childRules,
            'zone_rules' => $zoneRules,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSimilar(int $tripId, int $categoryId, string $locale, int $limit = 3): array
    {
        $loc = self::normalizeLocale($locale);
        $safeLimit = max(1, min(6, $limit));

        $sql = 'SELECT t.id, t.slug, t.category_id, t.price_status, t.cancellation,
                       t.multiplier AS trip_multiplier, t.duration_text_en, t.duration_text_ar,
                       t.is_daily, t.is_featured, t.sort_order,
                       c.slug AS category_slug, c.name_en AS category_name_en, c.name_ar AS category_name_ar,
                       tt.name, tt.summary
                FROM trips t
                INNER JOIN categories c ON c.id = t.category_id AND c.is_active = 1
                INNER JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :locale
                WHERE t.category_id = :category_id
                  AND t.id <> :trip_id
                  AND t.is_active = 1
                  AND t.archived_at IS NULL
                ORDER BY t.is_featured DESC, t.sort_order ASC, t.id ASC
                LIMIT ' . $safeLimit;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'locale' => $loc,
            'category_id' => $categoryId,
            'trip_id' => $tripId,
        ]);

        return $this->hydrateTripCards($stmt->fetchAll(PDO::FETCH_ASSOC), $loc);
    }

    /**
     * @return list<string>
     */
    public function availableTiers(): array
    {
        $rows = $this->pdo
            ->query(
                "SELECT DISTINCT o.tier
                 FROM trip_options o
                 INNER JOIN trips t ON t.id = o.trip_id
                 WHERE o.is_active = 1 AND t.is_active = 1 AND t.archived_at IS NULL AND t.price_status = 'ready'"
            )
            ->fetchAll(PDO::FETCH_COLUMN);

        $tiers = [];
        foreach ($rows as $tier) {
            if (is_string($tier) && $tier !== '') {
                $tiers[] = $tier;
            }
        }

        return self::sortTiers($tiers);
    }

    /**
     * @return list<string>
     */
    public function availableCurrencies(): array
    {
        $rows = $this->pdo
            ->query(
                "SELECT DISTINCT o.currency
                 FROM trip_options o
                 INNER JOIN trips t ON t.id = o.trip_id
                 WHERE o.is_active = 1 AND t.is_active = 1 AND t.archived_at IS NULL AND t.price_status = 'ready'"
            )
            ->fetchAll(PDO::FETCH_COLUMN);

        $currencies = [];
        foreach ($rows as $curr) {
            if (is_string($curr) && $curr !== '') {
                $currencies[] = strtoupper($curr);
            }
        }

        usort($currencies, static function (string $a, string $b): int {
            $cmp = (self::CURRENCY_ORDER[$a] ?? 9) <=> (self::CURRENCY_ORDER[$b] ?? 9);
            return $cmp !== 0 ? $cmp : strcmp($a, $b);
        });

        return $currencies;
    }

    /**
     * @return list<array{author_name: string, author_country: string, content: string, rating: ?int, trip_name: string, trip_slug: string}>
     */
    public function getApprovedTestimonials(string $locale, int $limit = 6): array
    {
        $loc = self::normalizeLocale($locale);
        $safeLimit = max(1, min(12, $limit));

        $stmt = $this->pdo->prepare(
            'SELECT tm.author_name, tm.author_country, tm.content, tm.rating,
                    t.slug AS trip_slug, tt.name AS trip_name
             FROM testimonials tm
             LEFT JOIN trips t ON t.id = tm.trip_id AND t.is_active = 1 AND t.archived_at IS NULL
             LEFT JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :trip_locale
             WHERE tm.is_approved = 1 AND tm.locale = :locale
             ORDER BY tm.created_at DESC, tm.id DESC
             LIMIT ' . $safeLimit
        );
        $stmt->execute([
            'trip_locale' => $loc,
            'locale' => $loc,
        ]);

        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items[] = [
                'author_name' => (string) $row['author_name'],
                'author_country' => (string) ($row['author_country'] ?? ''),
                'content' => (string) $row['content'],
                'rating' => $row['rating'] !== null ? (int) $row['rating'] : null,
                'trip_name' => (string) ($row['trip_name'] ?? ''),
                'trip_slug' => (string) ($row['trip_slug'] ?? ''),
            ];
        }

        return $items;
    }

    /**
     * @return list<array{file_path: string, caption: string, trip_name: string, trip_slug: string}>
     */
    public function getApprovedCustomerPhotos(string $locale, int $limit = 6): array
    {
        $loc = self::normalizeLocale($locale);
        $isAr = $loc === 'ar';
        $safeLimit = max(1, min(12, $limit));

        $stmt = $this->pdo->prepare(
            'SELECT cp.file_path, cp.caption_en, cp.caption_ar,
                    t.slug AS trip_slug, tt.name AS trip_name
             FROM customer_photos cp
             LEFT JOIN trips t ON t.id = cp.trip_id AND t.is_active = 1 AND t.archived_at IS NULL
             LEFT JOIN trip_translations tt ON tt.trip_id = t.id AND tt.locale = :trip_locale
             WHERE cp.is_approved = 1
             ORDER BY cp.sort_order ASC, cp.id DESC
             LIMIT ' . $safeLimit
        );
        $stmt->execute(['trip_locale' => $loc]);

        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items[] = [
                'file_path' => (string) $row['file_path'],
                'caption' => $isAr
                    ? (string) ($row['caption_ar'] ?? $row['caption_en'] ?? '')
                    : (string) ($row['caption_en'] ?? $row['caption_ar'] ?? ''),
                'trip_name' => (string) ($row['trip_name'] ?? ''),
                'trip_slug' => (string) ($row['trip_slug'] ?? ''),
            ];
        }

        return $items;
    }

    /**
     * @param list<array<string, mixed>> $tripRows
     * @param array<int, list<array<string, mixed>>>|null $preloadedOptions
     * @return list<array<string, mixed>>
     */
    private function hydrateTripCards(
        array $tripRows,
        string $locale,
        ?array $preloadedOptions = null,
        ?string $audienceFilter = null
    ): array {
        if ($tripRows === []) {
            return [];
        }

        $isAr = $locale === 'ar';
        $tripIds = array_map(static fn (array $r): int => (int) $r['id'], $tripRows);

        $imagesByTrip = $this->fetchCoverImagesByTrip($tripIds, $isAr);
        $daysByTrip = $this->fetchWeekdaysByTrip($tripIds);
        $optionsByTrip = $preloadedOptions ?? $this->fetchRawOptionsByTrip($tripIds);

        $cards = [];
        foreach ($tripRows as $row) {
            $tripId = (int) $row['id'];
            $isReady = (string) $row['price_status'] === 'ready';
            $tripMult = $row['trip_multiplier'] !== null ? (float) $row['trip_multiplier'] : null;

            $publicOpts = [];
            $tiers = [];
            $hasSplit = false;
            $hasSingle = false;
            $hasGroup = false;

            if ($isReady) {
                foreach ($optionsByTrip[$tripId] ?? [] as $opt) {
                    $aud = (string) $opt['audience'];
                    $tier = (string) $opt['tier'];
                    $unit = (string) $opt['unit'];
                    $cond = $opt['condition_code'] !== null ? (string) $opt['condition_code'] : null;

                    if ($aud !== 'all') {
                        $hasSplit = true;
                    }
                    if ($cond === 'single_traveler') {
                        $hasSingle = true;
                    }
                    if ($unit === 'group') {
                        $hasGroup = true;
                    }
                    if (!in_array($tier, $tiers, true)) {
                        $tiers[] = $tier;
                    }

                    $publicOpts[] = [
                        'audience' => $aud,
                        'currency' => strtoupper((string) $opt['currency']),
                        'sale_price' => $this->priceService->computeOptionSalePrice($opt, $tripMult),
                        'unit' => $unit,
                    ];
                }
                $tiers = self::sortTiers($tiers);
            }

            $fromPrices = $isReady ? $this->priceService->buildFromPrices($publicOpts) : [];
            if ($audienceFilter !== null && $fromPrices !== []) {
                $fromPrices = $this->priceService->filterFromPricesForAudience($fromPrices, $audienceFilter);
            }

            $cover = $imagesByTrip[$tripId] ?? null;

            // Explicit public allow-list card DTO.
            $cards[] = [
                'id' => $tripId,
                'slug' => (string) $row['slug'],
                'category_id' => (int) $row['category_id'],
                'category_slug' => (string) $row['category_slug'],
                'category_name' => $isAr ? (string) $row['category_name_ar'] : (string) $row['category_name_en'],
                'name' => (string) $row['name'],
                'summary' => (string) $row['summary'],
                'duration' => self::pickLocalizedNullable($isAr, $row['duration_text_en'] ?? null, $row['duration_text_ar'] ?? null),
                'price_status' => (string) $row['price_status'],
                'cancellation' => (string) $row['cancellation'],
                'is_daily' => (int) $row['is_daily'] === 1,
                'is_featured' => (int) $row['is_featured'] === 1,
                'weekdays' => $daysByTrip[$tripId] ?? [],
                'tiers' => $tiers,
                'cover_image' => $cover !== null ? [
                    'file_path' => $cover['file_path'],
                    'alt' => $cover['alt'] !== '' ? $cover['alt'] : (string) $row['name'],
                ] : null,
                'from_prices' => $fromPrices,
                'audience_scope' => $hasSplit ? 'split' : 'all',
                'has_single_traveler' => $hasSingle,
                'has_group_option' => $hasGroup,
            ];
        }

        return $cards;
    }

    /**
     * Internal only — NEVER return these raw rows from any public method.
     *
     * @param list<int> $tripIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function fetchRawOptionsByTrip(array $tripIds): array
    {
        if ($tripIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($tripIds), '?'));
        $sql = "SELECT id, trip_id, tier, audience, transfer, unit, currency,
                       net_price, multiplier, manual_sale_price, min_sale,
                       max_people, condition_code, sort_order
                FROM trip_options
                WHERE trip_id IN ({$placeholders}) AND is_active = 1
                ORDER BY sort_order ASC, id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($tripIds));

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int) $row['trip_id']][] = $row;
        }

        return $grouped;
    }

    /**
     * @param list<int> $tripIds
     * @return array<int, array{file_path: string, alt: string}>
     */
    private function fetchCoverImagesByTrip(array $tripIds, bool $isAr): array
    {
        if ($tripIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($tripIds), '?'));
        $sql = "SELECT trip_id, file_path, alt_en, alt_ar
                FROM trip_images
                WHERE trip_id IN ({$placeholders})
                ORDER BY is_cover DESC, sort_order ASC, id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($tripIds));

        $covers = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tid = (int) $row['trip_id'];
            if (isset($covers[$tid])) {
                continue;
            }
            $covers[$tid] = [
                'file_path' => (string) $row['file_path'],
                'alt' => $isAr
                    ? (string) ($row['alt_ar'] ?? $row['alt_en'] ?? '')
                    : (string) ($row['alt_en'] ?? $row['alt_ar'] ?? ''),
            ];
        }

        return $covers;
    }

    /**
     * @param list<int> $tripIds
     * @return array<int, list<string>>
     */
    private function fetchWeekdaysByTrip(array $tripIds): array
    {
        if ($tripIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($tripIds), '?'));
        $sql = "SELECT trip_id, weekday FROM trip_days WHERE trip_id IN ({$placeholders})";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($tripIds));

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int) $row['trip_id']][] = (string) $row['weekday'];
        }

        foreach ($grouped as $tid => $days) {
            $grouped[$tid] = self::sortWeekdays($days);
        }

        return $grouped;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array{
     *   category: string,
     *   tier: string,
     *   weekday: string,
     *   date: string,
     *   audience: string,
     *   currency: string,
     *   min_price: string,
     *   max_price: string,
     *   q: string,
     *   sort: string,
     *   people: string
     * }
     */
    private function normalizeFilters(array $raw): array
    {
        $category = is_string($raw['category'] ?? null) ? trim($raw['category']) : '';
        if ($category !== '' && preg_match('/^[a-z0-9-]+$/', $category) !== 1) {
            $category = '';
        }

        $tier = is_string($raw['tier'] ?? null) ? strtolower(trim($raw['tier'])) : '';
        if (!in_array($tier, self::VALID_TIERS, true)) {
            $tier = '';
        }

        $date = is_string($raw['date'] ?? null) ? trim($raw['date']) : '';
        $dateWeekday = '';
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($dt !== false && $dt->format('Y-m-d') === $date) {
                $dateWeekday = strtolower($dt->format('D'));
            } else {
                $date = '';
            }
        } else {
            $date = '';
        }

        $weekday = is_string($raw['weekday'] ?? null) ? strtolower(trim($raw['weekday'])) : '';
        if (!in_array($weekday, self::VALID_WEEKDAYS, true)) {
            $weekday = '';
        }
        if ($dateWeekday !== '' && in_array($dateWeekday, self::VALID_WEEKDAYS, true)) {
            $weekday = $dateWeekday;
        }

        $audience = is_string($raw['audience'] ?? null) ? strtolower(trim($raw['audience'])) : '';
        if (!in_array($audience, self::VALID_AUDIENCES, true)) {
            $audience = '';
        }

        $currency = is_string($raw['currency'] ?? null) ? strtoupper(trim($raw['currency'])) : '';
        if (!in_array($currency, self::VALID_CURRENCIES, true)) {
            $currency = '';
        }

        $minPrice = '';
        $maxPrice = '';
        if ($currency !== '') {
            if (isset($raw['min_price']) && is_scalar($raw['min_price'])) {
                $trimmed = trim((string) $raw['min_price']);
                if ($trimmed !== '' && is_numeric($trimmed) && (float) $trimmed >= 0) {
                    $minPrice = $trimmed;
                }
            }
            if (isset($raw['max_price']) && is_scalar($raw['max_price'])) {
                $trimmed = trim((string) $raw['max_price']);
                if ($trimmed !== '' && is_numeric($trimmed) && (float) $trimmed >= 0) {
                    $maxPrice = $trimmed;
                }
            }
            if ($minPrice !== '' && $maxPrice !== '' && (float) $minPrice > (float) $maxPrice) {
                [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
            }
        }

        $q = is_string($raw['q'] ?? null) ? trim(mb_substr($raw['q'], 0, 120)) : '';

        $sort = is_string($raw['sort'] ?? null) ? strtolower(trim($raw['sort'])) : 'recommended';
        if (!in_array($sort, self::VALID_SORTS, true)) {
            $sort = 'recommended';
        }
        if (($sort === 'price_asc' || $sort === 'price_desc') && $currency === '') {
            $sort = 'recommended';
        }

        $people = '';
        if (isset($raw['people']) && is_scalar($raw['people'])) {
            $p = trim((string) $raw['people']);
            if ($p !== '' && ctype_digit($p) && (int) $p >= 1 && (int) $p <= 100) {
                $people = (string) ((int) $p);
            }
        }

        return [
            'category' => $category,
            'tier' => $tier,
            'weekday' => $weekday,
            'date' => $date,
            'audience' => $audience,
            'currency' => $currency,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'q' => $q,
            'sort' => $sort,
            'people' => $people,
        ];
    }

    private static function normalizeLocale(string $locale): string
    {
        return $locale === 'ar' ? 'ar' : 'en';
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private static function pickLocalizedNullable(bool $isAr, mixed $en, mixed $ar): ?string
    {
        $val = $isAr ? $ar : $en;
        if (!is_string($val)) {
            return null;
        }
        $trimmed = trim($val);
        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param list<mixed> $rawDays
     * @return list<string>
     */
    private static function sortWeekdays(array $rawDays): array
    {
        $days = [];
        foreach ($rawDays as $d) {
            if (is_string($d) && in_array($d, self::VALID_WEEKDAYS, true) && !in_array($d, $days, true)) {
                $days[] = $d;
            }
        }
        usort($days, static fn (string $a, string $b): int => array_search($a, self::VALID_WEEKDAYS, true) <=> array_search($b, self::VALID_WEEKDAYS, true));
        return $days;
    }

    /**
     * @param list<string> $tiers
     * @return list<string>
     */
    private static function sortTiers(array $tiers): array
    {
        usort($tiers, static function (string $a, string $b): int {
            $cmp = (self::TIER_ORDER[$a] ?? 99) <=> (self::TIER_ORDER[$b] ?? 99);
            return $cmp !== 0 ? $cmp : strcmp($a, $b);
        });
        return $tiers;
    }

    /**
     * @return list<string>
     */
    private static function decodeStringList(mixed $json): array
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $result = [];
        foreach ($decoded as $item) {
            if (is_string($item) && trim($item) !== '') {
                $result[] = trim($item);
            }
        }
        return $result;
    }
}
