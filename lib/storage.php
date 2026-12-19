<?php
// JSON-on-filesystem helpers.

function read_json(string $path, $default = null)
{
    if (!is_file($path)) return $default;
    $raw = file_get_contents($path);
    return json_decode($raw, true) ?? $default;
}

// Atomic write: write a temp file, then rename over the target.
// rename() is atomic on the same filesystem, so readers never see half a file.
function write_json(string $path, $data): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $tmp = $path . '.tmp.' . getmypid();
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($tmp, $json . "\n") === false) {
        throw new RuntimeException("could not write $path");
    }
    rename($tmp, $path);
}

// All *.json docs in a directory, decoded.
function read_json_dir(string $dir): array
{
    $out = [];
    foreach (glob(rtrim($dir, '/') . '/*.json') ?: [] as $file) {
        $doc = read_json($file);
        if (is_array($doc)) $out[] = $doc;
    }
    return $out;
}

// Run $fn while holding an exclusive lock (serializes read-modify-write cycles).
function with_lock(string $lockFile, callable $fn)
{
    $dir = dirname($lockFile);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $fh = fopen($lockFile, 'c');
    flock($fh, LOCK_EX);
    try {
        return $fn();
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}
