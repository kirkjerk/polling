<?php
// Called by the editor's Save button. Answers in JSON: {"ok": true} or {"error": "..."}.
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') answer(['error' => 'Nothing to save.'], 405);

$name = safe_name(post_str('name'));
$poll = load_poll($name);
if (!$poll) answer(['error' => 'That poll is gone.'], 404);
if (!is_unlocked($name, $poll)) answer(['error' => 'locked'], 403);

$entries = json_decode(post_str('entries'), true);
if (!is_array($entries)) answer(['error' => 'The poll did not arrive in one piece.'], 400);

update_poll($name, clean_entries($entries), [
    'adminview' => post_str('adminview') === '1',
    'comments' => post_str('comments') === '1',
    'closed' => post_str('closed') === '1',
]);
answer(['ok' => true]);
