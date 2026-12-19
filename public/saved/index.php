<?php
// Where the editor goes after saving: links for sharing the poll and what to do next.
require __DIR__ . '/../../lib/bootstrap.php';

$name = poll_name_from_query();
$poll = load_poll($name);
if (!$poll) bail('Sorry, could not find that poll', 404);
require_unlock($name, $poll, "saved/?$name", 'To manage this poll, enter its admin password.');

$url = app_url("?$name");
print_top("saved $name");
?>
<h1>Poll saved!</h1>

<?php if (!empty($poll['closed'])): ?>
<p>It's closed right now, so nobody can respond. To open it, untick "Poll is closed" in the editor.</p>
<?php endif; ?>

<p>Share this link:<br><a href="<?= h($url) ?>"><?= h($url) ?></a></p>
<p><button type="button" class="primary" onclick="navigator.clipboard.writeText(<?= h(js_json($url)) ?>); this.textContent = 'Copied!'">Copy link</button></p>

<ul class="next">
    <li><a href="../view/?<?= h($name) ?>">See results</a></li>
    <li><a href="../edit/?<?= h($name) ?>">Keep editing</a></li>
    <li><a href="../new/?copy=<?= h($name) ?>">Make a new poll from this one</a></li>
</ul>
<?php print_footer();
