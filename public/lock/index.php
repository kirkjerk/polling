<?php
// Make this browser forget a poll it had unlocked. The poll itself isn't touched.
require __DIR__ . '/../../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') lock(safe_name(post_str('name')));
redirect('');
