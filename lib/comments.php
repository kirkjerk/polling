<?php
// Comments on responses, for polls that allow them. They live beside the responses:
//
// data/comments/<poll>/<response id>.json   [ { id, name, text, time }, ... ]  oldest first

const MAX_COMMENTS = 200; // per response, so nobody can fill the disk

function comments_path(string $name, string $file): string
{
    return data_path("comments/$name/$file");
}

// All of a poll's comments, keyed by response filename like load_results().
function load_comments(string $name): array
{
    $out = [];
    foreach (glob(data_path("comments/$name") . '/*.json') ?: [] as $path) {
        $list = read_json($path);
        if ($list) $out[basename($path)] = $list;
    }
    return $out;
}

// Change one response's comments: $fn gets the current list and returns the new one.
function change_comments(string $name, string $file, callable $fn): array
{
    return with_lock(data_path("comments/$name/.lock"), function () use ($name, $file, $fn) {
        $path = comments_path($name, $file);
        $list = array_values($fn(read_json($path, [])));
        write_json($path, $list);
        return $list;
    });
}

// Tidy what someone typed: valid text, trimmed, and at most $max characters.
function clean_text(string $raw, int $max): string
{
    $text = trim(str_replace("\r\n", "\n", $raw));
    if (!preg_match('/^.{0,' . $max . '}/us', $text, $m)) return ''; // not valid UTF-8
    return $m[0];
}
