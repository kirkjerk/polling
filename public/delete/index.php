<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') bail('Nothing to delete.', 405);

$name = safe_name(post_str('filename'));
$poll = load_poll($name);
if (!$poll) bail('Sorry, could not find that poll', 404);
if (!is_unlocked($name, $poll)) bail('Please unlock this poll from its results page first.', 403);

// Checkboxes are named after the result file, "abcdefgh.json". PHP turns the "." in a
// POST field name into "_", so map them back.
$files = [];
foreach ($_POST as $key => $val) {
    if (preg_match('/^([a-z]{8})_json$/', (string) $key, $m) && $val) $files[] = $m[1] . '.json';
}
$count = delete_results($name, $files);

print_top();
?>
<p>Deleted <?= $count ?> response<?= $count === 1 ? '' : 's' ?>. <a href="../view/?<?= h($name) ?>">Return to Results</a></p>
<?php print_footer();
