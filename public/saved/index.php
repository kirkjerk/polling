<?php
// Where the editor goes after saving: the links to share.
require __DIR__ . '/../../lib/bootstrap.php';

$name = poll_name_from_query();
$poll = load_poll($name);
if (!$poll) bail('Sorry, could not find that poll', 404);
require_unlock($name, $poll, "saved/?$name", 'To manage this poll, enter its admin password.');

$links = [
    'Take this poll link' => app_url("?$name"),
    'View poll results link' => app_url("view/?$name"),
];
print_top("saved $name");
?>
<h1>Poll saved!</h1>

<?php if (!empty($poll['closed'])): ?>
<p>It's closed right now, so nobody can respond. To open it, untick "Poll is closed" in the editor.</p>
<?php endif; ?>

<?php foreach ($links as $label => $url): ?>
<p><?= $label ?>:<br><a class="savedlink" href="<?= h($url) ?>"><?= h($url) ?></a>
    <button type="button" class="copylink" onclick="navigator.clipboard.writeText(<?= h(js_json($url)) ?>); this.textContent = 'Copied!'">Copy Link</button></p>
<?php endforeach; ?>

<form action="../edit/" method="GET">
    <button class="primary" name="<?= h($name) ?>">Return to Editing</button>
</form>
<?php print_footer();
