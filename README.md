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

Commands run inside the container: `docker exec -u www-data vintidia_core php artisan module:list`.
Backups made before update and uninstall: `data/backups/`.

## Run

- Deploy: back up `data/database.sqlite`, then `docker compose up -d --build`.
- Tests (in-memory database): `docker run --rm -v "$PWD/src":/app -w /app --entrypoint sh intellnix-php:8.4 -c 'composer dump-autoload -q && vendor/bin/phpunit'`
- Admin: `administration@vintidia.com`, password in `.admin-pass` (mode 600; never print or commit).
