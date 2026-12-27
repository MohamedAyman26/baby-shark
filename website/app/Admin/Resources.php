<?php

declare(strict_types=1);

namespace App\Admin;

use App\Services\PriceService;

/**
 * Simple record types managed with one shared list and form.
 *
 * Keys: table, title, singular, add (button text), fields, columns (label => value callback), order, back (path after saving),
 * parent (column holding the owner id), children (nested record types), deletable, creatable,
 * search (columns), create (extra values for a new row), check (extra validation), price (history entity).
 */
final class Resources
{
    public function __construct(private Db $db, private PriceRules $rules)
    {
    }

    /** @return array<string, mixed>|null */
    public function get(string $name): ?array
    {
        $definition = match ($name) {
            'options' => $this->options(),
            'extras' => $this->extras(),
            'child-rules' => $this->childRules(),
            'slots' => $this->slots(),
            'zones' => $this->zones(),
            'categories' => $this->categories(),
            'hotels' => $this->hotels(),
            'rooms' => $this->rooms(),
            'offers' => $this->offers(),
            'testimonials' => $this->testimonials(),
            'customer-photos' => $this->customerPhotos(),
            'pages' => $this->pages(),
            'faqs' => $this->faqs(),
            default => null,
        };

        return $definition === null ? null : $definition + [
            'name' => $name, 'order' => 'sort_order, id', 'back' => static fn (array $row): string => 'data/' . $name,
            'parent' => null, 'children' => [], 'deletable' => true, 'creatable' => true, 'search' => [],
            'create' => [], 'check' => null, 'price' => null,
        ];
    }

    private function options(): array
    {
        return [
            'table' => 'trip_options', 'title' => 'الباقات', 'singular' => 'باقة', 'add' => 'إضافة باقة',
            'parent' => 'trip_id', 'back' => self::tripPrices(...), 'deletable' => false, 'price' => 'trip_option',
            'create' => ['import_key' => 'admin-' . bin2hex(random_bytes(8))],
            'fields' => [
                'tier' => self::select('الباقة', Labels::TIERS),
                'audience' => self::select('لمن السعر', Labels::AUDIENCES),
                'transfer' => self::select('النقل', Labels::TRANSFERS),
                'unit' => self::select('السعر', Labels::UNITS),
            ] + self::priceFields() + [
                'min_sale' => ['label' => 'أقل سعر بيع مسموح', 'type' => 'decimal', 'hint' => 'لن يُحفظ سعر بيع أقل منه.'],
                'max_people' => ['label' => 'أقصى عدد أفراد', 'type' => 'int', 'min' => 1, 'max' => 500],
                'condition_code' => self::select('شرط خاص', ['' => 'بدون شرط'] + Labels::CONDITIONS, false),
            ] + self::orderFields('معروضة للعملاء'),
            'columns' => [
                'الباقة' => static fn (array $r): string => Labels::TIERS[$r['tier']] ?? $r['tier'],
                'لمن' => static fn (array $r): string => Labels::AUDIENCES[$r['audience']],
                'النقل' => static fn (array $r): string => Labels::TRANSFERS[$r['transfer']],
                'السعر' => static fn (array $r): string => Labels::UNITS[$r['unit']]
                    . ($r['max_people'] ? '، حتى ' . $r['max_people'] : '')
                    . ($r['condition_code'] ? '، ' . (Labels::CONDITIONS[$r['condition_code']] ?? $r['condition_code']) : ''),
            ] + $this->priceColumns() + self::activeColumn(),
            'check' => $this->checkTripPrice(...),
        ];
    }

    private function extras(): array
    {
        return [
            'table' => 'trip_extras', 'title' => 'الإضافات', 'singular' => 'إضافة', 'add' => 'إضافة خدمة',
            'parent' => 'trip_id', 'back' => self::tripPrices(...), 'deletable' => false, 'price' => 'trip_extra',
            'create' => ['import_key' => 'admin-' . bin2hex(random_bytes(8))],
            'fields' => self::names() + ['audience' => self::select('لمن السعر', Labels::AUDIENCES)] + self::priceFields() + [
                'min_sale' => ['label' => 'أقل سعر بيع مسموح', 'type' => 'decimal'],
            ] + self::orderFields('معروضة للعملاء'),
            'columns' => [
                'الإضافة' => static fn (array $r): string => $r['name_ar'],
                'لمن' => static fn (array $r): string => Labels::AUDIENCES[$r['audience']],
            ] + $this->priceColumns() + self::activeColumn(),
            'check' => $this->checkTripPrice(...),
        ];
    }

