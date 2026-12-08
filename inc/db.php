<?php
declare(strict_types=1);

function vz_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = vz_config();
    if ($cfg['db_driver'] === 'mysql') {
        $m = $cfg['mysql'];
        $dsn = "mysql:host={$m['host']};port={$m['port']};dbname={$m['name']};charset={$m['charset']}";
        $pdo = new PDO($dsn, $m['user'], $m['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    }

    $path = $cfg['db_path'];
    $fresh = !is_file($path);
    if ($fresh && !is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($fresh || !vz_table_exists($pdo, 'appointments')) {
        vz_install_sqlite($pdo);
    }
    return $pdo;
}

function vz_table_exists(PDO $pdo, string $table): bool
{
    try {
        $pdo->query('SELECT 1 FROM ' . $table . ' LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** ينشئ الجداول والبيانات الافتراضية على SQLite */
function vz_install_sqlite(PDO $pdo): void
{
    $schema = file_get_contents(__DIR__ . '/../db/schema.sqlite.sql');
    $pdo->exec($schema);

    $now = date('Y-m-d H:i:s');
    $defaults = [
        'clinic_name'      => 'عيادة VIZORA',
        'clinic_phone'     => '+20 100 000 0000',
        'clinic_whatsapp'  => '201000000000',
        'clinic_address'   => 'شارع الجيش، كفر الزيات، الغربية',
        'slot_minutes'     => '30',
        'capacity_per_slot'=> '1',
        'booking_days_ahead'=> '21',
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings (skey, svalue) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $st->execute([$k, $v]);
    }

    $services = [
        ['كشف عام', 'فحص شامل مع قياس الضغط والسكر ومتابعة الحالة.', 20, 150, 1],
        ['استشارة متخصصة', 'استشارة تفصيلية مع مراجعة التحاليل والأشعة.', 30, 250, 2],
        ['متابعة', 'زيارة متابعة لخطة العلاج بعد الكشف.', 15, 100, 3],
        ['تطعيم أو حقن', 'إعطاء التطعيمات والحقن حسب الوصفة.', 10, 75, 4],
    ];
    $st = $pdo->prepare('INSERT INTO services (name, description, duration_minutes, price, sort_order, is_active) VALUES (?,?,?,?,?,1)');
    foreach ($services as $s) {
        $st->execute($s);
    }

    $st = $pdo->prepare('INSERT INTO hours (weekday, is_open, open_from, open_to) VALUES (?,?,?,?)');
    for ($d = 0; $d < 7; $d++) {
        $closed = in_array($d, [5], true); // الجمعة إجازة
        $st->execute([$d, $closed ? 0 : 1, '10:00', '18:00']);
    }

    // لا يُشحن أي حساب جاهز: أول حساب إدارة يُنشئه المشتري من admin/setup.php
    // على أول زيارة. لا يوجد مستخدم افتراضي ولا كلمة مرور افتراضية.
}

function vz_demo_mode(): bool
{
    $v = getenv('VZ_DEMO_MODE');
    return $v !== false && $v !== '' && $v !== '0';
}

function vz_users_count(): int
{
    try {
        return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * ينشئ أول حساب إدارة فقط، ويرفض لو كان هناك حساب موجود.
 */
function vz_create_first_user(string $username, string $password, string $display): bool
{
    if (vz_users_count() > 0) {
        return false;
    }
    db()->prepare('INSERT INTO users (username, password_hash, display_name, created_at) VALUES (?,?,?,?)')
        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $display, date('Y-m-d H:i:s')]);
    return true;
}
