<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** A trip's content, prices, schedule and photos. Packages, extras, child prices and slots use RecordController. */
final class TripsController extends Controller
{
    private const MAX_IMAGES = 12;
    private const CHILD_MODES = [
        'rules' => 'حسب أسعار الأطفال في صفحة الأسعار', 'not_allowed' => 'غير مسموح للأطفال',
        'adults_only' => 'للكبار فقط', 'manual' => 'يُؤكد مع الفريق',
    ];

    public function index(Request $request): Response
    {
        $filters = [
            'q' => self::filter($request, 'q'),
            'category' => self::filter($request, 'category', 9),
            'state' => self::filter($request, 'state', 20),
        ];
        $states = [
            'live' => 't.archived_at IS NULL AND t.is_active = 1',
            'hidden' => 't.archived_at IS NULL AND t.is_active = 0',
            'review' => "t.archived_at IS NULL AND t.price_status = 'needs_review'",
            'archived' => 't.archived_at IS NOT NULL',
        ];
        $where = [$states[$filters['state']] ?? 't.archived_at IS NULL'];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(tr.name LIKE ? OR en.name LIKE ? OR t.slug LIKE ?)';
            array_push($params, ...array_fill(0, 3, self::like($filters['q'])));
        }
        if (ctype_digit($filters['category'])) {
            $where[] = 't.category_id = ?';
            $params[] = (int) $filters['category'];
        }
        $list = $this->paginate(
            $request,
            "t.id, t.slug, t.is_active, t.price_status, t.archived_at, tr.name, c.name_ar AS category,
             (SELECT COUNT(*) FROM trip_images i WHERE i.trip_id = t.id) AS images",
            "FROM trips t
             INNER JOIN trip_translations tr ON tr.trip_id = t.id AND tr.locale = 'ar'
             INNER JOIN trip_translations en ON en.trip_id = t.id AND en.locale = 'en'
             INNER JOIN categories c ON c.id = t.category_id
             WHERE " . implode(' AND ', $where),
            $params,
            't.sort_order, t.id'
        );

