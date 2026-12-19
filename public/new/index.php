<?php
// Step one of a new poll: pick a name and password. Then on to the editor.
//   new/?some-name      fills in the name
//   new/?copy=poll      starts with another poll's items and settings (but not its responses)
require __DIR__ . '/../../lib/bootstrap.php';

$copyOf = is_string($_GET['copy'] ?? null) ? safe_name($_GET['copy']) : '';
$source = null;
if ($copyOf !== '') {
    $source = load_poll($copyOf);
    if (!$source) bail("Can't find the poll $copyOf, sorry", 404);
    require_unlock($copyOf, $source, "new/?copy=$copyOf", 'To copy this poll, enter its admin password.');
}

$typed = $copyOf === '' ? poll_name_from_query() : '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typed = trim(post_str('name'));
    $name = safe_name($typed);
    $password = post_str('password');
    $entries = $source['entries'] ?? [['type' => 'heading', 'id' => 'aaaaaaaa', 'caption' => $typed]];

    if ($name === '') {
        $error = 'Please use some letters or numbers in the name.';
    } elseif ($password === '') {
        $error = 'Please pick an admin password.';
    } elseif (!create_poll($name, $password, $entries, !empty($source['adminview']))) {
        $error = "There's already a poll called $name. Please pick another name.";
    } else {
        unlock($name);
        redirect("edit/?$name");
    }
}

print_top('new poll');
?>
<h1>New poll</h1>
<?php if ($copyOf !== ''): ?>
<p>This will be a copy of <b><?= h($copyOf) ?></b>, without its responses.</p>
<?php endif; ?>

<form method="POST" class="form">
    <?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <p><label>Poll name<br><input name="name" value="<?= h($typed) ?>" required autofocus></label>
        <br><small>This goes in the link you'll share.</small></p>
    <p><label>Admin password<br><input name="password" type="password" autocomplete="new-password" required></label>
        <br><small>You'll need it to edit this poll on another device. It can't be recovered.</small></p>
    <button class="primary">Next: add your questions</button>
</form>
<?php print_footer();
