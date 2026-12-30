<?php
declare(strict_types=1);

/** Shared foundation: config, database, session, escaping, input and flash helpers. */

require __DIR__ . '/connection.php';
require __DIR__ . '/permissions.php';

ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Africa/Nairobi');
mb_internal_encoding('UTF-8');

/** An error whose message is safe and useful to show to the user. */
class UserError extends RuntimeException {}

set_exception_handler(function (Throwable $ex): void {
    if ($ex instanceof UserError && session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        flash('danger', $ex->getMessage());
        redirect('index.php');
    }
    error_log((string) $ex);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $ex . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>Something went wrong</title>'
        . '<div style="font-family:sans-serif;max-width:32rem;margin:15vh auto;padding:0 1rem">'
        . '<h1 style="color:#C91F32">Something went wrong</h1>'
        . '<p>The action could not be completed. Check that MySQL is running in the XAMPP Control Panel, then try again. '
        . 'The technical details are in the PHP error log.</p><p><a href="index.php">Back to the system</a></p></div>';
});

/* ---------- Database ---------- */

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { return q($sql, $params)->fetch() ?: null; }
function val(string $sql, array $params = []): mixed { return q($sql, $params)->fetchColumn(); }

/** Runs $fn in a transaction and rolls everything back if it throws. */
function transaction(callable $fn): mixed
{
    db()->beginTransaction();
    try {
        $result = $fn();
        db()->commit();
        return $result;
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $ex;
    }
}

function is_installed(): bool
{
    try {
        return (bool) val("SELECT 1 FROM settings WHERE setting_key='installed_at'");
    } catch (PDOException $ex) {
        // 1049 = unknown database, 1146 = table missing. Anything else is a real failure.
        if (in_array((int) ($ex->errorInfo[1] ?? 0), [1049, 1146], true)) {
            return false;
        }
        throw $ex;
    }
}

/* ---------- Settings ---------- */

const DEFAULT_SETTINGS = [
    'pharmacy_name' => 'Shifaa Pharmacy',
    'slogan' => 'A Promise for Quality',
    'phone' => '',
    'email' => '',
    'address' => '',
    'currency' => '$',
    'timezone' => 'Africa/Nairobi',
    'near_expiry_days' => '90',
    'receipt_footer' => 'Thank you. We wish you good health.',
];

function setting(string $key): string
{
    static $all = null;
    $all ??= array_column(rows('SELECT setting_key, setting_value FROM settings'), 'setting_value', 'setting_key');
    return $all[$key] ?? DEFAULT_SETTINGS[$key] ?? '';
}

function save_setting(string $key, string $value): void
{
    q('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$key, $value]);
}

/* ---------- Output ---------- */

function e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(mixed $v): string
{
    $n = (float) $v;
    return ($n < 0 ? '-' : '') . setting('currency') . number_format(abs($n), 2);
}
function fdate(?string $d): string { return $d ? date('d M Y', strtotime($d)) : '—'; }
function fdatetime(?string $d): string { return $d ? date('d M Y, H:i', strtotime($d)) : '—'; }
function json_attr(mixed $v): string { return e(json_encode($v, JSON_UNESCAPED_UNICODE)); }
/** JSON that is safe inside a <script type="application/json"> block. */
function json_block(string $id, mixed $v): string
{
    return '<script type="application/json" id="' . e($id) . '">' . json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>';
}

/* ---------- Session, CSRF, flash ---------- */

function start_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    // Kept longer than the idle limit, so an expired session can still be recognised and explained.
    ini_set('session.gc_maxlifetime', '86400');
    session_name('shifaa_session');
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
    session_start();
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function is_https(): bool { return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_valid(string $token): bool { return hash_equals(csrf_token(), $token); }

function flash(string $type, string $message): void { $_SESSION['flash'][] = [$type, $message]; }

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function self_url(): string
{
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    return basename($_SERVER['SCRIPT_NAME']) . ($qs !== '' ? '?' . $qs : '');
}

/** Current page URL with some query values replaced (null removes one). */
function url_with(array $changes): string
{
    $params = array_filter(array_merge($_GET, $changes), fn($v) => $v !== null && $v !== '');
    return basename($_SERVER['SCRIPT_NAME']) . ($params ? '?' . http_build_query($params) : '');
}

/**
 * Dispatches a form POST on its "action" field. A handler returns a success
 * message, or [message, url]. UserError sends the user back with their input kept.
 */
function run_actions(array $handlers): never
{
    try {
        if (!csrf_valid((string) ($_POST['_csrf'] ?? ''))) {
            throw new UserError('Your session expired before the form was sent. Please try again.');
        }
        $handler = $handlers[(string) ($_POST['action'] ?? '')] ?? throw new UserError('Unknown action.');
        $result = $handler();
        [$message, $url] = is_array($result) ? $result : [$result, self_url()];
        flash('success', $message);
        redirect($url);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) !== 1062) {
            throw $ex;
        }
        flash('danger', 'That value is already used by another record. Codes, barcodes, names and emails must be unique.');
    } catch (UserError $ex) {
        flash('danger', $ex->getMessage());
    }
    $keep = array_filter($_POST, fn($k) => !str_contains((string) $k, 'password') && !in_array($k, ['_csrf'], true), ARRAY_FILTER_USE_KEY);
    $_SESSION['old'] = $keep;
    redirect(self_url());
}

