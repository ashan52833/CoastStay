<?php
/**
 * config.php — central configuration & PDO connection
 * Villa Nila · Coastal Villa & Room Booking System
 */
declare(strict_types=1);
ob_start();

date_default_timezone_set('Asia/Colombo');

/* ---------------------------------------------------------------
 |  Database credentials (Reads from Vercel Env Vars, falls back to local XAMPP)
 | --------------------------------------------------------------- */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'villa_nila');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

const SITE_NAME      = 'Villa Nila';
const CURRENCY       = 'LKR';
const CURRENCY_SIGN = 'Rs.';
const SEASON_RATE    = 0.15;   // +15% peak-season surcharge
const TAX_RATE       = 0.00;   // set e.g. 0.10 for 10% service charge

/* ---------------------------------------------------------------
 |  Secure session bootstrap
 | --------------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/* ---------------------------------------------------------------
 |  Database (PDO, exceptions on, emulation off → real prepares)
 | --------------------------------------------------------------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Belt-and-braces: force utf8mb4 on the wire so accented text and — em dashes
        // never arrive double-encoded, whatever the server default happens to be.
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    return $pdo;
}

/* ---------------------------------------------------------------
 |  Peak-season windows (month-day ranges, inclusive)
 | --------------------------------------------------------------- */
function is_peak_season(string $date): bool
{
    $md = date('m-d', strtotime($date));
    return ($md >= '12-15' || $md <= '01-15')      // Christmas / New Year
        || ($md >= '04-10' && $md <= '04-20');    // Sinhala & Tamil New Year
}

/** Nightly rate for a single night, peak season aware. */
function nightly_rate(float $base, string $night): float
{
    return is_peak_season($night) ? round($base * (1 + SEASON_RATE), 2) : $base;
}

/**
 * Price a stay night-by-night so season surcharges are exact.
 * @return array{nights:int,subtotal:float,tax:float,total:float,peak_nights:int}
 */
function quote_stay(float $basePrice, string $checkIn, string $checkOut): array
{
    $start = new DateTimeImmutable($checkIn);
    $end   = new DateTimeImmutable($checkOut);
    $nights = (int) $start->diff($end)->days;
    if ($nights < 1) {
        return ['nights' => 0, 'subtotal' => 0.0, 'tax' => 0.0, 'total' => 0.0, 'peak_nights' => 0];
    }
    $subtotal = 0.0; $peak = 0;
    for ($i = 0; $i < $nights; $i++) {
        $night = $start->modify("+$i day")->format('Y-m-d');
        if (is_peak_season($night)) { $peak++; }
        $subtotal += nightly_rate($basePrice, $night);
    }
    $tax = round($subtotal * TAX_RATE, 2);
    return [
        'nights'      => $nights,
        'subtotal'    => round($subtotal, 2),
        'tax'         => $tax,
        'total'       => round($subtotal + $tax, 2),
        'peak_nights' => $peak,
    ];
}

/* ---------------------------------------------------------------
 |  Small helpers
 | --------------------------------------------------------------- */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float $amount): string
{
    return CURRENCY_SIGN . number_format($amount, 0);
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_verify(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Currently signed-in user row, or null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) { return null; }
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT user_id, name, email, contact_number, role FROM users WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function is_logged_in(): bool { return current_user() !== null; }
function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(string $backTo = 'login.php'): void
{
    if (!is_logged_in()) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null;
        flash('error', 'Please sign in to continue.');
        redirect($backTo);
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Administrator access required. Please sign in with an admin account.');
        // Works whether called from the site root or from /admin/
        $inAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
        redirect($inAdmin ? '../login.php' : 'login.php');
    }
}

/** Fetch site-wide settings from villa_info as key => value. */
function villa_info(): array
{
    static $info = null;
    if ($info === null) {
        $info = [];
        foreach (db()->query('SELECT info_key, info_value FROM villa_info') as $r) {
            $info[$r['info_key']] = $r['info_value'];
        }
    }
    return $info;
}

/** Rooms overlapping [in, out) that are Pending or Confirmed. */
function booked_room_ids(string $checkIn, string $checkOut): array
{
    $sql = "SELECT DISTINCT room_id FROM bookings
            WHERE booking_status IN ('Pending','Confirmed')
              AND check_in < :out AND check_out > :in";
    $stmt = db()->prepare($sql);
    $stmt->execute([':in' => $checkIn, ':out' => $checkOut]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function room_is_free(int $roomId, string $checkIn, string $checkOut, ?int $ignoreBooking = null): bool
{
    $sql = "SELECT COUNT(*) FROM bookings
            WHERE room_id = :room
              AND booking_status IN ('Pending','Confirmed')
              AND check_in < :out AND check_out > :in";
    $params = [':room' => $roomId, ':in' => $checkIn, ':out' => $checkOut];
    if ($ignoreBooking) {
        $sql .= ' AND booking_id <> :ignore';
        $params[':ignore'] = $ignoreBooking;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() === 0;
}

function facilities_list(string $csv): array
{
    return array_values(array_filter(array_map('trim', explode('|', $csv))));
}

function status_badge(string $status): string
{
    $map = ['Pending' => 'warn', 'Confirmed' => 'ok', 'Cancelled' => 'bad'];
    $cls = $map[$status] ?? 'muted';
    return '<span class="badge badge--' . $cls . '">' . e($status) . '</span>';
}

function nights_between(string $in, string $out): int
{
    return (int) (new DateTimeImmutable($in))->diff(new DateTimeImmutable($out))->days;
}
