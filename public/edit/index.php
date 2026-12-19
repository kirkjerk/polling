<?php
require __DIR__ . '/../../lib/bootstrap.php';

$name = poll_name_from_query();
$poll = load_poll($name);
if (!$poll) redirect($name === '' ? 'new/' : "new/?$name");
require_unlock($name, $poll, "edit/?$name", 'To edit this poll, enter its admin password.');

$url = app_url("?$name");
print_top("edit $name");
?>
<h1><?= h($name) ?></h1>

<p>Share this link: <a href="<?= h($url) ?>"><?= h($url) ?></a>
    <button type="button" class="textbutton" onclick="navigator.clipboard.writeText(<?= h(js_json($url)) ?>); this.textContent = 'copied!'">copy link</button></p>
<p class="links"><a href="../view/?<?= h($name) ?>">See results</a> <a href="../new/?copy=<?= h($name) ?>">Copy this poll</a></p>

<p>This is how your poll will look. Tap an item to change it, or drag &#x2630; to move it.</p>

<div id="questions"></div>
<div id="undo" role="status" hidden>Item deleted. <button type="button" class="textbutton">Undo</button></div>

<button type="button" id="additem">+ Add item</button>

<dialog id="picker" aria-labelledby="pickertitle">
    <h2 id="pickertitle">Add item</h2>
    <div id="samples"></div>
    <button type="button" id="cancelpick" class="textbutton">Cancel</button>
</dialog>

<div id="settings">
    <h2>Settings</h2>
    <p><label><input id="adminview" type="checkbox" <?= !empty($poll['adminview']) ? 'checked' : '' ?>> Only admin can see results</label></p>
    <p><label><input id="closed" type="checkbox" <?= !empty($poll['closed']) ? 'checked' : '' ?>> Poll is closed</label></p>
</div>

<div id="savebar">
    <span id="savestatus" role="status"></span>
    <button type="button" id="save" class="primary">Save</button>
</div>

<script src="../js/editor.js"></script>
<script>
    startEditor(<?= js_json($name) ?>, <?= js_json($poll['entries'] ?? []) ?>);
</script>
<?php print_footer();