    private function childRules(): array
    {
        return [
            'table' => 'child_rules', 'title' => 'أسعار الأطفال', 'singular' => 'سعر طفل', 'add' => 'إضافة مرحلة عمرية',
            'parent' => 'trip_id', 'back' => self::tripPrices(...), 'price' => 'child_rule', 'order' => 'age_from, id',
            'create' => ['import_key' => 'admin-' . bin2hex(random_bytes(8))],
            'fields' => [
                'age_from' => ['label' => 'من عمر', 'type' => 'int', 'required' => true, 'min' => 0, 'max' => 17],
                'age_to' => ['label' => 'إلى عمر', 'type' => 'int', 'required' => true, 'min' => 0, 'max' => 17, 'hint' => 'مثال: من 4 إلى 9 تشمل الطفل حتى يوم عيد ميلاده العاشر.'],
                'percent' => ['label' => 'نسبة من سعر الكبير %', 'type' => 'decimal', 'max' => 100, 'hint' => 'صفر = مجانًا. اتركها فارغة لو للطفل سعر ثابت.'],
                'fixed_currency' => self::select('عملة السعر الثابت', ['' => 'بدون سعر ثابت'] + Labels::CURRENCIES, false),
                'fixed_net_price' => ['label' => 'تكلفة السعر الثابت', 'type' => 'decimal'],
                'multiplier' => ['label' => 'المُضاعف', 'type' => 'decimal', 'min' => 0.1, 'max' => 100, 'hint' => 'فارغ = مُضاعف الرحلة.'],
                'manual_sale_price' => ['label' => 'سعر بيع ثابت', 'type' => 'decimal'],
            ],
            'columns' => [
                'العمر' => static fn (array $r): string => 'من ' . (float) $r['age_from'] . ' إلى ' . (float) $r['age_to'],
                'السعر' => fn (array $r): string => $r['percent'] !== null
                    ? ((float) $r['percent'] === 0.0 ? 'مجانًا' : (float) $r['percent'] . '% من سعر الكبير')
                    : self::money($this->summary($r)['sale'] ?? 0, (string) $r['fixed_currency']),
            ],
            'check' => function (array $values, ?array $row, int $tripId): array {
                $errors = [];
                $hasFixed = $values['fixed_net_price'] !== null || $values['manual_sale_price'] !== null;
                if ((float) $values['age_to'] < (float) $values['age_from']) {
                    $errors['age_to'] = 'يجب أن يكون أكبر من بداية العمر.';
                } elseif ($this->db->row(
                    'SELECT id FROM child_rules WHERE trip_id = ? AND id <> ? AND age_from <= ? AND age_to >= ?',
                    [$tripId, (int) ($row['id'] ?? 0), $values['age_to'], $values['age_from']]
                ) !== null) {
                    $errors['age_from'] = 'هذا العمر داخل في مرحلة أخرى لنفس الرحلة.';
                }
                if (($values['percent'] !== null) === $hasFixed) {
                    $errors['percent'] = 'اكتب نسبة أو سعرًا ثابتًا، واحدًا منهما فقط.';
                }
                if ($hasFixed && $values['fixed_currency'] === null) {
                    $errors['fixed_currency'] = 'اختر عملة السعر الثابت.';
                }

                return $errors + ($hasFixed ? $this->rules->check($values, $this->tripMultiplier($tripId)) : []);
            },
        ];
    }

