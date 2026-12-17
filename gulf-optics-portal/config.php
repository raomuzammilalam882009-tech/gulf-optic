<?php
// ---- Gulf Optics portal configuration ----
// Edit these if your XAMPP MySQL setup differs from the defaults.

// Without this, the server may compute "today" in UTC, which can be hours
// off from Pakistan time — that's why Day/Month reports showed nothing
// while Year still worked (it's a wide enough range to not be affected).
date_default_timezone_set('Asia/Karachi');
define('APP_TZ', 'Asia/Karachi');   // Pakistan Standard Time, UTC+5 (no daylight saving)

// Current Karachi date/time, always computed in PHP so every page agrees.
function pk_today() { return date('Y-m-d'); }
function pk_time()  { return date('H:i:s'); }
// "05:42 PM" style, from a MySQL TIME ('17:42:10') — shared by invoice/receipt.
function fmt_time12($t) {
    if (!$t) return '';
    $ts = strtotime($t);
    return $ts ? date('h:i A', $ts) : '';
}

// Settings come from environment variables when present (Railway sets the
// MYSQL* ones automatically); otherwise the XAMPP defaults below are used.
function env_or($key, $default) {
    $v = getenv($key);
    return ($v !== false && $v !== '') ? $v : $default;
}
define('DB_HOST', env_or('MYSQLHOST', env_or('DB_HOST', 'localhost')));
define('DB_PORT', env_or('MYSQLPORT', env_or('DB_PORT', '3306')));
define('DB_NAME', env_or('MYSQLDATABASE', env_or('DB_NAME', 'gulf_optics')));
define('DB_USER', env_or('MYSQLUSER', env_or('DB_USER', 'root')));
define('DB_PASS', env_or('MYSQLPASSWORD', env_or('DB_PASS', '')));   // default XAMPP MySQL password is blank

// Staff sign-in password for the portal itself (not the database).
// Never hard-code it here: set the APP_PASSWORD environment variable
// (on Railway: the APP_PASSWORD variable). If unset, sign-in is disabled
// until a password has been saved via Settings.
define('APP_PASSWORD', env_or('APP_PASSWORD', ''));

function get_db() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec("SET time_zone = '+05:00'"); // Pakistan Standard Time (matches PHP's Asia/Karachi)
            ensure_time_columns($pdo);
        } catch (PDOException $e) {
            http_response_code(500);
            error_log('DB connection failed: ' . $e->getMessage());
            // Hosted: don't leak host/user details to the browser.
            $detail = getenv('RAILWAY_ENVIRONMENT') ? '' : ': ' . $e->getMessage();
            die(json_encode(['error' => 'Database connection failed' . $detail]));
        }
    }
    return $pdo;
}

// Adds the order_time / return_time columns automatically the first time the
// updated portal runs, so an existing install keeps working even if schema.sql
// has not been re-imported yet. Does nothing once the columns exist.
function ensure_time_columns(PDO $pdo) {
    try {
        $q = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
                          AND COLUMN_NAME IN ('order_time','return_time')");
        if ((int)$q->fetchColumn() < 2) {
            $have = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
                                 AND COLUMN_NAME IN ('order_time','return_time')")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('order_time', $have))  $pdo->exec("ALTER TABLE orders ADD COLUMN order_time TIME NULL AFTER order_date");
            if (!in_array('return_time', $have)) $pdo->exec("ALTER TABLE orders ADD COLUMN return_time TIME NULL AFTER return_date");
            $pdo->exec("UPDATE orders SET order_time = TIME(created_at) WHERE order_time IS NULL");
        }
    } catch (Exception $e) { /* orders table not created yet (schema.sql not imported) */ }
}

// Whitelisted master-data categories for Settings (list_items.category enum).
define('LIST_CATEGORIES', [
    'brand'      => 'Brands',
    'frame_type' => 'Frame Types',
    'lens_type'  => 'Lens Types',
    'color'      => 'Colors',
    'size'       => 'Sizes',
    'material'   => 'Materials',
    'accessory'  => 'Accessories',
    'quality'    => 'Product Quality',
]);

// Shop details shown on the printable invoice — taken from the Gulf Optics business card.
define('SHOP_NAME', 'GULF OPTICS');
define('SHOP_TAGLINE', 'Your Vision, Our Priority — Thank You for Your Trust.');
define('SHOP_ADDRESS', 'Shop # G-14, Zaki Centre, Masjid Street, Gari Khata, M.A. Jinnah Road, Karachi.');
define('SHOP_FOUNDER', 'Moinuddin Habib');
define('SHOP_COFOUNDER', 'Mudassir Habib');
define('SHOP_PHONE', '0333-3675177');

function require_login() {
    session_name('GULFOPTICS_SESSION_V3');
    session_start();
    if (empty($_SESSION['gulf_optics_logged_in'])) {
        http_response_code(401);
        die(json_encode(['error' => 'Not logged in']));
    }
}

// Staff password is stored in the database once changed via Settings, so it
// survives even if config.php is overwritten. Falls back to APP_PASSWORD
// (the value above) until the staff changes it for the first time.
function get_app_password() {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ?');
    $stmt->execute(['app_password']);
    $row = $stmt->fetch();
    $pw = $row ? $row['setting_value'] : APP_PASSWORD;
    // Empty means "not configured": return a value no input can equal.
    return $pw === '' ? null : $pw;
}

function set_app_password($newPassword) {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'INSERT INTO app_settings (setting_key, setting_value) VALUES ("app_password", ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$newPassword]);
}
