<?php
declare(strict_types=1);

const REMEMBER_COOKIE = 'shifaa_remember';
const USERNAME_COOKIE = 'shifaa_username';

/** The signed-in user, re-read each request so deactivation and permission changes apply at once. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id && session_seconds_left() <= 0) {
        unset($_SESSION['user_id']);
        $_SESSION['expired'] = true;
        $id = 0;
    }
    // An expired session always asks for the password again. "Remember me" works after the browser was closed.
    if (!$id && empty($_SESSION['expired'])) {
        $id = remembered_user_id();
    }
    $found = $id ? row("SELECT * FROM users WHERE id=? AND status='active' AND deleted_at IS NULL", [$id]) : null;
    // A password change invalidates every session opened with the previous one.
    if ($found && isset($_SESSION['pw_mark']) && !hash_equals($_SESSION['pw_mark'], password_mark($found))) {
        $found = null;
    }
    if (!$found) {
        unset($_SESSION['user_id'], $_SESSION['pw_mark']);
        return $user = null;
    }
    if (empty($_SESSION['user_id'])) {
        open_session($found);
    }
    $_SESSION['seen_at'] = time();
    $found['permissions'] = $found['is_admin'] ? permission_keys()
        : array_column(rows('SELECT permission_key FROM user_permissions WHERE user_id=?', [$id]), 'permission_key');
    return $user = $found;
}

/** Seconds of inactivity left before the signed-in user is signed out. */
function session_seconds_left(): int
{
    if (empty($_SESSION['user_id'])) {
        return 0;
    }
    return max(0, (int) ($_SESSION['seen_at'] ?? 0) + $GLOBALS['config']['idle_minutes'] * 60 - time());
}

function password_mark(array $user): string { return hash('sha256', $user['password_hash']); }

function open_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['pw_mark'] = password_mark($user);
    $_SESSION['seen_at'] = time();
    unset($_SESSION['csrf'], $_SESSION['expired']);
}

function is_admin(): bool { return (bool) (current_user()['is_admin'] ?? false); }

/** True when the user holds any of the given permissions ('@admin' = administrators only). */
function can(string ...$perms): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    return $user['is_admin'] || array_intersect($perms, $user['permissions']) !== [];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        if (!is_post()) {
            $_SESSION['intended'] = self_url();
        }
        redirect('login.php');
    }
    return $user;
}

/** Stops the request with a 403 page unless the user holds any of the permissions. */
function require_permission(string ...$perms): void
{
    require_login();
    if (!can(...$perms)) {
        http_response_code(403);
        layout_header('Access denied', '');
        echo '<div class="card empty-state"><i class="fa-solid fa-lock"></i><h2>You do not have access to this page</h2>'
            . '<p>Ask an administrator to grant you the permission you need.</p>'
            . '<a class="btn btn-primary" href="' . e(home_url()) . '">Go to my home page</a></div>';
        layout_footer();
        exit;
    }
}

/** Same check inside a form handler, where the user should return to the form. */
function demand(string ...$perms): void
{
    if (!can(...$perms)) {
        throw new UserError('You do not have permission to do that.');
    }
}

/** First sidebar page this user may open. */
function home_url(): string
{
    foreach (NAV as [, $url, , $perms]) {
        if ($perms === [] || can(...$perms)) {
            return $url;
        }
    }
    return 'notifications.php';
}

/** Stops a public form being used more than $max times in 15 minutes from one address. */
function limit_attempts(string $what, int $max): void
{
    if ((int) val('SELECT COUNT(*) FROM login_attempts WHERE identifier=? AND ip=? AND attempted_at > NOW() - INTERVAL 15 MINUTE', [$what, $_SERVER['REMOTE_ADDR'] ?? '']) >= $max) {
        throw new UserError('Too many attempts. Wait 15 minutes, then try again.');
    }
}

function note_attempt(string $what): void
{
    q('INSERT INTO login_attempts (identifier, ip) VALUES (?,?)', [$what, $_SERVER['REMOTE_ADDR'] ?? '']);
}

