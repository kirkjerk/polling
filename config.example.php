<?php
// Copy to config.local.php and adjust. config.local.php is gitignored.
return [
    // absolute path to the JSON data directory (outside the webroot)
    'data_dir' => __DIR__ . '/data',

    // name shown at the top of pages
    'app_name' => 'kirk.is/polling',

    // URL path of the app root, e.g. '/polling/'. Leave empty to detect it.
    'base_path' => '',
];
