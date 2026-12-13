<?php
/*
 * Admin sign-in helpers.
 *
 * The admin password is chosen on the first visit to admin.php and stored
 * only as a hash in admin-password.php (kept out of git). To reset a
 * forgotten password, delete admin-password.php and open admin.php again.
 */

const ADMIN_PASSWORD_FILE = __DIR__ . '/admin-password.php';
const ADMIN_MAX_TRIES = 5;          // wrong passwords allowed ...
const ADMIN_LOCK_SECONDS = 15 * 60; // ... before this lock-out
const ADMIN_IDLE_SECONDS = 8 * 3600; // signed out after this long idle

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('mc_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    if (!empty($_SESSION['admin']) && time() - ($_SESSION['seen'] ?? 0) > ADMIN_IDLE_SECONDS) {
        $_SESSION = [];
    }
    $_SESSION['seen'] = time();
}

function admin_has_password(): bool
{
    return is_file(ADMIN_PASSWORD_FILE);
}

function admin_password_hash(): ?string
{
    if (!admin_has_password()) return null;
    $hash = include ADMIN_PASSWORD_FILE;
    return is_string($hash) && $hash !== '' ? $hash : null;
}

/** Saves a new password (as a hash). Returns an error message, or null on success. */
function admin_set_password(string $password): ?string
{
    if (mb_strlen($password) < 8) return 'Use at least 8 characters.';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $php = "<?php\n// Admin password hash. Delete this file to choose a new password.\nreturn " . var_export($hash, true) . ";\n";
    if (@file_put_contents(ADMIN_PASSWORD_FILE, $php, LOCK_EX) === false) {
        return 'Could not save the password: the server cannot write to ' . basename(ADMIN_PASSWORD_FILE) . '.';
    }
    if (function_exists('opcache_invalidate')) @opcache_invalidate(ADMIN_PASSWORD_FILE, true);
    return null;
}

function admin_is_signed_in(): bool
{
    admin_session_start();
    return !empty($_SESSION['admin']);
}

function admin_sign_in(): void
{
    admin_session_start();
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function admin_sign_out(): void
{
    admin_session_start();
    $_SESSION = [];
    session_regenerate_id(true);
}

function admin_csrf(): string
{
    admin_session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function admin_csrf_ok(?string $token): bool
{
    admin_session_start();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** For JSON endpoints: stop with 401/403 unless signed in (and, for POST, the form token matches). */
function admin_require_api(): void
{
    if (!admin_is_signed_in()) {
        http_response_code(401);
        header('Content-Type: application/json');
        exit(json_encode(['status' => false, 'msg' => 'Please sign in to the admin page.']));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!admin_csrf_ok($token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            exit(json_encode(['status' => false, 'msg' => 'Your session expired. Reload the page.']));
        }
    }
}

// ---- Wrong-password lock-out, per visitor IP (kept in the server's temp folder) ----

function admin_throttle_file(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return sys_get_temp_dir() . '/mc-admin-' . hash('sha256', $ip) . '.json';
}

function admin_throttle_read(): array
{
    $f = admin_throttle_file();
    $data = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    return is_array($data) ? $data + ['fails' => 0, 'until' => 0] : ['fails' => 0, 'until' => 0];
}

/** Seconds left on a lock-out, or 0. */
function admin_locked_for(): int
{
    return max(0, admin_throttle_read()['until'] - time());
}

function admin_note_failure(): void
{
    $t = admin_throttle_read();
    if ($t['until'] && $t['until'] <= time()) $t = ['fails' => 0, 'until' => 0];
    $t['fails']++;
    if ($t['fails'] >= ADMIN_MAX_TRIES) $t['until'] = time() + ADMIN_LOCK_SECONDS;
    @file_put_contents(admin_throttle_file(), json_encode($t), LOCK_EX);
}

function admin_clear_failures(): void
{
    @unlink(admin_throttle_file());
}