    private function slots(): array
    {
        return [
            'table' => 'trip_slots', 'title' => 'المواعيد', 'singular' => 'موعد', 'add' => 'إضافة موعد', 'parent' => 'trip_id',
            'back' => static fn (array $row): string => 'trips/' . $row['trip_id'] . '/schedule',
            'create' => ['import_key' => 'admin-' . bin2hex(random_bytes(8)), 'slot_code' => 'slot-' . bin2hex(random_bytes(4))],
            'fields' => [
                'label_ar' => ['label' => 'الموعد بالعربية', 'type' => 'text', 'required' => true, 'max' => 120, 'hint' => 'مثال: 09:00-16:00'],
                'label_en' => ['label' => 'الموعد بالإنجليزية', 'type' => 'text', 'required' => true, 'max' => 120],
            ] + self::orderFields('متاح للحجز'),
            'columns' => ['الموعد' => static fn (array $r): string => $r['label_ar']] + self::activeColumn(),
        ];
    }

    private function zones(): array
    {
        return [
            'table' => 'transfer_zones', 'title' => 'رسوم المناطق', 'singular' => 'منطقة', 'add' => 'إضافة منطقة',
            'price' => 'transfer_zone', 'deletable' => false,
            'fields' => [
                'slug' => ['label' => 'الاسم في الرابط', 'type' => 'slug', 'required' => true, 'hint' => 'بالإنجليزية، مثل: makadi-bay'],
            ] + self::names(150) + self::priceFields() + self::orderFields('معروضة للعملاء'),
            'columns' => ['المنطقة' => static fn (array $r): string => $r['name_ar']] + $this->priceColumns() + self::activeColumn(),
            'check' => fn (array $values, ?array $row): array => $this->rules->check($values) + $this->uniqueSlug('transfer_zones', $values, $row),
        ];
    }

    private function categories(): array
    {
        return [
            'table' => 'categories', 'title' => 'الأقسام', 'singular' => 'قسم', 'add' => 'إضافة قسم', 'deletable' => false,
            'fields' => ['slug' => ['label' => 'الاسم في الرابط', 'type' => 'slug', 'required' => true, 'hint' => 'تغييره يكسر الروابط القديمة.']]
                + self::names(150) + self::texts('description', 'الوصف') + self::orderFields('معروض في الموقع'),
            'columns' => [
                'القسم' => static fn (array $r): string => $r['name_ar'],
                'عدد الرحلات' => fn (array $r): string => (string) $this->db->value('SELECT COUNT(*) FROM trips WHERE category_id = ? AND archived_at IS NULL', [$r['id']]),
            ] + self::activeColumn(),
            'check' => fn (array $values, ?array $row): array => $this->uniqueSlug('categories', $values, $row),
        ];
    }

    private function hotels(): array
    {
        return [
            'table' => 'hotels', 'title' => 'الفنادق', 'singular' => 'فندق', 'add' => 'إضافة فندق', 'children' => ['rooms'],
            'fields' => ['slug' => ['label' => 'الاسم في الرابط', 'type' => 'slug', 'required' => true]] + self::names(200) + [
                'area_ar' => ['label' => 'المنطقة بالعربية', 'type' => 'text', 'max' => 150],
                'area_en' => ['label' => 'المنطقة بالإنجليزية', 'type' => 'text', 'max' => 150],
            ] + self::texts('description', 'الوصف') + [
                'image_path' => ['label' => 'صورة الفندق', 'type' => 'image', 'folder' => 'hotels'],
            ] + self::orderFields('معروض في الموقع'),
            'columns' => [
                'الفندق' => static fn (array $r): string => $r['name_ar'],
                'المنطقة' => static fn (array $r): string => (string) $r['area_ar'],
                'الغرف' => fn (array $r): string => (string) $this->db->value('SELECT COUNT(*) FROM hotel_rooms WHERE hotel_id = ?', [$r['id']]),
            ] + self::activeColumn(),
            'check' => fn (array $values, ?array $row): array => $this->uniqueSlug('hotels', $values, $row),
        ];
    }

