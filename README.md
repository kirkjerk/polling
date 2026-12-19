# polling
minimalist online polling and surveys

It is meant to be trivially deployable in PHP and vanilla.js,
using the filesystem as a rough NoSQL database. No framework, no build step,
no database server.

## run it locally

```
php -S localhost:8000 -t public
```

Then open http://localhost:8000. Polls are saved under `data/`, which git ignores.

## layout

```
public/               the webroot: the only part the web should see
lib/                  shared PHP includes
data/                 default place for JSON data (contents are never committed)
config.example.php    default settings
config.local.php      your own settings (optional, never committed)
```

Polls are stored as `meta/<poll>.json`, and each response as `results/<poll>/<id>.json`.

## deploy it

Needs PHP 8.0 or later.

1. Clone the repo somewhere outside the webroot, and point (or symlink) a web folder at `public/`.
2. Make a data directory outside the webroot that the webserver can write to.
   The app creates the folders inside it.
3. Copy `config.example.php` to `config.local.php` and edit it:
   - `data_dir`: the directory you just made
   - `app_name`: shown at the top of pages
   - `base_path`: the URL path of the app, e.g. `/polling/`. Leave it empty to detect it.

To update, `git pull`.

## upgrading from the old `src/` version

The data layout hasn't changed, so point `data_dir` at the old `DATAROOT` (or a copy of it).
Old admin passwords still work. Each one is rehashed the first time it's used, and the old
code can't read the new hash, so keep a backup if you might want to go back.
