<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = safe_name(post_str('filename'));
} else {
    $name = poll_name_from_query();
}

$poll = load_poll($name);
if (!$poll) bail('Sorry, could not find that poll', 404);

// Admin-only results need the password (sent by POST from the form below).
if (!empty($poll['adminview'])) {
    $ok = $_SERVER['REQUEST_METHOD'] === 'POST' && poll_password_ok($name, $poll, post_str('password'));
    if (!$ok) {
        print_top("results: $name");
        if ($_SERVER['REQUEST_METHOD'] === 'POST') echo "<p>Wrong password.</p>\n";
?>
        <form method="POST">
            <p>Results are Admin Only</p>
            <input type="hidden" name="filename" value="<?= h($name) ?>">
            <label>admin password: <input type="password" name="password"></label>
            <button>See Results</button>
        </form>
<?php
        print_footer();
        exit;
    }
}

print_top("results: $name");
?>
<script src="../js/view.js"></script>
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
    <details>
        <summary onclick="toggleDeletes(this.parentElement.open)">admin mode</summary>
        <br><br>
        You can select entries for deletion with checkboxes above or <a href="../edit/?<?= h($name) ?>">edit this poll</a><br><br>
        <input name="filename" type="hidden" value="<?= h($name) ?>">
        <label>password: <input type="password" name="password"></label>
        <button>remove entries</button>
    </details>
</form>
<?php print_footer();
