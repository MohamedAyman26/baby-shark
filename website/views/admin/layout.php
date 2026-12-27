<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Core\Request $request */
/** @var \App\Admin\Panel $admin */
/** @var \App\Core\Csrf $csrf */
/** @var array<string, mixed>|null $currentUser */
/** @var array{message: string, tone: string}|null $flash */
/** @var string $title */
/** @var string $content */

$sections = [
    '' => ['' => 'نظرة عامة', 'bookings' => 'الحجوزات', 'customers' => 'العملاء', 'requests' => 'طلبات الأسعار والانتقالات'],
];
if ($currentUser !== null && $admin->auth->isAdmin()) {
    $sections += [
        'الرحلات' => [
            'trips' => 'الرحلات', 'review' => 'للمراجعة', 'data/categories' => 'الأقسام', 'data/zones' => 'رسوم المناطق',
            'data/offers' => 'العروض والخصومات', 'price-history' => 'سجل الأسعار',
        ],
        'المحتوى' => [
            'data/hotels' => 'الفنادق', 'data/testimonials' => 'آراء العملاء', 'data/customer-photos' => 'صور العملاء',
            'data/pages' => 'الصفحات والسياسات', 'data/faqs' => 'الأسئلة الشائعة',
        ],
        'النظام' => ['settings' => 'الإعدادات', 'users' => 'المستخدمون'],
    ];
}
$path = trim(substr($request->path(), strlen('/admin')), '/');
$isCurrent = static fn (string $target): bool => $target === $path || ($target !== '' && str_starts_with($path, $target . '/'));
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<?= $view->render('partials/head', [
    'seo' => ['title' => $title . ' — إدارة Baby Shark', 'noindex' => true],
    'siteSettings' => [],
    'extraCss' => ['css/booking.css', 'css/admin.css'],
    'extraJs' => ['js/admin.js'],
]) ?>
<body class="admin<?= $currentUser === null ? ' admin--guest' : '' ?>">
    <a class="skip-link" href="#main-content"><?= e($lang->get('skip_to_content')) ?></a>
    <?php if ($currentUser !== null): ?>
        <header class="admin-bar">
            <a class="admin-bar__brand" href="<?= e($admin->link()) ?>">
                <img src="<?= e($url->asset('img/logo-160.webp')) ?>" width="160" height="107" alt="Baby Shark">
                <span>لوحة الإدارة</span>
            </a>
            <button class="btn btn--outline admin-bar__menu" type="button" aria-expanded="false" aria-controls="admin-nav" data-admin-menu>
                <?= $view->render('partials/icon', ['name' => 'menu']) ?>
                <span>القائمة</span>
            </button>
        </header>
        <nav class="admin-nav" id="admin-nav" aria-label="أقسام الإدارة">
            <?php foreach ($sections as $heading => $links): ?>
                <?php if ($heading !== ''): ?><h2 class="admin-nav__heading"><?= e($heading) ?></h2><?php endif; ?>
                <ul class="admin-nav__list">
                    <?php foreach ($links as $target => $label): ?>
                        <li><a class="admin-nav__link" href="<?= e($admin->link($target)) ?>"<?= $isCurrent($target) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
            <div class="admin-nav__account">
                <p><strong><?= e($currentUser['name']) ?></strong></p>
                <a class="admin-nav__link" href="<?= e($admin->link('password')) ?>">تغيير كلمة المرور</a>
                <a class="admin-nav__link" href="<?= e($url->localized('', 'ar')) ?>">فتح الموقع</a>
                <form method="post" action="<?= e($admin->link('logout')) ?>">
                    <?= $csrf->field() ?>
                    <button class="btn btn--outline btn--full" type="submit">تسجيل الخروج</button>
                </form>
            </div>
        </nav>
    <?php endif; ?>
    <main class="admin-main" id="main-content" tabindex="-1">
        <?php if ($flash !== null): ?>
            <div class="admin-flash" role="status"><?= $view->render('partials/notice', $flash) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>
