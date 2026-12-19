<?php
// Remembering which polls this browser has unlocked with their admin password.
// It's a plain PHP session: a cookie here, and a small file in data/sessions.
// Only people who create or unlock a poll get a cookie; voters never do.

const UNLOCK_DAYS = 30;

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $dir = data_path('sessions');
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $seconds = UNLOCK_DAYS * 86400;
    ini_set('session.gc_maxlifetime', (string) $seconds);
    ini_set('session.gc_probability', '1'); // Ubuntu turns this off and only cleans its own folder
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    session_save_path($dir);
    session_name('polling');
    session_cache_limiter('');
    $cookie = [
        'path' => base_path(), // keeps staging and live apart
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',   // other sites can't post as you
    ];
    session_set_cookie_params($cookie + ['lifetime' => $seconds]);
    session_start();
    // PHP only sends the cookie once. Send it every time, so the 30 days count from your last visit.
    setcookie('polling', session_id(), $cookie + ['expires' => time() + $seconds]);
}

// We remember the password hash, so an unlock only counts for the poll it was made for,
// not for a later poll that reuses the name.
function is_unlocked(string $name, array $poll): bool
{
    if (empty($_COOKIE['polling'])) return false;
    start_session();
    $known = $_SESSION['polls'][$name] ?? null;
    return $known !== null && $known === ($poll['password'] ?? '');
}

function unlock(string $name): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['polls'][$name] = load_poll($name)['password'];
}

function lock(string $name): void
{
    if (empty($_COOKIE['polling'])) return;
    start_session();
    unset($_SESSION['polls'][$name]);
}

// The polls this browser has unlocked, keyed by name.
function my_polls(): array
{
    if (empty($_COOKIE['polling'])) return [];
    start_session();
    $out = [];
    foreach (array_keys($_SESSION['polls'] ?? []) as $name) {
        $name = (string) $name; // PHP turns a key like "2026" into a number
        $poll = load_poll($name);
        if ($poll && is_unlocked($name, $poll)) $out[$name] = $poll;
    }
    ksort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}

// Carry on if this browser has unlocked the poll. Otherwise show a password form and stop.
// $back is the page to return to, like "edit/?mypoll".
function require_unlock(string $name, array $poll, string $back, string $why): void
{
    if (is_unlocked($name, $poll)) return;

    $wrong = false;
    if (isset($_POST['unlock'])) {
        if (poll_password_ok($name, $poll, post_str('unlock'))) {
            unlock($name);
            redirect($back);
        }
        $wrong = true;
        http_response_code(403);
    }

    print_top("unlock $name");
?>
<h1><?= h($name) ?></h1>
<p><?= h($why) ?></p>
<form method="POST" class="form">
    <?php if ($wrong): ?><p class="error">That's not the right password.</p><?php endif; ?>
    <p><label>Admin password<br><input type="password" name="unlock" required autofocus></label></p>
    <button class="primary">Unlock</button>
</form>
<?php
    print_footer();
    exit;
}
