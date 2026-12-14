# Vintidia Core

One core for every Vintidia product and customer, with **plugins** that can be installed, switched off, switched on, updated and uninstalled. Test installation: **https://dev.vintidia.com** (container `vintidia_core`).

Built from `/srv/dashboard_starter` (same design, Vintidia brand kit light version). Plan and rules: [docs/](docs/README.md).

## Plugins

A plugin is a folder in `src/modules/` (see [docs/PLUGINS.md](docs/PLUGINS.md)):

```
src/modules/Projects/
  module.json                  name, version, core versions, requires, conflicts, industries, provider
  ProjectsServiceProvider.php  what it adds: pages, permissions, menu, dashboard, search
  routes.php  Http/  Models/  resources/views/  lang/ar.json it.json
  database/migrations/         only this plugin's tables (run on install, removed on uninstall)
  tests/  CHANGELOG.md
```

| Action | Page (System → Plugins, Super admin) | Command |
|---|---|---|
| List | ✓ | `php artisan module:list` |
| Install (required plugins first) | Install | `module:install projects` |
| Switch off (data kept, pages 404) | Switch off | `module:disable projects` |
| Switch on | Switch on | `module:enable projects` |
| Update (backup, new migrations) | Update | `module:update [projects]` (also runs on every container start) |
| Uninstall (typed name, backup, tables and permissions removed) | bin icon | `module:uninstall projects` |
| New plugin from the Projects template | — | `module:make Customers` (in the source, then rebuild) |

**Upload a zip** on the same page: the plugin is checked first (format, missing files, code safety, viruses with ClamAV, compatibility). Any problem blocks the install and deletes the upload. Details: [docs/PLUGINS.md §11](docs/PLUGINS.md). ClamAV runs as container `clamav` (`docker/clamav/docker-compose.yml`).

Commands run inside the container: `docker exec -u www-data vintidia_core php artisan module:list`.
Backups made before update and uninstall: `data/backups/`.

## Other systems and Developer mode

Plugins work with other systems only through the connection SDK: **Tools → Connections** holds the sign-in details, the log and the API keys. Guide for developers: [docs/SDK.md](docs/SDK.md). Example plugin: `examples/Rates`.

Developer mode (`CORE_DEV_MODE=true` in `.env`, then recreate the container) adds **Tools → Developer**, draft uploads and practice connections. Never on a system with real customers. On your own computer: `./docker/dev/start.sh`.

## Connected plugins

Outside developers never upload code. They download our SDK (`sdk/php`), run their plugin on their own computer and see it here under Tools → Connected plugins. How it works: [docs/APPS.md](docs/APPS.md).

## Languages

English, Arabic and Italian come with the code. Any other language is added per installation from **System → Languages** (permission `languages.manage`), with no code change:

1. Choose a language from the list (French, Spanish, German; the list is `Languages::CATALOGUE`) and add it. It starts **off**.
2. Translate by hand in the editor (tabs *Not translated* / *All texts*, search, 40 texts per page). Texts not translated yet appear in English. There is no automatic translation (founder decision, 7 Dec 2026).
3. Switch it on: everyone can choose it in the language menu.

- Only languages that are **on** are offered in the language menus. English, Arabic and Italian can be switched off too.
- One **default** language (English at first, *Make default* to change): always on, used before sign-in, for new users and for anyone whose language is switched off. It cannot be switched off or removed.
- Texts of the core and of every plugin are included; a new plugin's texts show up as "Not translated".
- Translations are saved in `data/storage/app/lang/<code>.json` (kept outside the code, so updates do not overwrite them).
- A translation that loses a placeholder (`:name`) or a plural part (`a|b`) is refused.

## Run

- Deploy: back up `data/database.sqlite`, then `docker compose up -d --build`.
- Tests (in-memory database): `docker run --rm -v "$PWD/src":/app -v "$PWD/examples":/examples:ro -w /app --entrypoint sh intellnix-php:8.4 -c 'composer dump-autoload -q && vendor/bin/phpunit'`
- Admin: `administration@vintidia.com`, password in `.admin-pass` (mode 600; never print or commit).
