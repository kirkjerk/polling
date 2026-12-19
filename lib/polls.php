<?php
// Polls and their responses, stored as JSON files.
//
// data/meta/<name>.json            { entries: [...], password, adminview, comments, closed }
// data/results/<name>/<id>.json    { <entryId>: value, ..., _time }
// data/comments/                   see comments.php
// data/sessions/                   which polls each browser has unlocked (see unlock.php)
//
// This is the same layout the pre-Puckish version used, so old data copies straight in.

// Poll names: letters, digits, - and _ (spaces become -). Case is kept.
function safe_name(string $raw): string
{
    $name = str_replace(' ', '-', $raw);
    return preg_replace('/[^A-Za-z0-9_-]/', '', $name);
}

// Polls are addressed as page/?name, so the name is the first query key.
function poll_name_from_query(): string
{
    $keys = array_keys($_GET);
    return $keys ? safe_name((string) $keys[0]) : '';
}

function meta_path(string $name): string
{
    return data_path("meta/$name.json");
}

function results_dir(string $name): string
{
    return data_path("results/$name");
}

function load_poll(string $name): ?array
{
    if ($name === '') return null;
    $poll = read_json(meta_path($name));
    return is_array($poll) ? $poll : null;
}

// The poll as it's safe to send to a browser (no password hash).
function public_poll(array $poll): array
{
    unset($poll['password']);
    return $poll;
}

// ---- passwords ----

function hash_poll_password(string $pw): string
{
    return password_hash($pw, PASSWORD_DEFAULT);
}

// Polls made before 2026-11 stored crypt($pw, "so-damn-salty"), which is old DES crypt
// (fixed salt, only the first 8 characters count). We still accept those, and
// poll_password_ok() swaps in a proper hash the first time one is used.
function legacy_hash(string $pw): string
{
    return crypt($pw, 'so-damn-salty');
}

function check_poll_password(array $poll, string $pw): bool
{
    $stored = $poll['password'] ?? '';
    if (!is_string($stored) || $stored === '' || $pw === '') return false;
    if (str_starts_with($stored, '$')) return password_verify($pw, $stored);
    return hash_equals($stored, legacy_hash($pw));
}

// Check the password and upgrade a legacy hash on success.
function poll_password_ok(string $name, array $poll, string $pw): bool
{
    if (!check_poll_password($poll, $pw)) {
        usleep(500000); // slow down guessing a little
        return false;
    }
    $stored = $poll['password'];
    if (!str_starts_with($stored, '$') || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        with_lock(data_path('meta/.lock'), function () use ($name, $pw) {
            $fresh = load_poll($name);
            if ($fresh) {
                $fresh['password'] = hash_poll_password($pw);
                write_json(meta_path($name), $fresh);
            }
        });
    }
    return true;
}

// ---- saving ----

// Ids end up in HTML attributes and form field names, so keep them plain.
function valid_id($id): bool
{
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) === 1;
}

// Keep only well-formed entries (and options) from a submitted poll.
function clean_entries($entries): array
{
    if (!is_array($entries)) return [];
    $out = [];
    foreach ($entries as $e) {
        if (!is_array($e) || !valid_id($e['id'] ?? null) || !valid_id($e['type'] ?? null)) continue;
        if (isset($e['options'])) {
            $e['options'] = is_array($e['options'])
                ? array_values(array_filter($e['options'], fn($o) => is_array($o) && valid_id($o['id'] ?? null)))
                : [];
        }
        $out[] = $e;
    }
    return $out;
}

// Returns false if the name is taken.
function create_poll(string $name, string $pw, array $entries, array $settings): bool
{
    return with_lock(data_path('meta/.lock'), function () use ($name, $pw, $entries, $settings) {
        if (is_file(meta_path($name))) return false;
        write_json(meta_path($name), [
            'entries' => $entries,
            'password' => hash_poll_password($pw),
            'adminview' => !empty($settings['adminview']),
            'comments' => !empty($settings['comments']),
            'closed' => false,
        ]);
        if (!is_dir(results_dir($name))) mkdir(results_dir($name), 0775, true);
        return true;
    });
}

// $settings: adminview, comments and closed, each true or false
function update_poll(string $name, array $entries, array $settings): void
{
    with_lock(data_path('meta/.lock'), function () use ($name, $entries, $settings) {
        write_json(meta_path($name), [...load_poll($name), 'entries' => $entries, ...$settings]);
    });
}

// ---- responses ----

function random_key(int $length = 8): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyz';
    $out = '';
    for ($i = 0; $i < $length; $i++) $out .= $chars[random_int(0, 25)];
    return $out;
}

// All responses for a poll, keyed by filename ("abcdefgh.json").
function load_results(string $name): array
{
    $out = [];
    foreach (glob(results_dir($name) . '/*.json') ?: [] as $file) {
        $doc = read_json($file);
        if (is_array($doc)) $out[basename($file)] = $doc;
    }
    return $out;
}

// Save one response, keeping only answers to this poll's entries.
function add_result(string $name, array $poll, array $post): void
{
    $result = [];
    foreach ($poll['entries'] ?? [] as $entry) {
        $id = $entry['id'];
        if (isset($post[$id]) && is_string($post[$id])) $result[$id] = $post[$id];
    }
    $result['_time'] = time();
    do {
        $path = results_dir($name) . '/' . random_key() . '.json';
    } while (file_exists($path));
    write_json($path, $result);
}

function valid_result_file(string $file): bool
{
    return preg_match('/^[a-z]{8}\.json$/D', $file) === 1;
}

// Deletes the responses' comments too.
function delete_results(string $name, array $files): int
{
    $count = 0;
    foreach ($files as $file) {
        if (!valid_result_file($file)) continue;
        $path = results_dir($name) . '/' . $file;
        if (is_file($path) && unlink($path)) $count++;
        $comments = comments_path($name, $file);
        if (is_file($comments)) unlink($comments);
    }
    return $count;
}
