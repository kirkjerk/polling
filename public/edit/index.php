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

<div class="splitzones">
    <div id="editorzone">
        <h2>edit poll</h2>
        <div id="editor"></div>
        <b>add:</b>
        <div id="addNews"></div>
        <form action="../save/" method="POST">
            <textarea style="display:none;" id="guts" name="guts"></textarea>
            <h2>save poll</h2>
            <label>poll name: <input name="name" value="<?= h($name) ?>" required></label>
            <br><label>admin password: <input name="password" type="password" required></label>
            <br><label><input name="adminview" type="checkbox" <?= !empty($poll['adminview']) ? 'checked' : '' ?>>Only admin can see results</label>
            <br><label><input name="closed" type="checkbox" <?= !empty($poll['closed']) ? 'checked' : '' ?>>Poll is closed</label>
            <br><button>save poll</button>
        </form>
    </div>
    <div id="previewzone">
        <h2>poll preview</h2>
        <div id="poll" class="preview"></div>
    </div>
</div>

<div id="colorPickerModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%, -50%); background:white; border:1px solid #ccc; padding:20px; z-index:1000;">
    <button id="closeModal" style="position:absolute; top:10px; right:10px;">X</button>
    <h3>Pick a Color</h3>
    <div id="colorGrid"></div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        window.poll = <?= js_json($pollToLoad) ?>;
        redrawEditorAndPoll();
        addInAddNews(); // show "new" buttons to add things
    });
</script>
<?php print_footer();
