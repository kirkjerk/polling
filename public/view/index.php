<?php
require __DIR__ . '/../../lib/bootstrap.php';

$name = poll_name_from_query();
$poll = load_poll($name);
if (!$poll) bail('Sorry, could not find that poll', 404);

// view/?name&admin asks for the password even if the results are public
if (!empty($poll['adminview'])) {
    require_unlock($name, $poll, "view/?$name", 'Only the admin can see these results.');
} elseif (isset($_GET['admin'])) {
    require_unlock($name, $poll, "view/?$name", 'To manage these responses, enter the admin password.');
}
$unlocked = is_unlocked($name, $poll);

print_top("results: $name");
?>
<script src="../js/view.js"></script>
<?php if (!empty($poll['comments'])): ?>
<script src="../js/comments.js"></script>
<script>
    const pollName = <?= js_json($name) ?>;
    const isAdmin = <?= js_json($unlocked) ?>;
    const comments = <?= js_json((object) load_comments($name)) ?>;
    document.addEventListener('DOMContentLoaded', setUpComments);
</script>
<?php endif; ?>
<script>
    const results = <?= js_json((object) load_results($name)) ?>;
    const poll = <?= js_json(public_poll($poll)) ?>;
    document.addEventListener('DOMContentLoaded', showResults);
</script>

<h1 id="polltitle"></h1>
<form method="POST" action="../delete/">
    <table id="results" class="results"></table>
    <br><br>
    <div id="rcv-results"></div>

    <br><br>
<?php if ($unlocked): ?>
    <details>
        <summary onclick="toggleDeletes(this.parentElement.open)">delete responses</summary>
        <p>Tick the responses to delete in the table above.</p>
        <input name="filename" type="hidden" value="<?= h($name) ?>">
        <button>Delete ticked responses</button>
    </details>
    <p class="links"><a href="../edit/?<?= h($name) ?>">Edit this poll</a></p>
<?php else: ?>
    <p class="links"><a href="?<?= h($name) ?>&amp;admin">Admin</a></p>
<?php endif; ?>
</form>

<?php if (!empty($poll['comments'])): ?>
<dialog id="commentbox" aria-labelledby="commenttitle">
    <div class="dialoghead">
        <h2 id="commenttitle">Comments</h2>
        <button type="button" id="closecomments" class="closebutton" aria-label="close">&times;</button>
    </div>
    <div id="commentlist"></div>
    <button type="button" id="addcomment">Add comment</button>
    <form id="commentform">
        <p><label class="field">Your name (optional)<input name="name" maxlength="60" autocomplete="name"></label></p>
        <p><label class="field">Add a comment<textarea name="text" rows="3" maxlength="2000" required></textarea></label></p>
        <p id="commenterror" class="error" role="alert"></p>
        <button class="primary">Post comment</button>
    </form>
</dialog>
<?php endif; ?>
<?php print_footer();
