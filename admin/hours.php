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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare('UPDATE hours SET is_open = ?, open_from = ?, open_to = ? WHERE weekday = ?');
    for ($d = 0; $d < 7; $d++) {
        $open = isset($_POST['open'][$d]) ? 1 : 0;
        $from = (string)($_POST['from'][$d] ?? '10:00');
        $to   = (string)($_POST['to'][$d] ?? '18:00');
        if (!preg_match('/^\d{2}:\d{2}$/', $from)) { $from = '10:00'; }
        if (!preg_match('/^\d{2}:\d{2}$/', $to))   { $to = '18:00'; }
        if ($from >= $to) { $to = date('H:i', strtotime($from) + 3600); }
        $st->execute([$open, $from, $to, $d]);
    }
    flash('تم حفظ مواعيد العمل الأسبوعية.');
    redirect('hours.php');
}

$days = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
$hours = [];
foreach ($pdo->query('SELECT * FROM hours ORDER BY weekday') as $h) {
    $hours[(int)$h['weekday']] = $h;
}
page_header('مواعيد العمل', true);
?>
<?php flash_box(); ?>
<div class="card">
  <div class="section-head" style="margin-top:0">
    <div>
      <h2>مواعيد العمل الأسبوعية</h2>
      <p class="muted">هذه المواعيد تُستخدم لتوليد الأوقات المتاحة في صفحة الحجز.</p>
    </div>
  </div>
  <form method="post" action="hours.php">
    <?= csrf_field() ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>اليوم</th><th>مفتوح</th><th>من</th><th>إلى</th></tr></thead>
        <tbody>
        <?php for ($d = 0; $d < 7; $d++): $h = $hours[$d] ?? ['is_open'=>1,'open_from'=>'10:00','open_to'=>'18:00']; ?>
          <tr>
            <td><strong><?= e($days[$d]) ?></strong></td>
            <td><input type="checkbox" name="open[<?= $d ?>]" value="1" <?= $h['is_open'] ? 'checked' : '' ?>></td>
            <td><input type="time" name="from[<?= $d ?>]" value="<?= e(substr((string)$h['open_from'],0,5)) ?>"></td>
            <td><input type="time" name="to[<?= $d ?>]" value="<?= e(substr((string)$h['open_to'],0,5)) ?>"></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
    </div>
    <div style="margin-top:16px"><button class="btn btn--primary" type="submit">حفظ المواعيد</button></div>
  </form>
</div>
<?php page_footer(true); ?>