/** Signs in with a username or an email. Usernames cannot contain @, so the two never clash. */
function attempt_login(string $login, string $password, bool $remember): void
{
    $login = mb_strtolower(trim($login));
    $user = row('SELECT * FROM users WHERE (username=? OR email=?) AND deleted_at IS NULL', [$login, $login]);
    $email = $user['email'] ?? $login; // One counter per account, whichever name was typed.
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    $fails = (int) val('SELECT COUNT(*) FROM login_attempts WHERE identifier=? AND ip=? AND attempted_at > NOW() - INTERVAL 15 MINUTE', [$email, $ip]);
    if ($fails >= 5) {
        throw new UserError('Too many failed attempts. Wait 15 minutes, then try again.');
    }
    // Verify against a dummy hash for unknown accounts so response time gives nothing away.
    $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuW5p7Zl0OqkE1kq0eWZQm3mXo9pQe9rK';
    if (!password_verify($password, $hash) || !$user) {
        q('INSERT INTO login_attempts (identifier, ip) VALUES (?,?)', [mb_substr($email, 0, 190), $ip]);
        throw new UserError('The username or password is incorrect.');
    }
    if ($user['status'] !== 'active') {
        throw new UserError('This account is not active' . ($user['pending_approval'] ? ' yet. An administrator must approve it first.' : '. Contact your administrator.'));
    }
    q('DELETE FROM login_attempts WHERE identifier=? AND ip=?', [$email, $ip]);
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        q('UPDATE users SET password_hash=? WHERE id=?', [$user['password_hash'], $user['id']]);
    }
    q('UPDATE users SET last_login_at=NOW() WHERE id=?', [$user['id']]);
    open_session($user);
    $_SESSION['weak_password'] = is_weak_password($password);
    forget_remembered(); // The box on the form decides again at every sign-in.
    if ($remember) {
        remember_user((int) $user['id']);
        set_cookie(USERNAME_COOKIE, $user['username'], time() + $GLOBALS['config']['remember_days'] * 86400);
    } else {
        set_cookie(USERNAME_COOKIE, '', 1);
    }
    log_activity('Account', 'Signed in', '', (int) $user['id']);
}

function remember_user(int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $token = bin2hex(random_bytes(32));
    $expires = time() + $GLOBALS['config']['remember_days'] * 86400;
    q('DELETE FROM remember_tokens WHERE expires_at < NOW()');
    q('INSERT INTO remember_tokens (selector, token_hash, user_id, expires_at) VALUES (?,?,?,?)',
        [$selector, hash('sha256', $token), $userId, date('Y-m-d H:i:s', $expires)]);
    set_cookie(REMEMBER_COOKIE, "$selector:$token", $expires);
}

/** Deletes the token behind this browser's "Remember me" cookie. */
function forget_remembered(): void
{
    [$selector] = explode(':', (string) ($_COOKIE[REMEMBER_COOKIE] ?? ''));
    if ($selector !== '') {
        q('DELETE FROM remember_tokens WHERE selector=?', [$selector]);
        set_cookie(REMEMBER_COOKIE, '', 1);
    }
}

function remembered_user_id(): int
{
    [$selector, $token] = array_pad(explode(':', (string) ($_COOKIE[REMEMBER_COOKIE] ?? ''), 2), 2, '');
    if ($selector === '') {
        return 0;
    }
    $rec = row('SELECT * FROM remember_tokens WHERE selector=? AND expires_at > NOW()', [$selector]);
    return $rec && hash_equals($rec['token_hash'], hash('sha256', $token)) ? (int) $rec['user_id'] : 0;
}

function set_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, ['expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
}

function logout(): void
{
    if (current_user()) {
        log_activity('Account', 'Signed out');
    }
    forget_remembered();
    foreach ([REMEMBER_COOKIE, USERNAME_COOKIE, session_name()] as $cookie) {
        set_cookie($cookie, '', 1);
    }
    $_SESSION = [];
    session_destroy();
}

/** Numbers alone are the first thing anyone tries. */
function is_weak_password(string $password): bool { return ctype_digit($password); }

function check_new_password(string $password, string $confirm): string
{
    if (strlen($password) < 6) {
        throw new UserError('The password must be at least 6 characters.');
    }
    if (strlen($password) > 72) {
        throw new UserError('The password must be 72 characters or fewer.');
    }
    if (is_weak_password($password)) {
        throw new UserError('The password must contain letters, not only numbers.');
    }
    if ($password !== $confirm) {
        throw new UserError('The two passwords do not match.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function set_password(int $userId, string $hash): void
{
    q('UPDATE users SET password_hash=?, password_reset_requested_at=NULL WHERE id=?', [$hash, $userId]);
    q('DELETE FROM remember_tokens WHERE user_id=?', [$userId]);
}

/** Never put patient names or results in a description: staff-activity viewers may not hold lab access. */
function log_activity(string $module, string $action, string $description = '', ?int $userId = null): void
{
    q('INSERT INTO activity_logs (user_id, module, action, description, ip) VALUES (?,?,?,?,?)',
        [$userId ?? current_user()['id'] ?? null, $module, $action, mb_substr($description, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '']);
}
