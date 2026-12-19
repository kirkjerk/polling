<?php
// Shared setup for every PHP entry point.
declare(strict_types=1);

umask(0002); // group-writable files, so CLI scripts and the web server can share data

$root = dirname(__DIR__);
$configFile = is_file("$root/config.local.php") ? "$root/config.local.php" : "$root/config.example.php";
$CONFIG = require $configFile;

require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/polls.php';
require_once __DIR__ . '/comments.php';
require_once __DIR__ . '/unlock.php';
require_once __DIR__ . '/page.php';

function data_path(string $rel): string
{
    global $CONFIG;
    return rtrim($CONFIG['data_dir'], '/') . '/' . $rel;
}

// HTML-escape for output.
function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// JSON that is safe to drop inside a <script> block.
function js_json($data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

// URL path of the app root, with trailing slash: "/" under `php -S`, "/polling/" on kirk.is.
// Worked out by comparing the running script's path inside public/ with its URL,
// so the same code works through the VPS symlink and locally. config can override it.
function base_path(): string
{
    global $CONFIG;
    if (!empty($CONFIG['base_path'])) return $CONFIG['base_path'];
    $public = realpath(dirname(__DIR__) . '/public');
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '';
    $rel = ltrim(substr($script, strlen((string) $public)), '/'); // e.g. "view/index.php"
    $name = $_SERVER['SCRIPT_NAME'] ?? '';                          // e.g. "/polling/view/index.php"
    if ($rel !== '' && str_ends_with($name, $rel)) return substr($name, 0, -strlen($rel));
    return '/';
}

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

// Send the browser to a path inside the app and stop.
function redirect(string $rel): void
{
    header('Location: ' . base_path() . $rel, true, 303);
    exit;
}

// Full URL for a path inside the app, e.g. app_url('view/?mypoll').
function app_url(string $rel = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . base_path() . $rel;
}

// Send JSON and stop, for pages called by fetch().
function answer(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Request helpers (always strings).
function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? $v : '';
}
