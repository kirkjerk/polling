<?php
require __DIR__ . '/../lib/bootstrap.php';

$name = poll_name_from_query();

// ---- home page ----
if ($name === '') {
    $mine = my_polls();
    print_top();
?>
<?php if ($mine): ?>
    <h1>My polls</h1>
    <?php foreach ($mine as $pollname => $poll):
        $pollname = (string) $pollname;
        $count = count(load_results($pollname)); ?>
    <div class="mypoll">
        <div><a class="mypollname" href="?<?= h($pollname) ?>"><?= h($pollname) ?></a>
            <small><?= $count ?> response<?= $count === 1 ? '' : 's' ?><?= !empty($poll['closed']) ? ', closed' : '' ?></small></div>
        <div class="links">
            <a href="edit/?<?= h($pollname) ?>">Edit</a>
            <a href="view/?<?= h($pollname) ?>">Results</a>
            <a href="new/?copy=<?= h($pollname) ?>">Copy</a>
            <form action="lock/" method="POST"><button class="textbutton" name="name" value="<?= h($pollname) ?>">Lock</button></form>
        </div>
    </div>
    <?php endforeach; ?>
    <p><small>These are the polls you've made or unlocked in this browser. Locking one takes it off the list until you enter its password again.</small></p>
<?php endif; ?>

    <?php $h = $mine ? 'h2' : 'h1'; // smaller if it's below "My polls" ?>
    <<?= $h ?>>The quickest way to set up an online poll or survey</<?= $h ?>>

    <p>No account or signup needed! Just pick a poll name and an admin password, add the questions, and share the link.</p>

    <form action="new/" method="GET">
        <button class="primary">Make a new poll</button>
    </form>

    <h2>Overview video:</h2>
    <iframe width="560" height="315" src="https://www.youtube.com/embed/xBJH-UT6ISw?si=R-w4dFD2z-4v_swZ" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>

    <br><br><i><a href="https://github.com/kirkjerk/polling">view on github</a></i>
<?php
    print_footer();
    exit;
}

// ---- take a poll ----
$poll = load_poll($name);
if (!$poll) bail("Can't find the poll $name, sorry", 404);
if (!empty($poll['closed'])) bail('Poll is closed!');

print_top();
?>
<form method="POST" action="record/">
    <input type="hidden" name="_id" value="<?= h($name) ?>">
    <div id="poll"></div>
    <button class="primary">Submit Response</button>
</form>
<script>
    drawPoll(<?= js_json($poll['entries'] ?? []) ?>);
</script>
<?php print_footer();
