<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

final class SettingsController extends Controller
{
    /** @return array<string, array<string, array<string, mixed>>> fields by group title */
    private static function groups(): array
    {
        return [
            'التواصل' => [
                'whatsapp_number' => ['label' => 'رقم واتساب', 'type' => 'digits', 'empty' => '', 'hint' => 'بكود الدولة، مثل: 201001234567. زر واتساب لا يظهر قبل كتابته.'],
                'contact_email' => ['label' => 'البريد الإلكتروني', 'type' => 'email', 'empty' => ''],
                'contact_address_ar' => ['label' => 'العنوان بالعربية', 'type' => 'text', 'empty' => ''],
                'contact_address_en' => ['label' => 'العنوان بالإنجليزية', 'type' => 'text', 'empty' => ''],
                'social_facebook' => ['label' => 'رابط فيسبوك', 'type' => 'url', 'empty' => ''],
                'social_instagram' => ['label' => 'رابط إنستجرام', 'type' => 'url', 'empty' => ''],
                'social_tiktok' => ['label' => 'رابط تيك توك', 'type' => 'url', 'empty' => ''],
            ],
            'نصوص الموقع' => [
                'home_hero_title_ar' => ['label' => 'عنوان الصفحة الرئيسية بالعربية', 'type' => 'text', 'max' => 90, 'empty' => '', 'hint' => 'فارغ = النص الأصلي.'],
                'home_hero_title_en' => ['label' => 'عنوان الصفحة الرئيسية بالإنجليزية', 'type' => 'text', 'max' => 90, 'empty' => '', 'hint' => 'فارغ = النص الأصلي.'],
                'home_hero_text_ar' => ['label' => 'النص تحت العنوان بالعربية', 'type' => 'textarea', 'max' => 250, 'empty' => ''],
                'home_hero_text_en' => ['label' => 'النص تحت العنوان بالإنجليزية', 'type' => 'textarea', 'max' => 250, 'empty' => ''],
                'license_info_ar' => ['label' => 'بيانات الترخيص بالعربية', 'type' => 'text', 'empty' => '', 'hint' => 'اكتب بيانات الترخيص الرسمية فقط.'],
                'license_info_en' => ['label' => 'بيانات الترخيص بالإنجليزية', 'type' => 'text', 'empty' => ''],
                'cancellation_cutoff_text_ar' => ['label' => 'ملخص سياسة الإلغاء بالعربية', 'type' => 'textarea', 'required' => true, 'max' => 600, 'hint' => 'يظهر قبل تأكيد كل حجز.'],
                'cancellation_cutoff_text_en' => ['label' => 'ملخص سياسة الإلغاء بالإنجليزية', 'type' => 'textarea', 'required' => true, 'max' => 600, 'hint' => 'يظهر قبل تأكيد كل حجز.'],
            ],
            'الأسعار' => [
                'global_price_multiplier' => ['label' => 'مُضاعف الأسعار للموقع', 'type' => 'decimal', 'required' => true, 'min' => 0.1, 'max' => 100, 'hint' => 'يغيّر كل سعر ليس له مُضاعف أو سعر ثابت خاص به.'],
                'free_infant_per_family_enabled' => ['label' => 'طفل رضيع واحد مجانًا لكل عائلة، والثاني بنصف السعر', 'type' => 'bool'],
            ],
            'محركات البحث' => [
                'seo_noindex' => ['label' => 'إخفاء الموقع من محركات البحث', 'type' => 'bool'],
            ],
        ];
    }

    /** @param array<string, string> $errors */
    public function form(Request $request, array $params = [], array $errors = []): Response
    {
        $stored = array_column($this->db->rows('SELECT setting_key, setting_value FROM settings'), 'setting_value', 'setting_key');
        $fields = array_merge(...array_values(self::groups()));

        return $this->panel->page('settings', 'الإعدادات', [
            'groups' => self::groups(),
            'values' => Fields::display($fields, $stored, $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
        ], $errors !== [] ? 422 : 200);
    }

    public function save(Request $request): Response
    {
        [$values, $errors] = Fields::read(array_merge(...array_values(self::groups())), $request->postAll());
        if (!isset($errors['global_price_multiplier'])) {
            $blocked = $this->rules()->blockedByMultiplier((float) $values['global_price_multiplier'], null);
            if ($blocked !== []) {
                $errors['global_price_multiplier'] = 'هذا المُضاعف يجعل البيع أقل من الحد الأدنى: ' . implode('، ', $blocked);
            }
        }
        if ($errors !== []) {
            return $this->form($request, [], $errors);
        }
        $this->db->transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                $old = $this->db->row('SELECT id, setting_value FROM settings WHERE setting_key = ?', [$key]);
                if ($old === null || (string) $old['setting_value'] === (string) $value) {
                    continue;
                }
                $this->db->update('settings', (int) $old['id'], ['setting_value' => (string) $value]);
                if ($key === 'global_price_multiplier') {
                    $this->rules()->record('setting', (int) $old['id'], [$key => $old['setting_value']], [$key => $value], $this->userId(), [$key]);
                }
                $this->panel->audit('setting_updated', 'settings', (int) $old['id'], ['key' => $key]);
            }
        });

        return $this->panel->redirect('settings', 'تم حفظ الإعدادات.');
    }
}