    private function rooms(): array
    {
        return [
            'table' => 'hotel_rooms', 'title' => 'الغرف', 'singular' => 'غرفة', 'add' => 'إضافة غرفة', 'parent' => 'hotel_id',
            'back' => static fn (array $row): string => 'data/hotels/' . $row['hotel_id'],
            'fields' => self::names(200) + [
                'max_guests' => ['label' => 'أقصى عدد نزلاء', 'type' => 'int', 'required' => true, 'min' => 1, 'max' => 50, 'default' => 2],
            ] + self::texts('description', 'الوصف') + self::orderFields('معروضة في الموقع'),
            'columns' => [
                'الغرفة' => static fn (array $r): string => $r['name_ar'],
                'النزلاء' => static fn (array $r): string => (string) $r['max_guests'],
            ] + self::activeColumn(),
        ];
    }

    private function offers(): array
    {
        return [
            'table' => 'offers', 'title' => 'العروض والخصومات', 'singular' => 'عرض', 'add' => 'إضافة عرض', 'order' => 'id DESC',
            'fields' => [
                'title_ar' => ['label' => 'العنوان بالعربية', 'type' => 'text', 'required' => true, 'max' => 200],
                'title_en' => ['label' => 'العنوان بالإنجليزية', 'type' => 'text', 'required' => true, 'max' => 200],
                'trip_id' => self::select('الرحلة', $this->trips('كل الرحلات'), false),
                'discount_percent' => ['label' => 'نسبة الخصم %', 'type' => 'decimal', 'required' => true, 'min' => 0.5, 'max' => 90],
                'code' => ['label' => 'كود الخصم', 'type' => 'text', 'max' => 64, 'hint' => 'فارغ = يُطبَّق تلقائيًا على كل من يحجز.'],
                'starts_at' => ['label' => 'يبدأ', 'type' => 'datetime'],
                'ends_at' => ['label' => 'ينتهي', 'type' => 'datetime'],
            ] + self::texts('description', 'الوصف') + ['is_active' => ['label' => 'مفعّل', 'type' => 'bool', 'default' => 1]],
            'columns' => [
                'العرض' => static fn (array $r): string => $r['title_ar'],
                'الخصم' => static fn (array $r): string => (float) $r['discount_percent'] . '%',
                'الكود' => static fn (array $r): string => $r['code'] ?? 'تلقائي',
                'ينتهي' => static fn (array $r): string => $r['ends_at'] ? substr((string) $r['ends_at'], 0, 10) : 'مفتوح',
            ] + self::activeColumn(),
            'check' => function (array $values, ?array $row): array {
                $errors = [];
                if ($values['starts_at'] !== null && $values['ends_at'] !== null && $values['ends_at'] <= $values['starts_at']) {
                    $errors['ends_at'] = 'يجب أن يكون بعد وقت البداية.';
                }
                if ($values['code'] !== null && $this->isTaken('offers', 'code', $values['code'], $row)) {
                    $errors['code'] = 'هذا الكود مستخدم في عرض آخر.';
                }

                return $errors;
            },
        ];
    }

    private function testimonials(): array
    {
        return [
            'table' => 'testimonials', 'title' => 'آراء العملاء', 'singular' => 'رأي', 'add' => 'إضافة رأي', 'order' => 'is_approved, id DESC',
            'fields' => [
                'author_name' => ['label' => 'اسم العميل', 'type' => 'text', 'required' => true, 'max' => 150, 'hint' => 'أضف آراء حقيقية فقط وبموافقة صاحبها.'],
                'author_country' => ['label' => 'الدولة', 'type' => 'text', 'max' => 100],
                'locale' => self::select('لغة الرأي', ['ar' => 'العربية', 'en' => 'الإنجليزية']),
                'trip_id' => self::select('الرحلة', $this->trips('غير محددة'), false),
                'rating' => ['label' => 'التقييم من 5', 'type' => 'int', 'min' => 1, 'max' => 5],
                'content' => ['label' => 'نص الرأي', 'type' => 'textarea', 'required' => true, 'max' => 2000],
                'is_approved' => ['label' => 'موافق على نشره', 'type' => 'bool', 'default' => 0],
            ],
            'columns' => [
                'العميل' => static fn (array $r): string => $r['author_name'],
                'الرأي' => static fn (array $r): string => mb_strimwidth((string) $r['content'], 0, 80, '…'),
                'منشور' => static fn (array $r): string => self::yesNo($r['is_approved']),
            ],
        ];
    }

