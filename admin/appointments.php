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

/* ---------- تحديث الحالة أو الحذف ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['delete'] ?? '') === '1') {
        $pdo->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
        flash('تم حذف الموعد.', 'warn');
    } elseif (($_POST['action'] ?? '') === 'status') {
        $status = (string)($_POST['status'] ?? '');
        if (in_array($status, ['pending', 'confirmed', 'done', 'cancelled'], true)) {
            $st = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
            $st->execute([$status, $id]);
            flash('تم تحديث حالة الموعد إلى: ' . status_label($status));
        }
    }
    redirect('appointments.php?' . http_build_query(array_filter([
        'date' => $_POST['back_date'] ?? '', 'status' => $_POST['back_status'] ?? '',
        'q' => $_POST['back_q'] ?? '', 'page' => $_POST['back_page'] ?? '',
    ])));
}

/* ---------- الفلاتر ---------- */
$date   = (string)($_GET['date'] ?? '');
$status = (string)($_GET['status'] ?? '');
$q      = trim((string)($_GET['q'] ?? ''));
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = 20;

$where = [];
$args = [];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $where[] = 'a.date = ?';
    $args[] = $date;
}
if (in_array($status, ['pending', 'confirmed', 'done', 'cancelled'], true)) {
    $where[] = 'a.status = ?';
    $args[] = $status;
}
if ($q !== '') {
    $where[] = '(a.name LIKE ? OR a.phone LIKE ? OR a.ref LIKE ?)';
    $like = '%' . $q . '%';
    array_push($args, $like, $like, $like);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

/* ---------- تصدير CSV ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    $stmt = $pdo->prepare("SELECT a.ref, a.date, a.time, a.name, a.phone, s.name AS service, s.price, a.status, a.notes
                           FROM appointments a JOIN services s ON s.id=a.service_id $sqlWhere ORDER BY a.date, a.time");
    $stmt->execute($args);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="appointments-' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['رقم الحجز', 'التاريخ', 'الوقت', 'الاسم', 'الهاتف', 'الخدمة', 'السعر', 'الحالة', 'ملاحظات']);
    foreach ($stmt as $r) {
        fputcsv($out, [$r['ref'], $r['date'], $r['time'], $r['name'], $r['phone'], $r['service'], $r['price'], status_label($r['status']), $r['notes']]);
    }
    fclose($out);
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments a $sqlWhere");
$countStmt->execute($args);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;

$stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, s.price FROM appointments a
                       JOIN services s ON s.id = a.service_id $sqlWhere
                       ORDER BY a.date DESC, a.time DESC LIMIT $per OFFSET $offset");
$stmt->execute($args);
$rows = $stmt->fetchAll();

page_header('المواعيد', true);
?>
<?php flash_box(); ?>
<div class="toolbar">
  <h1 style="font-size:24px; margin:0">المواعيد <small class="muted" style="font-weight:600">(<?= $total ?>)</small></h1>
  <a class="btn btn--ghost btn--sm" href="appointments.php?<?= e(http_build_query(array_filter(['date'=>$date,'status'=>$status,'q'=>$q,'export'=>'csv']))) ?>">تصدير CSV</a>
</div>

<form class="filters card" method="get" action="appointments.php">
  <div class="field">
    <label for="f-date">التاريخ</label>
    <input type="date" id="f-date" name="date" value="<?= e($date) ?>">
  </div>
  <div class="field">
    <label for="f-status">الحالة</label>
    <select id="f-status" name="status">
      <option value="">الكل</option>
      <?php foreach (['pending','confirmed','done','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field" style="flex:1; min-width:200px">
    <label for="f-q">بحث بالاسم أو الهاتف أو رقم الحجز</label>
    <input type="text" id="f-q" name="q" value="<?= e($q) ?>" placeholder="مثال: 0100… أو CL-2026">
  </div>
  <button class="btn btn--primary btn--sm" type="submit">تصفية</button>
  <a class="btn btn--ghost btn--sm" href="appointments.php">إلغاء</a>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>الحجز</th><th>التاريخ والوقت</th><th>العميل</th><th>الخدمة</th><th>السعر</th><th>الحالة</th><th>تغيير الحالة</th></tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="7" style="text-align:center; padding:26px" class="muted">لا توجد مواعيد مطابقة.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td><strong><?= e($a['ref']) ?></strong><br><small class="muted"><?= e(substr((string)$a['created_at'], 0, 16)) ?></small></td>
        <td><?= e(ar_date($a['date'])) ?><br><small class="muted"><?= e(hhmm($a['time'])) ?></small></td>
        <td><?= e($a['name']) ?><br><small class="muted" dir="ltr"><?= e($a['phone']) ?></small>
          <?php if (trim((string)$a['notes']) !== ''): ?><br><small class="muted">📝 <?= e($a['notes']) ?></small><?php endif; ?>
        </td>
        <td><?= e($a['service_name']) ?></td>
        <td><?= money((float)$a['price']) ?></td>
        <td><span class="badge badge--<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
        <td>
          <form method="post" action="appointments.php" class="row-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="back_date" value="<?= e($date) ?>">
            <input type="hidden" name="back_status" value="<?= e($status) ?>">
            <input type="hidden" name="back_q" value="<?= e($q) ?>">
            <input type="hidden" name="back_page" value="<?= (int)$page ?>">
            <?php foreach (['confirmed' => 'تأكيد', 'done' => 'تم', 'cancelled' => 'إلغاء'] as $val => $label): ?>
              <?php if ($a['status'] !== $val): ?>
                <button class="btn btn--ghost btn--sm" type="submit" name="status" value="<?= $val ?>"><?= $label ?></button>
              <?php endif; ?>
            <?php endforeach; ?>
            <button class="btn btn--danger btn--sm" type="submit" name="delete" value="1"
                    onclick="return confirm('حذف هذا الموعد نهائياً؟')">حذف</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($pages > 1): ?>
<div style="display:flex; gap:8px; justify-content:center; margin-top:16px; flex-wrap:wrap">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a class="btn btn--sm <?= $i === $page ? 'btn--primary' : 'btn--ghost' ?>"
       href="appointments.php?<?= e(http_build_query(array_filter(['date'=>$date,'status'=>$status,'q'=>$q,'page'=>$i]))) ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>
<?php page_footer(true); ?>
