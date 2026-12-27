<?php

declare(strict_types=1);

/**
 * ملف إعدادات تجريبي لموقع Baby Shark Travel & Tourism.
 *
 * طريقة الاستخدام:
 * 1. انسخ هذا الملف باسم config.php في نفس المجلد الرئيسي للمشروع.
 * 2. عدّل بيانات قاعدة البيانات وعنوان الموقع بما يناسب الاستضافة.
 * 3. لا ترفع config.php إلى Git أو تشاركه مع أي شخص.
 */

return [
    // بيئة التشغيل: 'production' في الموقع الفعلي، أو 'local' أثناء التطوير فقط.
    // في بيئة production لا تظهر أخطاء PHP للزائر أبدًا، بل تُسجّل في storage/logs.
    'env' => 'production',

    // المنطقة الزمنية المعتمدة للموقع (توقيت القاهرة لحساب مواعيد الحجز والإلغاء).
    'timezone' => 'Africa/Cairo',

    // العنوان الكامل للموقع بدون شرطة مائلة في النهاية.
    // يعمل الموقع على أي دومين أو داخل مجلد فرعي مثل: https://example.com/tours
    'base_url' => 'https://example.com',

    // اللغة الافتراضية للموقع: 'en' أو 'ar'.
    'default_locale' => 'en',

    // مفتاح إنشاء أول حساب مدير. اكتب هنا نصًا عشوائيًا من 16 حرفًا على الأقل،
    // وافتح /admin/setup مرة واحدة، ثم أعد القيمة فارغة ''.
    'setup_key' => '',

    // إعدادات الاتصال بقاعدة البيانات MySQL 8 أو MariaDB 10.6+.
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'database_name',
        'user' => 'database_user',
        'password' => 'CHANGE_ME_STRONG_PASSWORD',
        'charset' => 'utf8mb4',
    ],

    // إعدادات الجلسات (Session) الآمنة.
    'session' => [
        // اسم ملف تعريف الارتباط الخاص بالجلسة.
        'name' => 'babyshark_session',
        // مدة الجلسة بالثواني (7200 = ساعتان).
        'lifetime' => 7200,
        // استخدم 'auto' لاكتشاف HTTPS تلقائيًا، أو true لفرض الكوكي عبر HTTPS فقط في الإنتاج.
        'secure' => 'auto',
        // حماية الكوكي من هجمات CSRF.
        'samesite' => 'Lax',
        // مجلد تخزين الجلسات (اتركه null لاستخدام إعداد الخادم الافتراضي، أو استخدم storage/sessions).
        'save_path' => __DIR__ . '/storage/sessions',
    ],

    // مسار ملفات السجلات (خارج مجلد public).
    'log_path' => __DIR__ . '/storage/logs',
];