        return $this->panel->page('trips', 'الرحلات', $list + ['filters' => $filters, 'categories' => $this->categories()]);
    }

    /** @param array<string, string> $errors */
    public function form(Request $request, array $params, array $errors = []): Response
    {
        $trip = isset($params['id']) ? $this->trip($params) : [];
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $fields = $this->fields($trip === []);

        return $this->panel->page('trip-form', $trip['name'] ?? 'رحلة جديدة', [
            'trip' => $trip,
            'tab' => 'content',
            'fields' => $fields,
            'values' => Fields::display($fields, $trip !== [] ? $this->content($trip) : [], $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
        ], $errors !== [] ? 422 : 200);
    }

    public function save(Request $request, array $params): Response
    {
        $trip = isset($params['id']) ? $this->trip($params) : null;
        if (isset($params['id']) && $trip === null) {
            return $this->panel->notFound();
        }
        [$values, $errors] = Fields::read($this->fields($trip === null), $request->postAll());
        if ($trip === null && !isset($errors['slug']) && $this->db->row('SELECT id FROM trips WHERE slug = ?', [$values['slug']]) !== null) {
            $errors['slug'] = 'يوجد رحلة أخرى بهذا الرابط.';
        }
        if ($errors !== []) {
            return $this->form($request, $params, $errors);
        }

        $id = $this->db->transaction(function () use ($trip, $values): int {
            $texts = ['ar' => [], 'en' => []];
            $own = [];
            foreach ($values as $name => $value) {
                if (preg_match('/^(name|summary|description|program_json|not_included_json|customer_notes_json)_(ar|en)$/', $name, $match) === 1) {
                    $texts[$match[2]][$match[1]] = $value;
                } else {
                    $own[$name] = $value;
                }
            }
            $own += ['admin_edited' => 1, 'admin_edited_at' => date('Y-m-d H:i:s'), 'admin_edited_by' => $this->userId()];
            if ($trip === null) {
                // A new trip stays by quote until its prices are entered and approved.
                $id = $this->db->insert('trips', $own + ['price_status' => 'needs_review', 'is_daily' => 1, 'images_seeded_at' => date('Y-m-d H:i:s')]);
            } else {
                $id = (int) $trip['id'];
                $this->db->update('trips', $id, $own);
            }
            foreach ($texts as $locale => $columns) {
                $columns += ['admin_edited' => 1];
                $rowId = $this->db->value('SELECT id FROM trip_translations WHERE trip_id = ? AND locale = ?', [$id, $locale]);
                $rowId === null
                    ? $this->db->insert('trip_translations', $columns + ['trip_id' => $id, 'locale' => $locale])
                    : $this->db->update('trip_translations', (int) $rowId, $columns);
            }
            $this->panel->audit($trip === null ? 'trip_created' : 'trip_updated', 'trips', $id);

            return $id;
        });

        return $trip === null
            ? $this->panel->redirect("trips/{$id}/prices", 'تمت إضافة الرحلة. أضف الباقات والأسعار ثم اعتمد السعر.')
            : $this->panel->redirect("trips/{$id}", 'تم حفظ الرحلة.');
    }

    public function archive(Request $request, array $params): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $isArchived = $trip['archived_at'] !== null;
        $this->db->update('trips', (int) $trip['id'], ['archived_at' => $isArchived ? null : date('Y-m-d H:i:s'), 'admin_edited' => 1]);
        $this->panel->audit($isArchived ? 'trip_restored' : 'trip_archived', 'trips', (int) $trip['id']);

        return $this->panel->redirect(
            'trips/' . $trip['id'],
            $isArchived ? 'عادت الرحلة إلى القائمة.' : 'تمت أرشفة الرحلة ولم تعد تظهر للعملاء. حجوزاتها القديمة محفوظة.'
        );
    }

    /** @param array<string, string> $errors */
    public function prices(Request $request, array $params, array $errors = []): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $resources = new Resources($this->db, $this->rules());
        $tables = [];
        foreach (['options', 'extras', 'child-rules'] as $name) {
            $tables[] = $resources->get($name) + ['rows' => $this->children($resources->get($name), (int) $trip['id'])];
        }

        return $this->panel->page('trip-prices', $trip['name'], [
            'trip' => $trip,
            'tab' => 'prices',
            'tables' => $tables,
            'fields' => self::pricingFields(),
            'values' => Fields::display(self::pricingFields(), $trip, $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
            'siteMultiplier' => $this->panel->prices->globalMultiplier(),
        ], $errors !== [] ? 422 : 200);
    }

    public function savePricing(Request $request, array $params): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $id = (int) $trip['id'];
        [$values, $errors] = Fields::read(self::pricingFields(), $request->postAll());
        if ($errors === []) {
            $blocked = $this->rules()->blockedByMultiplier((float) ($values['multiplier'] ?? $this->panel->prices->globalMultiplier()), $id);
            if ($blocked !== []) {
                $errors['multiplier'] = 'هذا المُضاعف يجعل البيع أقل من الحد الأدنى: ' . implode('، ', $blocked);
            }
        }
        if ($errors !== []) {
            return $this->prices($request, $params, $errors);
        }
        $this->db->transaction(function () use ($id, $trip, $values): void {
            $this->db->update('trips', $id, $values + ['admin_edited' => 1]);
            $this->rules()->record('trip', $id, $trip, $values, $this->userId());
            $this->panel->audit('trip_pricing_updated', 'trips', $id);
        });

        return $this->panel->redirect("trips/{$id}/prices", 'تم حفظ إعدادات السعر.');
    }

    public function schedule(Request $request, array $params): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $slots = (new Resources($this->db, $this->rules()))->get('slots');

        return $this->panel->page('trip-schedule', $trip['name'], [
            'trip' => $trip,
            'tab' => 'schedule',
            'days' => array_column($this->db->rows('SELECT weekday FROM trip_days WHERE trip_id = ?', [$trip['id']]), 'weekday'),
            'quoteDays' => json_decode((string) ($trip['quote_weekdays'] ?? ''), true) ?: [],
            'zones' => $this->db->rows(
                "SELECT z.id, z.name_ar, COALESCE(r.rule_type, 'surcharge') AS rule_type FROM transfer_zones z
                 LEFT JOIN trip_zone_rules r ON r.zone_id = z.id AND r.trip_id = ? WHERE z.is_active = 1 ORDER BY z.sort_order, z.id",
                [$trip['id']]
            ),
            'slots' => $slots + ['rows' => $this->children($slots, (int) $trip['id'])],
        ]);
    }

    public function saveSchedule(Request $request, array $params): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $id = (int) $trip['id'];
        $isDaily = self::typed($request, 'is_daily') === '1';
        $days = $isDaily ? [] : self::weekdays($request->post('days'));
        $quoteDays = self::weekdays($request->post('quote_days'));
        $rules = $request->post('zones');
        if (!$isDaily && $days === []) {
            return $this->panel->redirect("trips/{$id}/schedule", 'لم يُحفظ: اختر «كل يوم» أو يومًا واحدًا على الأقل.', 'danger');
        }
        $this->db->transaction(function () use ($id, $request, $isDaily, $days, $quoteDays, $rules): void {
            $this->db->update('trips', $id, [
                'is_daily' => (int) $isDaily,
                'requires_advance_days' => max(0, min(60, (int) self::typed($request, 'requires_advance_days'))),
                'quote_weekdays' => $quoteDays !== [] ? json_encode($quoteDays, JSON_THROW_ON_ERROR) : null,
                'admin_edited' => 1,
            ]);
            $this->db->run('DELETE FROM trip_days WHERE trip_id = ?', [$id]);
            foreach ($days as $day) {
                $this->db->insert('trip_days', ['trip_id' => $id, 'weekday' => $day]);
            }
            foreach ($this->db->rows('SELECT id FROM transfer_zones WHERE is_active = 1') as $zone) {
                $rule = is_array($rules) ? ($rules[$zone['id']] ?? '') : '';
                if (!is_string($rule) || !isset(Labels::ZONE_RULES[$rule])) {
                    continue;
                }
                $existing = $this->db->value('SELECT id FROM trip_zone_rules WHERE trip_id = ? AND zone_id = ?', [$id, $zone['id']]);
                if ($existing !== null) {
                    $this->db->update('trip_zone_rules', (int) $existing, ['rule_type' => $rule, 'admin_edited' => 1]);
                } elseif ($rule !== 'surcharge') {
                    $this->db->insert('trip_zone_rules', ['trip_id' => $id, 'zone_id' => $zone['id'], 'rule_type' => $rule, 'admin_edited' => 1]);
                }
            }
            $this->panel->audit('trip_schedule_updated', 'trips', $id);
        });

        return $this->panel->redirect("trips/{$id}/schedule", 'تم حفظ الأيام والمناطق.');
    }

    public function images(Request $request, array $params): Response
    {
        $trip = $this->trip($params);

        return $trip === null ? $this->panel->notFound() : $this->panel->page('trip-images', $trip['name'], [
            'trip' => $trip,
            'tab' => 'images',
            'images' => $this->tripImages((int) $trip['id']),
        ]);
    }

    public function uploadImages(Request $request, array $params): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $id = (int) $trip['id'];
        $images = $this->tripImages($id);
        $next = $images === [] ? 10 : (int) max(array_column($images, 'sort_order')) + 10;
        $problems = [];
        $saved = 0;
        foreach ($request->files('photos') as $file) {
            if (count($images) + $saved >= self::MAX_IMAGES) {
                $problems[] = 'الحد الأقصى ' . self::MAX_IMAGES . ' صورة لكل رحلة.';
                break;
            }
            [$path, $error] = $this->imageStore()->save($file, 'trips');
            if ($error !== null) {
                $problems[] = $file['name'] !== '' ? $file['name'] . ': ' . $error : $error;
                continue;
            }
            $this->db->insert('trip_images', [
                'trip_id' => $id,
                'file_path' => $path,
                'is_cover' => $images === [] && $saved === 0 ? 1 : 0,
                'sort_order' => $next + $saved * 10,
            ]);
            $saved++;
        }
        if ($saved > 0) {
            $this->panel->audit('trip_images_added', 'trips', $id, ['count' => $saved]);
        }
        $notice = $saved > 0 ? "تم رفع {$saved} صورة. اكتب وصفها بالأسفل." : '';

        return $this->panel->redirect(
            "trips/{$id}/images",
            trim($notice . ' ' . implode(' ', $problems)) ?: 'اختر صورة واحدة على الأقل.',
            $problems === [] && $saved > 0 ? 'success' : ($saved > 0 ? 'warning' : 'danger')
        );
    }

    public function saveImages(Request $request, array $params): Response
    {
        $trip = $this->trip($params);
        if ($trip === null) {
            return $this->panel->notFound();
        }
        $id = (int) $trip['id'];
        $rows = $request->post('images');
        $rows = is_array($rows) ? $rows : [];
        $cover = (int) self::typed($request, 'cover');
        $removed = $this->db->transaction(function () use ($id, $rows, $cover): array {
            $removed = [];
            $kept = [];
            foreach ($this->tripImages($id) as $image) {
                $row = is_array($rows[$image['id']] ?? null) ? $rows[$image['id']] : [];
                $text = static fn (string $key): string => is_string($row[$key] ?? null) ? trim($row[$key]) : '';
                if ($text('remove') === '1') {
                    $this->db->delete('trip_images', (int) $image['id']);
                    $removed[] = (string) $image['file_path'];
                    continue;
                }
                $kept[] = (int) $image['id'];
                $this->db->update('trip_images', (int) $image['id'], [
                    'alt_ar' => mb_substr($text('alt_ar'), 0, 255) ?: null,
                    'alt_en' => mb_substr($text('alt_en'), 0, 255) ?: null,
                    'sort_order' => max(0, min(9999, (int) $text('sort_order'))),
                ]);
            }
            $this->db->run('UPDATE trip_images SET is_cover = (id = ?) WHERE trip_id = ?', [in_array($cover, $kept, true) ? $cover : ($kept[0] ?? 0), $id]);
            $this->db->update('trips', $id, ['images_seeded_at' => date('Y-m-d H:i:s')]);
            $this->panel->audit('trip_images_updated', 'trips', $id, ['removed' => count($removed)]);

            return $removed;
        });
        foreach ($removed as $path) {
            $this->imageStore()->remove($path);
        }

        return $this->panel->redirect("trips/{$id}/images", 'تم حفظ الصور.');
    }

    /** @return array<string, mixed>|null */
    private function trip(array $params): ?array
    {
        return $this->db->row(
            "SELECT t.*, tr.name FROM trips t INNER JOIN trip_translations tr ON tr.trip_id = t.id AND tr.locale = 'ar' WHERE t.id = ?",
            [self::id($params)]
        );
    }

    /** @return array<string, mixed> the trip row with both languages side by side */
    private function content(array $trip): array
    {
        unset($trip['name']);
        foreach ($this->db->rows('SELECT * FROM trip_translations WHERE trip_id = ?', [$trip['id']]) as $row) {
            foreach (['name', 'summary', 'description', 'program_json', 'not_included_json', 'customer_notes_json'] as $column) {
                $trip[$column . '_' . $row['locale']] = $row[$column];
            }
        }

        return $trip;
    }

    /** @return list<array<string, mixed>> */
    private function tripImages(int $tripId): array
    {
        return $this->db->rows('SELECT * FROM trip_images WHERE trip_id = ? ORDER BY sort_order, id', [$tripId]);
    }

    /** @return list<array<string, mixed>> */
    private function children(array $resource, int $tripId): array
    {
        return $this->db->rows("SELECT * FROM {$resource['table']} WHERE trip_id = ? ORDER BY {$resource['order']}", [$tripId]);
    }

    /** @return array<int, string> */
    private function categories(): array
    {
        return array_column($this->db->rows('SELECT id, name_ar FROM categories ORDER BY sort_order, id'), 'name_ar', 'id');
    }

    /** @return array<string, array<string, mixed>> */
    private function fields(bool $isNew): array
    {
        $categories = $this->categories();
        $lines = 'كل عنصر في سطر.';

        return ($isNew ? [
            'slug' => ['label' => 'الاسم في الرابط', 'type' => 'slug', 'required' => true, 'hint' => 'بالإنجليزية ولا يتغير بعد الحفظ، مثل: sunset-cruise'],
        ] : []) + [
            'category_id' => ['label' => 'القسم', 'type' => 'select', 'options' => $categories, 'required' => true, 'default' => array_key_first($categories)],
            'name_ar' => ['label' => 'الاسم بالعربية', 'type' => 'text', 'required' => true],
            'name_en' => ['label' => 'الاسم بالإنجليزية', 'type' => 'text', 'required' => true],
            'summary_ar' => ['label' => 'ملخص بالعربية', 'type' => 'textarea', 'required' => true, 'max' => 500],
            'summary_en' => ['label' => 'ملخص بالإنجليزية', 'type' => 'textarea', 'required' => true, 'max' => 500],
            'description_ar' => ['label' => 'الوصف بالعربية', 'type' => 'textarea', 'required' => true],
            'description_en' => ['label' => 'الوصف بالإنجليزية', 'type' => 'textarea', 'required' => true],
            'program_json_ar' => ['label' => 'البرنامج وما يشمله بالعربية', 'type' => 'lines', 'hint' => $lines],
            'program_json_en' => ['label' => 'البرنامج وما يشمله بالإنجليزية', 'type' => 'lines', 'hint' => $lines],
            'not_included_json_ar' => ['label' => 'غير مشمول بالعربية', 'type' => 'lines', 'hint' => $lines],
            'not_included_json_en' => ['label' => 'غير مشمول بالإنجليزية', 'type' => 'lines', 'hint' => $lines],
            'customer_notes_json_ar' => ['label' => 'ملاحظات للعميل بالعربية', 'type' => 'lines', 'hint' => $lines],
            'customer_notes_json_en' => ['label' => 'ملاحظات للعميل بالإنجليزية', 'type' => 'lines', 'hint' => $lines],
            'duration_text_ar' => ['label' => 'المدة بالعربية', 'type' => 'text', 'max' => 120],
            'duration_text_en' => ['label' => 'المدة بالإنجليزية', 'type' => 'text', 'max' => 120],
            'sort_order' => ['label' => 'الترتيب', 'type' => 'int', 'max' => 9999, 'default' => 1000, 'empty' => 0, 'hint' => 'الأصغر يظهر أولًا.'],
            'is_active' => ['label' => 'منشورة في الموقع', 'type' => 'bool', 'default' => 0],
            'is_featured' => ['label' => 'مميزة في الصفحة الرئيسية', 'type' => 'bool', 'default' => 0],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function pricingFields(): array
    {
        return [
            'multiplier' => ['label' => 'مُضاعف هذه الرحلة', 'type' => 'decimal', 'min' => 0.1, 'max' => 100, 'hint' => 'فارغ = مُضاعف الموقع.'],
            'child_mode' => ['label' => 'الأطفال', 'type' => 'select', 'required' => true, 'options' => self::CHILD_MODES],
            'cancellation' => ['label' => 'الإلغاء', 'type' => 'select', 'required' => true, 'options' => ['standard' => 'السياسة العامة', 'non_refundable' => 'غير قابلة للاسترداد']],
            'asks_child_diving' => ['label' => 'اسأل إن كان الطفل سيغطس (الغاطس بسعر الكبير)', 'type' => 'bool'],
            'asks_child_riding' => ['label' => 'اسأل إن كان الطفل سيركب وحده (بسعر الكبير)', 'type' => 'bool'],
        ];
    }

    /** @return list<string> */
    private static function weekdays(mixed $days): array
    {
        return is_array($days) ? array_values(array_intersect(array_keys(Labels::WEEKDAYS), $days)) : [];
    }
}
