<?php
require __DIR__ . '/../../lib/bootstrap.php';

$name = poll_name_from_query();
$poll = load_poll($name); // null for a new poll; edit/?newname starts one with that name filled in

// edit/?copy=somepoll starts a new poll with the same questions, but no name, password or responses
$copyOf = '';
if (is_string($_GET['copy'] ?? null) && $_GET['copy'] !== '') {
    $copyOf = safe_name($_GET['copy']);
    $poll = load_poll($copyOf);
    if (!$poll) bail("Can't find the poll $copyOf, sorry", 404);
    $poll['closed'] = false;
    $name = '';
}

$pollToLoad = $poll
    ? public_poll($poll)
    : ['entries' => [['type' => 'heading', 'id' => 'aaaaaaaa', 'caption' => 'Your Title']]];

print_top($name !== '' ? "edit $name" : 'new poll');
?>
<h1><?= h($CONFIG['app_name']) ?></h1>

<?php if ($copyOf !== ''): ?>
<p>This is a new copy of <b><?= h($copyOf) ?></b>. Give it its own name and password below.</p>
<?php elseif ($poll): ?>
<p><a href="?copy=<?= h($name) ?>">copy this poll</a></p>
<?php endif; ?>

<p>This is how your poll will look. Tap a question to change it, or drag &#x2630; to move it.</p>

<div id="questions"></div>
<div id="undo" role="status" hidden>Question deleted. <button type="button" class="textbutton">Undo</button></div>

<h2>Add a question</h2>
<div id="adders"></div>

<form id="saveform" action="../save/" method="POST">
    <input type="hidden" id="guts" name="guts">
    <h2>Save poll</h2>
    <p><label>Poll name<br><input name="name" value="<?= h($name) ?>" required></label></p>
    <p><label>Admin password<br><input name="password" type="password" required></label></p>
    <p><label><input name="adminview" type="checkbox" <?= !empty($poll['adminview']) ? 'checked' : '' ?>> Only admin can see results</label></p>
    <p><label><input name="closed" type="checkbox" <?= !empty($poll['closed']) ? 'checked' : '' ?>> Poll is closed</label></p>
    <button class="primary">Save poll</button>
</form>

<script src="../js/editor.js"></script>
<script>
    startEditor(<?= js_json($pollToLoad) ?>);
</script>
<?php print_footer();
