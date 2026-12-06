<?php
declare(strict_types=1);

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT skey, svalue FROM settings') as $row) {
            $cache[$row['skey']] = $row['svalue'];
        }
    }
    return $cache[$key] ?? $default;
}

function setting_set(string $key, string $value): void
{
    $st = db()->prepare('UPDATE settings SET svalue = ? WHERE skey = ?');
    $st->execute([$value, $key]);
    if ($st->rowCount() === 0) {
        $ins = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?)');
        $ins->execute([$key, $value]);
    }
}

function money(float $v): string
{
    return number_format($v, 0, '.', ',') . ' ج.م';
}

function ar_date(string $ymd): string
{
    $days = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
    $months = [1=>'يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
    $ts = strtotime($ymd);
    return $days[(int)date('w', $ts)] . ' ' . date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function hhmm(string $t): string
{
    $ts = strtotime($t);
    $h = (int)date('G', $ts);
    $m = (int)date('i', $ts);
    $suffix = $h < 12 ? 'ص' : 'م';
    $h12 = $h % 12 === 0 ? 12 : $h % 12;
    return $h12 . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ' ' . $suffix;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function flash(string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? 'x')) {
        http_response_code(419);
        exit('انتهت صلاحية الجلسة، أعد تحميل الصفحة.');
    }
}

/** يبني المواعيد المتاحة ليوم معيّن وخدمة معيّنة */
function available_slots(string $date, array $service): array
{
    $weekday = (int)date('w', strtotime($date));
    $st = db()->prepare('SELECT * FROM hours WHERE weekday = ?');
    $st->execute([$weekday]);
    $hours = $st->fetch();
    if (!$hours || !(int)$hours['is_open']) {
        return [];
    }

    $slot = max(10, (int)setting('slot_minutes', '30'));
    $capacity = max(1, (int)setting('capacity_per_slot', '1'));
    $duration = max(5, (int)$service['duration_minutes']);
    $step = max($slot, $duration);

    $start = strtotime($date . ' ' . $hours['open_from']);
    $end   = strtotime($date . ' ' . $hours['open_to']);

    $st = db()->prepare("SELECT time FROM appointments WHERE date = ? AND status <> 'cancelled'");
    $st->execute([$date]);
    $taken = [];
    foreach ($st as $row) {
        $taken[$row['time']] = ($taken[$row['time']] ?? 0) + 1;
    }

    $now = time();
    $slots = [];
    for ($t = $start; $t + $duration * 60 <= $end; $t += $step * 60) {
        $hhmm = date('H:i', $t);
        if (strtotime($date . ' ' . $hhmm) <= $now) {
            continue;
        }
        if (($taken[$hhmm] ?? 0) >= $capacity) {
            continue;
        }
        $slots[] = $hhmm;
    }
    return $slots;
}

function next_ref(): string
{
    $prefix = 'CL-' . date('Y') . '-';
    $st = db()->prepare("SELECT ref FROM appointments WHERE ref LIKE ? ORDER BY id DESC LIMIT 1");
    $st->execute([$prefix . '%']);
    $last = $st->fetchColumn();
    $n = $last ? ((int)substr((string)$last, strlen($prefix))) + 1 : 1;
    return $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

function status_label(string $s): string
{
    return [
        'pending'   => 'بانتظار التأكيد',
        'confirmed' => 'مؤكد',
        'done'      => 'تم',
        'cancelled' => 'ملغي',
    ][$s] ?? $s;
}
