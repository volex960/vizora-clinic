<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/layout.php';
date_default_timezone_set(vz_config()['timezone']);

$pdo = db();

/* ----------------------------- إنشاء حجز ----------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'book') {
    csrf_check();
    $errors = [];

    $serviceId = (int)($_POST['service_id'] ?? 0);
    $date      = (string)($_POST['date'] ?? '');
    $time      = (string)($_POST['time'] ?? '');
    $name      = trim((string)($_POST['name'] ?? ''));
    $phone     = trim((string)($_POST['phone'] ?? ''));
    $notes     = trim((string)($_POST['notes'] ?? ''));

    $st = $pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
    $st->execute([$serviceId]);
    $service = $st->fetch();
    if (!$service) {
        $errors[] = 'الخدمة المطلوبة غير متاحة.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
        $errors[] = 'التاريخ غير صحيح.';
    }
    if (mb_strlen($name) < 3) {
        $errors[] = 'اكتب الاسم بالكامل (٣ أحرف على الأقل).';
    }
    if (!preg_match('/^[0-9+\s\-]{8,20}$/', $phone)) {
        $errors[] = 'رقم الهاتف غير صحيح.';
    }
    if ($service && !in_array($time, available_slots($date, $service), true)) {
        $errors[] = 'هذا الموعد لم يعد متاحاً، اختر موعداً آخر.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            // تحقق نهائي داخل المعاملة لمنع الحجز المزدوج
            $capacity = max(1, (int)setting('capacity_per_slot', '1'));
            $chk = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE date = ? AND time = ? AND status <> 'cancelled'");
            $chk->execute([$date, $time]);
            if ((int)$chk->fetchColumn() >= $capacity) {
                $pdo->rollBack();
                $errors[] = 'هذا الموعد حُجز للتو، اختر موعداً آخر.';
            } else {
                $ref = next_ref();
                $ins = $pdo->prepare('INSERT INTO appointments (ref, name, phone, service_id, date, time, status, notes, created_at) VALUES (?,?,?,?,?,?,?,?,?)');
                $ins->execute([$ref, $name, $phone, $serviceId, $date, $time, 'pending', $notes, date('Y-m-d H:i:s')]);
                $pdo->commit();
                redirect('confirm.php?ref=' . urlencode($ref));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'تعذّر إتمام الحجز، حاول مرة أخرى.';
        }
    }
    foreach ($errors as $msg) {
        flash($msg, 'err');
    }
}

/* ----------------------------- بيانات الصفحة ----------------------------- */
$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$openDays = [];
foreach ($pdo->query('SELECT * FROM hours') as $h) {
    $openDays[(int)$h['weekday']] = $h;
}

$daysAhead   = max(1, (int)setting('booking_days_ahead', '21'));
$selectedId  = isset($_GET['s']) ? (int)$_GET['s'] : 0;
$selected    = null;
foreach ($services as $s) {
    if ((int)$s['id'] === $selectedId) {
        $selected = $s;
    }
}
$dateParam = (string)($_GET['d'] ?? '');
$selectedDate = null;
$slots = [];
if ($selected && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam)) {
    $min = date('Y-m-d');
    $max = date('Y-m-d', strtotime('+' . ($daysAhead - 1) . ' days'));
    if ($dateParam >= $min && $dateParam <= $max) {
        $selectedDate = $dateParam;
        $slots = available_slots($selectedDate, $selected);
    }
}

$months = [1=>'يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
$dows   = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];

page_header('حجز موعد');
?>
<?php if (vz_users_count() === 0): ?>
<div class="card" style="border-inline-start:4px solid #c8892a; margin-bottom:18px">
  <h2 style="font-size:18px; margin-bottom:6px">أول تشغيل: أنشئ حساب الإدارة</h2>
  <p class="muted" style="margin-bottom:10px">لا يوجد حساب إدارة بعد. اضغط الزر لإنشاء حسابك (اسم مستخدم وكلمة مرور من 8 أحرف)، وبعدها تدخل لوحة الإدارة مباشرة.</p>
  <a class="btn btn--primary" href="admin/setup.php">إنشاء حساب الإدارة</a>
</div>
<?php endif; ?>
<?php flash_box(); ?>

<section class="hero">
  <h1>احجز موعدك في <?= e(setting('clinic_name', 'عيادة VIZORA')) ?> في دقيقة</h1>
  <p>اختر الخدمة واليوم والموعد المناسب لك، وسيصلك تأكيد الحجز فوراً مع رقم الحجز. بدون مكالمات ولا انتظار.</p>
  <div class="hero__badges">
    <span class="pill">مواعيد محدّثة لحظياً</span>
    <span class="pill">تأكيد على واتساب</span>
    <span class="pill"><?= e(setting('clinic_address')) ?></span>
  </div>
</section>

