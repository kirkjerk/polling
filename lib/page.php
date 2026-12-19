<?php
// Page chrome shared by every HTML page.

function print_top(string $title = ''): void
{
    global $CONFIG;
    $base = h(base_path());
    $title = $title !== '' ? "$title · " . $CONFIG['app_name'] : $CONFIG['app_name'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        // Stop iPhones and iPads zooming in when you tap a text field. They still allow pinch
        // zoom with this set, but Android doesn't, so it's only for Apple's touch devices.
        if (/iPhone|iPad|iPod/.test(navigator.userAgent) || (/Mac/.test(navigator.userAgent) && navigator.maxTouchPoints > 1)) {
            document.querySelector('meta[name=viewport]').content += ', maximum-scale=1';
        }
    </script>
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="<?= $base ?>css/polling.css">
    <script src="<?= $base ?>js/Sortable.min.js"></script>
    <script src="<?= $base ?>js/questions.js"></script>
</head>
<body>
<header>
    <div class="headerline">
        <a class="sitename" href="<?= $base ?>"><?= h($CONFIG['app_name']) ?></a>
        <a class="tagline" href="<?= $base ?>">Make your own poll or survey</a>
    </div>
</header>
<div class="content">
<?php
}

function print_footer(): void
{
    echo "</div>\n</body>\n</html>\n";
}

// Print a message page and stop.
function bail(string $message, int $status = 200): void
{
    http_response_code($status);
    print_top();
    echo '<p>' . h($message) . "</p>\n";
    print_footer();
    exit;
}
