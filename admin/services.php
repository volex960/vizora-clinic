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

    if ($action === 'save') {
        $id     = (int)($_POST['id'] ?? 0);
        $name   = trim((string)($_POST['name'] ?? ''));
        $desc   = trim((string)($_POST['description'] ?? ''));
        $dur    = max(5, min(240, (int)($_POST['duration_minutes'] ?? 20)));
        $price  = max(0, (float)($_POST['price'] ?? 0));
        $sort   = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;

        if (mb_strlen($name) < 2) {
            flash('اسم الخدمة مطلوب.', 'err');
        } elseif ($id > 0) {
            $st = $pdo->prepare('UPDATE services SET name=?, description=?, duration_minutes=?, price=?, sort_order=?, is_active=? WHERE id=?');
            $st->execute([$name, $desc, $dur, $price, $sort, $active, $id]);
            flash('تم تحديث الخدمة.');
        } else {
            $st = $pdo->prepare('INSERT INTO services (name, description, duration_minutes, price, sort_order, is_active) VALUES (?,?,?,?,?,?)');
            $st->execute([$name, $desc, $dur, $price, $sort, $active]);
            flash('تمت إضافة الخدمة.');
        }
        redirect('services.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE service_id = ?');
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            $pdo->prepare('UPDATE services SET is_active = 0 WHERE id = ?')->execute([$id]);
            flash('الخدمة مرتبطة بمواعيد سابقة، تم إخفاؤها بدلاً من حذفها.', 'warn');
        } else {
            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
            flash('تم حذف الخدمة.', 'warn');
        }
        redirect('services.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$services = $pdo->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();

page_header('الخدمات', true);
?>
<?php flash_box(); ?>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); align-items:start">
  <div class="card">
    <div class="section-head" style="margin-top:0"><h2>قائمة الخدمات</h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>الخدمة</th><th>المدة</th><th>السعر</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td><?= (int)$s['sort_order'] ?></td>
            <td><strong><?= e($s['name']) ?></strong><br><small class="muted"><?= e($s['description']) ?></small></td>
            <td><?= (int)$s['duration_minutes'] ?> د</td>
            <td><?= money((float)$s['price']) ?></td>
            <td><?= $s['is_active'] ? '<span class="badge badge--done">ظاهرة</span>' : '<span class="badge badge--cancelled">مخفية</span>' ?></td>
            <td>
              <div class="row-actions">
                <a class="btn btn--ghost btn--sm" href="services.php?edit=<?= (int)$s['id'] ?>">تعديل</a>
                <form method="post" action="services.php" data-confirm="حذف الخدمة؟">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <button class="btn btn--danger btn--sm" type="submit">حذف</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$services): ?><tr><td colspan="6" class="muted" style="text-align:center; padding:24px">لا توجد خدمات.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2 style="font-size:18px"><?= $edit ? 'تعديل خدمة' : 'إضافة خدمة جديدة' ?></h2>
    <form method="post" action="services.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
      <div class="field" style="margin-bottom:10px">
        <label for="name">اسم الخدمة</label>
        <input type="text" id="name" name="name" required value="<?= e($edit['name'] ?? '') ?>">
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="description">وصف مختصر</label>
        <textarea id="description" name="description"><?= e($edit['description'] ?? '') ?></textarea>
      </div>
      <div class="form-grid" style="margin-bottom:10px">
        <div class="field">
          <label for="duration_minutes">المدة (دقيقة)</label>
          <input type="number" id="duration_minutes" name="duration_minutes" min="5" max="240" step="5" value="<?= (int)($edit['duration_minutes'] ?? 20) ?>">
        </div>
        <div class="field">
          <label for="price">السعر (ج.م)</label>
          <input type="number" id="price" name="price" min="0" step="5" value="<?= (float)($edit['price'] ?? 0) ?>">
        </div>
        <div class="field">
          <label for="sort_order">الترتيب</label>
          <input type="number" id="sort_order" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>">
        </div>
      </div>
      <label class="check" style="margin-bottom:14px">
        <input type="checkbox" name="is_active" value="1" <?= (!$edit || $edit['is_active']) ? 'checked' : '' ?>>
        ظاهرة في صفحة الحجز
      </label>
      <div style="display:flex; gap:8px">
        <button class="btn btn--primary" type="submit"><?= $edit ? 'حفظ التعديل' : 'إضافة' ?></button>
        <?php if ($edit): ?><a class="btn btn--ghost" href="services.php">إلغاء</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php page_footer(true); ?>