<div class="card" id="booking">
  <div class="section-head" style="margin-top:0">
    <div>
      <h2>١. اختر الخدمة</h2>
      <p class="muted">الأسعار تقديرية وتُحصّل في العيادة.</p>
    </div>
  </div>

  <div class="grid grid--services">
    <?php foreach ($services as $s): $active = $selected && (int)$selected['id'] === (int)$s['id']; ?>
      <a class="svc <?= $active ? 'is-active' : '' ?>"
         href="index.php?s=<?= (int)$s['id'] ?><?= $selectedDate ? '&d=' . e($selectedDate) : '' ?>#booking">
        <div class="svc__top">
          <span class="svc__name"><?= e($s['name']) ?></span>
          <?php if ($active): ?><span class="badge badge--confirmed">مختارة</span><?php endif; ?>
        </div>
        <p class="svc__desc"><?= e($s['description']) ?></p>
        <div class="svc__meta">
          <span><?= (int)$s['duration_minutes'] ?> دقيقة</span>
          <span class="svc__price"><?= money((float)$s['price']) ?></span>
        </div>
      </a>
    <?php endforeach; ?>
    <?php if (!$services): ?>
      <div class="empty">لا توجد خدمات منشورة بعد. أضف الخدمات من لوحة الإدارة.</div>
    <?php endif; ?>
  </div>
</div>

<?php if ($selected): ?>
<div class="card" data-autoscroll>
  <div class="section-head" style="margin-top:0">
    <div>
      <h2>٢. اختر اليوم</h2>
      <p class="muted">الأيام المتاحة خلال <?= $daysAhead ?> يوماً القادمة.</p>
    </div>
  </div>
  <div class="days">
    <?php for ($i = 0; $i < $daysAhead; $i++):
        $ts = strtotime('+' . $i . ' days');
        $d  = date('Y-m-d', $ts);
        $w  = (int)date('w', $ts);
        $open = !empty($openDays[$w]['is_open']);
    ?>
      <a class="day <?= $selectedDate === $d ? 'is-active' : '' ?> <?= $open ? '' : 'day--closed' ?>"
         href="index.php?s=<?= (int)$selected['id'] ?>&d=<?= $d ?>#booking">
        <span class="day__dow"><?= $i === 0 ? 'اليوم' : $dows[$w] ?></span>
        <span class="day__num"><?= date('j', $ts) ?></span>
        <span class="day__mon"><?= $months[(int)date('n', $ts)] ?></span>
      </a>
    <?php endfor; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($selected && $selectedDate): ?>
<div class="card" data-autoscroll>
  <div class="section-head" style="margin-top:0">
    <div>
      <h2>٣. اختر الموعد</h2>
      <p class="muted"><?= e(ar_date($selectedDate)) ?> — <?= e($selected['name']) ?></p>
    </div>
  </div>

  <?php if (!$slots): ?>
    <div class="empty">
      <strong>لا توجد مواعيد متاحة في هذا اليوم.</strong><br>
      جرّب يوماً آخر أو اتصل بالعيادة على <?= e(setting('clinic_phone')) ?>.
    </div>
  <?php else: ?>
  <form method="post" action="index.php" id="book-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="book">
    <input type="hidden" name="service_id" value="<?= (int)$selected['id'] ?>">
    <input type="hidden" name="date" value="<?= e($selectedDate) ?>">

    <div class="slots" style="margin-bottom:18px">
      <?php foreach ($slots as $i => $t): ?>
        <label class="slot">
          <input type="radio" name="time" value="<?= e($t) ?>" <?= $i === 0 ? 'required' : '' ?>>
          <span><?= e(hhmm($t)) ?></span>
        </label>
      <?php endforeach; ?>
    </div>

    <div class="form-grid">
      <div class="field">
        <label for="name">الاسم بالكامل</label>
        <input type="text" id="name" name="name" required minlength="3" placeholder="مثال: أحمد محمد">
      </div>
      <div class="field">
        <label for="phone">رقم الهاتف / واتساب</label>
        <input type="tel" id="phone" name="phone" required placeholder="01xxxxxxxxx" inputmode="tel">
        <span class="hint">نستخدمه لتأكيد الحجز وتذكيرك بالموعد.</span>
      </div>
      <div class="field" style="grid-column:1/-1">
        <label for="notes">ملاحظات (اختياري)</label>
        <textarea id="notes" name="notes" placeholder="مثال: أتابع مع د. سارة، عندي حساسية من البنسلين."></textarea>
      </div>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px">
      <button class="btn btn--primary" type="submit">تأكيد الحجز</button>
      <a class="btn btn--ghost" href="index.php#booking">تغيير الاختيار</a>
    </div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); margin-top:18px">
  <div class="card">
    <h3>مواعيد العمل</h3>
    <table style="min-width:0">
      <tbody>
      <?php foreach ($openDays as $w => $h): ?>
        <tr>
          <td style="border:none; padding:6px 0"><?= e($dows[(int)$w]) ?></td>
          <td style="border:none; padding:6px 0; text-align:left" class="muted">
            <?php if ($h['is_open']): ?><span dir="ltr"><?= e(substr($h['open_from'], 0, 5)) ?> — <?= e(substr($h['open_to'], 0, 5)) ?></span><?php else: ?>مغلق<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card">
    <h3>العنوان والتواصل</h3>
    <p class="muted"><?= e(setting('clinic_address')) ?></p>
    <p><a class="btn btn--ghost btn--sm" dir="ltr" href="tel:<?= e(preg_replace('/\s+/', '', setting('clinic_phone'))) ?>"><?= e(setting('clinic_phone')) ?></a></p>
    <p><a class="btn btn--ghost btn--sm" target="_blank" rel="noopener" href="https://wa.me/<?= e(preg_replace('/\D/', '', setting('clinic_whatsapp'))) ?>">واتساب العيادة</a></p>
  </div>
</div>

<?php page_footer(); ?>
