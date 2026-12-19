<?php
require __DIR__ . '/../../lib/bootstrap.php';

$name = poll_name_from_query();
$poll = load_poll($name); // null for a new poll; edit/?newname starts one with that name filled in

$pollToLoad = $poll
    ? public_poll($poll)
    : ['entries' => [['type' => 'heading', 'id' => 'aaaaaaaa', 'caption' => 'Your Title']]];

print_top($name !== '' ? "edit $name" : 'new poll');
?>
<h1><?= h($CONFIG['app_name']) ?></h1>

<p>This is how your poll will look. Tap a question to change it, or drag &#x2630; to move it.</p>

<div id="questions"></div>

<p><b>Add:</b> <span id="adders"></span></p>

<form id="saveform" action="../save/" method="POST">
    <input type="hidden" id="guts" name="guts">
    <h2>Save poll</h2>
    <p><label>poll name: <input name="name" value="<?= h($name) ?>" required></label></p>
    <p><label>admin password: <input name="password" type="password" required></label></p>
    <p><label><input name="adminview" type="checkbox" <?= !empty($poll['adminview']) ? 'checked' : '' ?>> Only admin can see results</label></p>
    <p><label><input name="closed" type="checkbox" <?= !empty($poll['closed']) ? 'checked' : '' ?>> Poll is closed</label></p>
    <button>save poll</button>
</form>

<script src="../js/editor.js"></script>
<script>
    startEditor(<?= js_json($pollToLoad) ?>);
</script>
<?php print_footer();