    private function customerPhotos(): array
    {
        return [
            'table' => 'customer_photos', 'title' => 'صور العملاء', 'singular' => 'صورة', 'add' => 'إضافة صورة',
            'fields' => [
                'file_path' => ['label' => 'الصورة', 'type' => 'image', 'folder' => 'customers', 'required' => true],
                'caption_ar' => ['label' => 'وصف الصورة بالعربية', 'type' => 'text'],
                'caption_en' => ['label' => 'وصف الصورة بالإنجليزية', 'type' => 'text'],
                'trip_id' => self::select('الرحلة', $this->trips('غير محددة'), false),
                'is_approved' => ['label' => 'العميل وافق على نشرها', 'type' => 'bool', 'default' => 0],
                'sort_order' => ['label' => 'الترتيب', 'type' => 'int', 'max' => 9999, 'default' => 10, 'empty' => 0],
            ],
            'columns' => [
                'الوصف' => static fn (array $r): string => $r['caption_ar'] ?? 'صورة رقم ' . $r['id'],
                'منشورة' => static fn (array $r): string => self::yesNo($r['is_approved']),
            ],
        ];
    }

    private function pages(): array
    {
        $hint = 'سطر فارغ بين الفقرات. ابدأ السطر بـ ## لعنوان فرعي، أو بـ - لعنصر في قائمة.';

        return [
            'table' => 'pages', 'title' => 'الصفحات والسياسات', 'singular' => 'صفحة', 'add' => '', 'order' => 'id',
            'deletable' => false, 'creatable' => false,
            'fields' => [
                'title_ar' => ['label' => 'العنوان بالعربية', 'type' => 'text', 'required' => true],
                'title_en' => ['label' => 'العنوان بالإنجليزية', 'type' => 'text', 'required' => true],
                'content_ar' => ['label' => 'المحتوى بالعربية', 'type' => 'textarea', 'wide' => true, 'hint' => $hint],
                'content_en' => ['label' => 'المحتوى بالإنجليزية', 'type' => 'textarea', 'wide' => true, 'hint' => $hint],
                'meta_description_ar' => ['label' => 'وصف محركات البحث بالعربية', 'type' => 'text', 'max' => 320],
                'meta_description_en' => ['label' => 'وصف محركات البحث بالإنجليزية', 'type' => 'text', 'max' => 320],
                'is_published' => ['label' => 'منشورة', 'type' => 'bool', 'default' => 1],
            ],
            'columns' => [
                'الصفحة' => static fn (array $r): string => $r['title_ar'],
                'الرابط' => static fn (array $r): string => '/' . $r['slug'],
                'منشورة' => static fn (array $r): string => self::yesNo($r['is_published']),
            ],
        ];
    }

    private function faqs(): array
    {
        return [
            'table' => 'faqs', 'title' => 'الأسئلة الشائعة', 'singular' => 'سؤال', 'add' => 'إضافة سؤال',
            'fields' => [
                'question_ar' => ['label' => 'السؤال بالعربية', 'type' => 'text', 'required' => true, 'max' => 350],
                'question_en' => ['label' => 'السؤال بالإنجليزية', 'type' => 'text', 'required' => true, 'max' => 350],
                'answer_ar' => ['label' => 'الإجابة بالعربية', 'type' => 'textarea', 'required' => true],
                'answer_en' => ['label' => 'الإجابة بالإنجليزية', 'type' => 'textarea', 'required' => true],
            ] + self::orderFields('معروض في الموقع'),
            'columns' => ['السؤال' => static fn (array $r): string => $r['question_ar']] + self::activeColumn(),
        ];
    }

    private static function tripPrices(array $row): string
    {
        return 'trips/' . $row['trip_id'] . '/prices';
    }

    private static function select(string $label, array $options, bool $required = true): array
    {
        return ['label' => $label, 'type' => 'select', 'options' => $options, 'required' => $required, 'default' => array_key_first($options)];
    }