/** Form values from a rejected submission; available for one page load. */
function old_input(): array
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return $old;
}
function old(string $key, mixed $default = ''): string
{
    $v = old_input()[$key] ?? $default;
    return is_scalar($v) ? (string) $v : '';
}

/* ---------- Input validation ---------- */

function get_str(string $key): string { return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : ''; }
function get_int(string $key): int { return (int) get_str($key); }

function in_text(string $key, string $label, int $max, bool $required = false): string
{
    $v = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    if ($v === '' && $required) {
        throw new UserError("$label is required.");
    }
    if (mb_strlen($v) > $max) {
        throw new UserError("$label must be $max characters or fewer.");
    }
    return $v;
}

function in_int(string $key, string $label, int $min = 0, int $max = 10000000): int
{
    $v = filter_var(trim((string) ($_POST[$key] ?? '')), FILTER_VALIDATE_INT);
    if ($v === false || $v < $min || $v > $max) {
        throw new UserError("$label must be a whole number of at least $min" . ($max < 10000000 ? " and at most $max." : '.'));
    }
    return $v;
}

function in_id(string $key): ?int
{
    $v = (int) ($_POST[$key] ?? 0);
    return $v > 0 ? $v : null;
}

/** Parses a money string to integer cents, so totals never suffer rounding drift. */
function to_cents(mixed $v, string $label): int
{
    $s = trim((string) $v);
    if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $s)) {
        throw new UserError("$label must be an amount such as 12.50.");
    }
    [$whole, $frac] = array_pad(explode('.', $s), 2, '');
    return (int) $whole * 100 + (int) str_pad($frac, 2, '0');
}
function from_cents(int $c): string { return sprintf('%d.%02d', intdiv($c, 100), $c % 100); }

function is_date(string $s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s && $d->format('Y') >= 1900 && $d->format('Y') <= 2200;
}
function in_date(string $key, string $label, bool $required = false): ?string
{
    $v = in_text($key, $label, 10, $required);
    if ($v !== '' && !is_date($v)) {
        throw new UserError("$label is not a valid date.");
    }
    return $v === '' ? null : $v;
}
function in_choice(string $key, string $label, array $allowed): string
{
    $v = (string) ($_POST[$key] ?? '');
    if (!in_array($v, $allowed, true)) {
        throw new UserError("Choose a valid option for $label.");
    }
    return $v;
}
function in_email(string $key, string $label, bool $required = false): string
{
    $v = in_text($key, $label, 190, $required);
    if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
        throw new UserError("$label is not a valid email address.");
    }
    return mb_strtolower($v);
}

function in_phone(string $key, string $label, bool $required = false): string
{
    $v = in_text($key, $label, 30, $required);
    if ($v !== '' && !preg_match('/^\+?[0-9][0-9 ()\/-]{5,}$/', $v)) {
        throw new UserError("$label must contain at least 6 digits, for example +252 61 1234567.");
    }
    return $v;
}
/** First and last name, plus the full name shown throughout the system. */
function in_person_name(): array
{
    $name = ['first_name' => in_text('first_name', 'First Name', 50, true), 'last_name' => in_text('last_name', 'Last Name', 60, true)];
    foreach ($name as $part) {
        if (!preg_match("/^\p{L}[\p{L}\p{M} .'’-]*$/u", $part)) {
            throw new UserError('First Name and Last Name may contain letters only.');
        }
    }
    return $name + ['full_name' => $name['first_name'] . ' ' . $name['last_name']];
}

/* ---------- Lists ---------- */

function like(string $term): string { return '%' . addcslashes($term, '%_\\') . '%'; }

/** Runs a paged query. $where is a list of [sql, params...] conditions. */
function paged(string $select, string $from, array $where, string $order, int $per = 20): array
{
    $sql = [];
    $params = [];
    foreach ($where as $cond) {
        $sql[] = '(' . array_shift($cond) . ')';
        array_push($params, ...$cond);
    }
    $w = $sql ? ' WHERE ' . implode(' AND ', $sql) : '';
    $total = (int) val("SELECT COUNT(*) FROM $from$w", $params);
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, get_int('page')), $pages);
    $list = rows("SELECT $select FROM $from$w ORDER BY $order LIMIT $per OFFSET " . ($page - 1) * $per, $params);
    return ['rows' => $list, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
}
