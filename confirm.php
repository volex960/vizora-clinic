<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/layout.php';
date_default_timezone_set(vz_config()['timezone']);

$ref = (string)($_GET['ref'] ?? '');
$st = db()->prepare('SELECT a.*, s.name AS service_name, s.price, s.duration_minutes
                     FROM appointments a JOIN services s ON s.id = a.service_id
                     WHERE a.ref = ?');
$st->execute([$ref]);
$appt = $st->fetch();

if (!$appt) {
    http_response_code(404);
    page_header('الحجز غير موجود');
    echo '<div class="card confirm-card"><h2>لم نجد هذا الحجز</h2><p class="muted">تأكد من رقم الحجز أو أعد الحجز من جديد.</p><a class="btn btn--primary" href="index.php">العودة للحجز</a></div>';
    page_footer();
    exit;
}

$waText = "مرحباً، حجزت موعداً في " . setting('clinic_name') . "\n"
        . "رقم الحجز: " . $appt['ref'] . "\n"
        . "الاسم: " . $appt['name'] . "\n"
        . "الخدمة: " . $appt['service_name'] . "\n"
        . "الموعد: " . ar_date($appt['date']) . " - " . hhmm($appt['time']);
$waLink = 'https://wa.me/' . preg_replace('/\D/', '', setting('clinic_whatsapp')) . '?text=' . rawurlencode($waText);

page_header('تأكيد الحجز');
?>
<div class="card confirm-card">
  <div class="ticket">
    <p class="muted" style="margin-bottom:4px">تم استلام حجزك بنجاح</p>
    <div class="ticket__ref"><?= e($appt['ref']) ?></div>
    <p class="muted" style="margin-top:6px">احتفظ برقم الحجز — ستحتاجه عند الوصول.</p>
  </div>

  <dl class="dl">
    <div><dt>الاسم</dt><dd><?= e($appt['name']) ?></dd></div>
    <div><dt>الهاتف</dt><dd dir="ltr" style="text-align:right"><?= e($appt['phone']) ?></dd></div>
    <div><dt>الخدمة</dt><dd><?= e($appt['service_name']) ?></dd></div>
    <div><dt>السعر التقديري</dt><dd><?= money((float)$appt['price']) ?></dd></div>
    <div><dt>اليوم</dt><dd><?= e(ar_date($appt['date'])) ?></dd></div>
    <div><dt>الوقت</dt><dd><?= e(hhmm($appt['time'])) ?> (<?= (int)$appt['duration_minutes'] ?> دقيقة)</dd></div>
    <div style="grid-column:1/-1"><dt>الحالة</dt><dd><span class="badge badge--<?= e($appt['status']) ?>"><?= e(status_label($appt['status'])) ?></span></dd></div>
  </dl>

  <?php if (trim((string)$appt['notes']) !== ''): ?>
    <p class="muted" style="margin-top:14px"><strong>ملاحظاتك:</strong> <?= e($appt['notes']) ?></p>
  <?php endif; ?>

  <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:20px" class="no-print">
    <a class="btn btn--primary" target="_blank" rel="noopener" href="<?= e($waLink) ?>">أرسل التفاصيل على واتساب</a>
    <button class="btn btn--ghost" onclick="window.print()">طباعة / حفظ PDF</button>
    <a class="btn btn--ghost" href="index.php">حجز موعد آخر</a>
  </div>
</div>
<?php page_footer(); ?>