    private static function names(int $max = 255): array
    {
        return [
            'name_ar' => ['label' => 'الاسم بالعربية', 'type' => 'text', 'required' => true, 'max' => $max],
            'name_en' => ['label' => 'الاسم بالإنجليزية', 'type' => 'text', 'required' => true, 'max' => $max],
        ];
    }

    private static function texts(string $name, string $label): array
    {
        return [
            $name . '_ar' => ['label' => $label . ' بالعربية', 'type' => 'textarea'],
            $name . '_en' => ['label' => $label . ' بالإنجليزية', 'type' => 'textarea'],
        ];
    }

    private static function priceFields(): array
    {
        return [
            'currency' => self::select('العملة', Labels::CURRENCIES),
            'net_price' => ['label' => 'التكلفة', 'type' => 'decimal', 'required' => true, 'hint' => 'سرية، لا تظهر للعملاء أو الموظفين.'],
            'multiplier' => ['label' => 'المُضاعف', 'type' => 'decimal', 'min' => 0.1, 'max' => 100, 'hint' => 'سعر البيع = التكلفة × المُضاعف. فارغ = مُضاعف الرحلة أو الموقع.'],
            'manual_sale_price' => ['label' => 'سعر بيع ثابت', 'type' => 'decimal', 'hint' => 'لو كتبته يُستخدم بدل المُضاعف.'],
        ];
    }

    private static function orderFields(string $activeLabel): array
    {
        return [
            'sort_order' => ['label' => 'الترتيب', 'type' => 'int', 'max' => 9999, 'default' => 10, 'empty' => 0, 'hint' => 'الأصغر يظهر أولًا.'],
            'is_active' => ['label' => $activeLabel, 'type' => 'bool', 'default' => 1],
        ];
    }

    private static function activeColumn(): array
    {
        return ['مفعّل' => static fn (array $r): string => self::yesNo($r['is_active'])];
    }

    private function priceColumns(): array
    {
        return [
            'التكلفة' => static fn (array $r): string => self::money((float) $r['net_price'], (string) $r['currency']),
            'سعر البيع' => fn (array $r): string => self::money($this->summary($r)['sale'], (string) $r['currency']),
            'الربح' => fn (array $r): string => self::money($this->summary($r)['margin'], (string) $r['currency'])
                . ' (' . (int) $this->summary($r)['percent'] . '%)',
        ];
    }

    /** @return array{net: float, sale: float, margin: float, percent: float}|null */
    private function summary(array $row): ?array
    {
        return $this->rules->summary($row, isset($row['trip_id']) ? $this->tripMultiplier((int) $row['trip_id']) : null);
    }

    private function checkTripPrice(array $values, ?array $row, int $tripId): array
    {
        return $this->rules->check($values, $this->tripMultiplier($tripId));
    }

    private function tripMultiplier(int $tripId): ?float
    {
        $value = $this->db->value('SELECT multiplier FROM trips WHERE id = ?', [$tripId]);

        return $value !== null ? (float) $value : null;
    }

    private function uniqueSlug(string $table, array $values, ?array $row): array
    {
        return $values['slug'] !== null && $this->isTaken($table, 'slug', $values['slug'], $row)
            ? ['slug' => 'هذا الاسم مستخدم من قبل.']
            : [];
    }

    private function isTaken(string $table, string $column, string $value, ?array $row): bool
    {
        return $this->db->row("SELECT id FROM {$table} WHERE {$column} = ? AND id <> ?", [$value, (int) ($row['id'] ?? 0)]) !== null;
    }

    /** @return array<int|string, string> */
    private function trips(string $emptyLabel): array
    {
        $names = $this->db->rows(
            "SELECT t.id, tr.name FROM trips t INNER JOIN trip_translations tr ON tr.trip_id = t.id AND tr.locale = 'ar'
             WHERE t.archived_at IS NULL ORDER BY tr.name"
        );

        return ['' => $emptyLabel] + array_column($names, 'name', 'id');
    }

    private static function money(float $amount, string $currency): string
    {
        return PriceService::formatMoney($amount, $currency, 'ar');
    }

    private static function yesNo(mixed $value): string
    {
        return (int) $value === 1 ? 'نعم' : 'لا';
    }
}
