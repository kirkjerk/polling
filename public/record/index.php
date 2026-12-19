<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') bail('Nothing to record.', 405);

$name = safe_name(post_str('_id'));
$poll = load_poll($name);
if (!$poll) bail('Sorry, could not find that poll', 404);
if (!empty($poll['closed'])) bail('Poll is closed!');

add_result($name, $poll, $_POST);

print_top();
?>
<p>Thanks for your response!</p>
<?php if (empty($poll['adminview'])):
    $viewurl = app_url('view/?' . $name); ?>
    <p>You can view results for this poll at <a href="<?= h($viewurl) ?>"><?= h($viewurl) ?></a></p>
<?php endif; ?>
<?php print_footer();
