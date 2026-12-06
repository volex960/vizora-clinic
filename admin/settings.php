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
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'general') {
        foreach (['clinic_name','clinic_phone','clinic_whatsapp','clinic_address'] as $k) {
            setting_set($k, trim((string)($_POST[$k] ?? '')));
        }
        setting_set('slot_minutes', (string)max(10, min(120, (int)($_POST['slot_minutes'] ?? 30))));
        setting_set('capacity_per_slot', (string)max(1, min(20, (int)($_POST['capacity_per_slot'] ?? 1))));
        setting_set('booking_days_ahead', (string)max(1, min(90, (int)($_POST['booking_days_ahead'] ?? 21))));
        flash('تم حفظ الإعدادات.');
        redirect('settings.php');
    }

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $u = auth_user();
        if (!password_verify($current, $u['password_hash'])) {
            flash('كلمة المرور الحالية غير صحيحة.', 'err');
        } elseif (strlen($new) < 8) {
            flash('كلمة المرور الجديدة يجب أن تكون ٨ أحرف على الأقل.', 'err');
        } elseif ($new !== $confirm) {
            flash('كلمتا المرور غير متطابقتين.', 'err');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
            flash('تم تغيير كلمة المرور.');
        }
        redirect('settings.php');
    }
}

page_header('الإعدادات', true);
?>
<?php flash_box(); ?>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); align-items:start">
  <div class="card">
    <h2 style="font-size:18px">بيانات العيادة</h2>
    <form method="post" action="settings.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="general">
      <div class="field" style="margin-bottom:10px">
        <label for="clinic_name">اسم العيادة</label>
        <input type="text" id="clinic_name" name="clinic_name" value="<?= e(setting('clinic_name')) ?>" required>
      </div>
      <div class="form-grid" style="margin-bottom:10px">
        <div class="field">
          <label for="clinic_phone">رقم الهاتف</label>
          <input type="text" id="clinic_phone" name="clinic_phone" value="<?= e(setting('clinic_phone')) ?>">
        </div>
        <div class="field">
          <label for="clinic_whatsapp">واتساب (بصيغة دولية)</label>
          <input type="text" id="clinic_whatsapp" name="clinic_whatsapp" value="<?= e(setting('clinic_whatsapp')) ?>" dir="ltr">
          <span class="hint">مثال: 201012345678</span>
        </div>
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="clinic_address">العنوان</label>
        <input type="text" id="clinic_address" name="clinic_address" value="<?= e(setting('clinic_address')) ?>">
      </div>
      <div class="form-grid" style="margin-bottom:14px">
        <div class="field">
          <label for="slot_minutes">مدة الفترة (دقيقة)</label>
          <input type="number" id="slot_minutes" name="slot_minutes" min="10" max="120" step="5" value="<?= e(setting('slot_minutes', '30')) ?>">
        </div>
        <div class="field">
          <label for="capacity_per_slot">عدد الحجوزات في الفترة</label>
          <input type="number" id="capacity_per_slot" name="capacity_per_slot" min="1" max="20" value="<?= e(setting('capacity_per_slot', '1')) ?>">
        </div>
        <div class="field">
          <label for="booking_days_ahead">عدد أيام الحجز المتاحة</label>
          <input type="number" id="booking_days_ahead" name="booking_days_ahead" min="1" max="90" value="<?= e(setting('booking_days_ahead', '21')) ?>">
        </div>
      </div>
      <button class="btn btn--primary" type="submit">حفظ الإعدادات</button>
    </form>
  </div>

  <div class="card">
    <h2 style="font-size:18px">تغيير كلمة مرور المدير</h2>
    <p class="muted">احرص على تغيير كلمة المرور الافتراضية فور التثبيت.</p>
    <form method="post" action="settings.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <div class="field" style="margin-bottom:10px">
        <label for="current_password">كلمة المرور الحالية</label>
        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="new_password">كلمة المرور الجديدة</label>
        <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
      </div>
      <div class="field" style="margin-bottom:14px">
        <label for="confirm_password">تأكيد كلمة المرور</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </div>
      <button class="btn btn--primary" type="submit">تغيير كلمة المرور</button>
    </form>
  </div>
</div>
<?php page_footer(true); ?>
