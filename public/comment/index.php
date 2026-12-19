<?php
// Called by the results page to add or delete a comment.
// Answers in JSON: {"comments": [...]} (the response's new list) or {"error": "..."}.
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') answer(['error' => 'Nothing to do.'], 405);

$name = safe_name(post_str('poll'));
$file = post_str('response');
$poll = load_poll($name);
if (!$poll || !valid_result_file($file) || !is_file(results_dir($name) . "/$file")) {
    answer(['error' => 'That response is gone.'], 404);
}
if (empty($poll['comments'])) answer(['error' => 'Comments are turned off for this poll.'], 403);

$unlocked = is_unlocked($name, $poll);
$locked = 'Please reload the page and enter the admin password.';

if (post_str('delete') !== '') {
    if (!$unlocked) answer(['error' => $locked], 403);
    $id = post_str('delete');
    answer(['comments' => change_comments($name, $file, fn($list) => array_filter($list, fn($c) => $c['id'] !== $id))]);
}

// If you can't see the results, you can't comment on them either.
if (!empty($poll['adminview']) && !$unlocked) answer(['error' => $locked], 403);

$text = clean_text(post_str('text'), 2000);
if ($text === '') answer(['error' => 'Please write something first.'], 400);

$comment = ['id' => random_key(), 'name' => clean_text(post_str('name'), 60), 'text' => $text, 'time' => time()];
$full = false;
$list = change_comments($name, $file, function ($list) use ($comment, &$full) {
    $full = count($list) >= MAX_COMMENTS;
    return $full ? $list : [...$list, $comment];
});
if ($full) answer(['error' => 'This response has too many comments already.'], 400);
answer(['comments' => $list]);
