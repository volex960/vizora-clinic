<?php
declare(strict_types=1);

function page_header(string $title, bool $admin = false): void
{
    $clinic = setting('clinic_name', 'عيادة VIZORA');
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($clinic) ?></title>
<meta name="theme-color" content="#0e7490">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="icon" href="<?= $admin ? '../assets/favicon.svg' : 'assets/favicon.svg' ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= $admin ? '../assets/app.css' : 'assets/app.css' ?>">
</head>
<body class="<?= $admin ? 'is-admin' : '' ?>">
<?php if ($admin): $u = auth_user(); ?>
<header class="admin-top">
  <div class="wrap admin-top__inner">
    <a class="brand" href="index.php">
      <span class="brand__mark">V</span>
      <span class="brand__text"><?= e($clinic) ?><small>لوحة الإدارة</small></span>
    </a>
    <nav class="admin-nav">
      <a href="index.php">الرئيسية</a>
      <a href="appointments.php">المواعيد</a>
      <a href="services.php">الخدمات</a>
      <a href="hours.php">المواعيد الأسبوعية</a>
      <a href="settings.php">الإعدادات</a>
      <a class="admin-nav__out" href="logout.php">خروج</a>
    </nav>
  </div>
</header>
<?php else: ?>
<header class="site-head">
  <div class="wrap site-head__inner">
    <a class="brand" href="index.php">
      <span class="brand__mark">V</span>
      <span class="brand__text"><?= e($clinic) ?><small>حجز المواعيد أونلاين</small></span>
    </a>
    <div class="site-head__actions">
      <a class="btn btn--ghost btn--sm" href="tel:<?= e(preg_replace('/\s+/', '', setting('clinic_phone'))) ?>">اتصل بنا</a>
      <a class="btn btn--primary btn--sm" href="index.php#booking">احجز موعد</a>
    </div>
  </div>
</header>
<?php endif; ?>
<main class="wrap page">
<?php
}

function page_footer(bool $admin = false): void
{
    ?>
</main>
<footer class="site-foot">
  <div class="wrap">
    <p><strong><?= e(setting('clinic_name', 'عيادة VIZORA')) ?></strong> — <?= e(setting('clinic_address')) ?></p>
    <p class="muted">تم البناء بواسطة VIZORA · <a href="<?= $admin ? '../index.php' : 'index.php' ?>">صفحة الحجز</a></p>
  </div>
</footer>
<script src="<?= $admin ? '../assets/app.js' : 'assets/app.js' ?>"></script>
</body>
</html>
<?php
}

function flash_box(): void
{
    $f = flash();
    if ($f) {
        echo '<div class="alert alert--' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}
