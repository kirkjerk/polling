<?php
require __DIR__ . '/../lib/bootstrap.php';

$name = poll_name_from_query();

// ---- home page ----
if ($name === '') {
    print_top();
?>
    <h1><?= h($CONFIG['app_name']) ?></h1>

    <p>The quickest way to setup an online poll or survey.</p>

    <p>No account or signup needed! Just add the questions, pick a poll name, set an admin password, and get a shareable link.</p>

    <form action="edit/" method="GET">
        <button>make a new poll</button>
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
<script>
    window.poll = <?= js_json(public_poll($poll)) ?>;
    document.addEventListener('DOMContentLoaded', () => redrawPoll(true));
</script>

<form method="POST" action="record/">
    <input type="hidden" name="_id" value="<?= h($name) ?>">
    <div id="poll"></div>
    <br><br><button>Submit Response</button>
</form>
<?php print_footer();
