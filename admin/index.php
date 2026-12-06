<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/layout.php';
date_default_timezone_set(vz_config()['timezone']);
auth_require();
$pdo = db();

$today = date('Y-m-d');
$weekEnd = date('Y-m-d', strtotime('+6 days'));

$todayCount = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE date = '$today' AND status <> 'cancelled'")->fetchColumn();
$weekCount  = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE date BETWEEN '$today' AND '$weekEnd' AND status <> 'cancelled'")->fetchColumn();
$pending    = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();
$revenue    = (float)$pdo->query("SELECT COALESCE(SUM(s.price),0) FROM appointments a JOIN services s ON s.id=a.service_id WHERE a.date = '$today' AND a.status <> 'cancelled'")->fetchColumn();

$todayList = $pdo->query("SELECT a.*, s.name AS service_name FROM appointments a JOIN services s ON s.id=a.service_id
                          WHERE a.date = '$today' ORDER BY a.time")->fetchAll();
$upcoming = $pdo->query("SELECT a.*, s.name AS service_name FROM appointments a JOIN services s ON s.id=a.service_id
                         WHERE a.date > '$today' AND a.status <> 'cancelled' ORDER BY a.date, a.time LIMIT 6")->fetchAll();

page_header('الرئيسية', true);
?>
<?php flash_box(); ?>
<div class="toolbar">
  <h1 style="font-size:24px; margin:0">أهلاً، <?= e(auth_user()['display_name'] ?: auth_user()['username']) ?></h1>
  <div style="display:flex; gap:8px; flex-wrap:wrap">
    <a class="btn btn--ghost btn--sm" href="../index.php" target="_blank">صفحة الحجز ↗</a>
    <a class="btn btn--primary btn--sm" href="appointments.php">إدارة المواعيد</a>
  </div>
</div>

<div class="grid grid--stats" style="margin-bottom:20px">
  <div class="stat stat--primary">
    <div class="stat__label">مواعيد اليوم</div>
    <div class="stat__value"><?= $todayCount ?></div>
    <div class="stat__hint"><?= e(ar_date($today)) ?></div>
  </div>
  <div class="stat">
    <div class="stat__label">خلال ٧ أيام</div>
    <div class="stat__value"><?= $weekCount ?></div>
    <div class="stat__hint">موعد غير ملغي</div>
  </div>
  <div class="stat">
    <div class="stat__label">بانتظار التأكيد</div>
    <div class="stat__value"><?= $pending ?></div>
    <div class="stat__hint">كل التواريخ</div>
  </div>
  <div class="stat">
    <div class="stat__label">إيراد اليوم المتوقع</div>
    <div class="stat__value" style="font-size:24px"><?= money($revenue) ?></div>
    <div class="stat__hint">حسب أسعار الخدمات</div>
  </div>
</div>

<div class="card">
  <div class="section-head" style="margin-top:0">
    <h2>مواعيد اليوم</h2>
    <a class="btn btn--ghost btn--sm" href="appointments.php?date=<?= e($today) ?>">عرض الكل</a>
  </div>
  <?php if (!$todayList): ?>
    <div class="empty">لا توجد مواعيد اليوم.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الوقت</th><th>العميل</th><th>الخدمة</th><th>الهاتف</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($todayList as $a): ?>
        <tr>
          <td><strong><?= e(hhmm($a['time'])) ?></strong></td>
          <td><?= e($a['name']) ?><br><small class="muted"><?= e($a['ref']) ?></small></td>
          <td><?= e($a['service_name']) ?></td>
          <td dir="ltr" style="text-align:right"><?= e($a['phone']) ?></td>
          <td><span class="badge badge--<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
          <td><a class="btn btn--ghost btn--sm" href="appointments.php?date=<?= e($today) ?>">تفاصيل</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="section-head" style="margin-top:0"><h2>أقرب المواعيد القادمة</h2></div>
  <?php if (!$upcoming): ?>
    <div class="empty">لا توجد مواعيد قادمة بعد.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>التاريخ</th><th>الوقت</th><th>العميل</th><th>الخدمة</th><th>الحالة</th></tr></thead>
      <tbody>
      <?php foreach ($upcoming as $a): ?>
        <tr>
          <td><?= e(ar_date($a['date'])) ?></td>
          <td><?= e(hhmm($a['time'])) ?></td>
          <td><?= e($a['name']) ?></td>
          <td><?= e($a['service_name']) ?></td>
          <td><span class="badge badge--<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php page_footer(true); ?>
