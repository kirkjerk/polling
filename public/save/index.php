<?php
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') bail('Nothing to save.', 405);

$name = safe_name(post_str('name'));
$password = post_str('password');
$guts = json_decode(post_str('guts'), true);

if ($name === '') bail('Please go back and give the poll a name (letters, numbers, - or _).', 400);
if ($password === '') bail('Please go back and set an admin password.', 400);
if (!is_array($guts)) bail('Something went wrong reading the poll. Please go back and try again.', 400);

$status = save_poll(
    $name,
    $password,
    clean_entries($guts['entries'] ?? []),
    post_str('adminview') !== '',
    post_str('closed') !== ''
);

print_top();

if ($status === 'denied') {
?>
    <h2>Can't Update</h2>
    <p>Either another poll exists with that name or you got the wrong password.</p>
    <p>Please go back and try again.</p>
<?php
    print_footer();
    exit;
}

$url = app_url('?' . $name);
$editurl = app_url('edit/?' . $name);
$viewurl = app_url('view/?' . $name);
?>
<h2><?= $status === 'created' ? 'Poll Created!' : 'Poll Updated!' ?></h2>

<p>Share this link for the poll: <a href="<?= h($url) ?>"><?= h($url) ?></a>
    <button onclick="navigator.clipboard.writeText(<?= h(js_json($url)) ?>)">click to copy</button></p>

<p>You can edit this poll at <a href="<?= h($editurl) ?>"><?= h($editurl) ?></a></p>

<p>You can view results for this poll at <a href="<?= h($viewurl) ?>"><?= h($viewurl) ?></a></p>
<?php print_footer();
