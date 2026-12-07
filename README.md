# Dashboard starter

The design and base of the Vintidia Center (os.vintidia.com), without the Vintidia business parts, ready to start any new admin dashboard.

**What is included**

- Sign-in page: flat card with shadow, logo and tagline centred, fits every screen.
- Layout: sidebar with logo and tagline, collapsible menu groups (remembered), search with Ctrl K, language menu, user card, thin loading bar.
- Dashboard: page header, KPI tiles, activity chart (7/14/30 days), setup checklist with progress ring, table, status bar, team, activity timeline.
- Users, roles and permissions (roles add up, nobody can give more than they have, last Super admin protected), activity log, settings, account page, search.
- Example module **Projects** (list, add, edit, delete) to copy for new lists.
- English, Arabic (right to left) and Italian; each user keeps their own language.
- Fonts served from the site (Montserrat, Alexandria). No Google requests.
- 15 tests, Docker image, nginx proxy template.

Stack: Laravel 13, Blade, Bootstrap 5 / Tabler, Vite, SQLite. Base image `intellnix-php:8.4` (PHP 8.4 + nginx + supervisor); build it from `docker/base.Dockerfile` if it is missing.

## Start a new project

```sh
/srv/dashboard_starter/new-project.sh /srv/acme_os os.acme.com "Acme" "Smart tools for growing teams"
```

The script copies the starter (no data, no secrets), writes `.env` (mode 600) with a new key, and `docker/proxy.conf`. It prints the next steps: DNS, proxy and certificate, brand, `docker compose up -d --build`, first admin.

## Make it yours

| What | Where |
|---|---|
| Name and tagline | `.env`: `BRAND_NAME`, `BRAND_TAGLINE` (translations of the tagline in `src/lang/*.json`) |
| Colours | `src/resources/css/theme.css`: ink, accent (with their `-rgb` values) |
| Logo | `src/resources/views/brand/logo.blade.php` (sidebar) and `lockup.blade.php` (sign-in). Default: a letter mark with the name |
| Favicon | `src/public/favicon.svg` |
| Fonts | `src/resources/css/fonts.css` and `--brand-font` in `theme.css` |
| Languages | `src/app/Support/Languages.php` + `src/lang/<code>.json` |
| Menu | `src/resources/views/admin/layout.blade.php` (groups "Workspace" and "System") |
| Permissions | `src/app/Admin/Perms.php`; default roles in the first migration |

## Add a module (copy Projects)

1. Migration and model (`app/Models/Project.php`).
2. Controller (`app/Http/Controllers/Admin/ProjectController.php`) and routes in `routes/admin.php`, each with `->can('…')`.
3. Permissions row in `app/Admin/Perms.php`.
4. Views `admin/projects.blade.php` (list) and `admin/project.blade.php` (form).
5. Menu link in `layout.blade.php`, search in `PanelController::search` if useful.
6. Every text through `__()` with Arabic and Italian in `lang/ar.json`, `lang/it.json`.
7. Tests in `tests/Feature/AdminTest.php` (permissions, pages open in every language).

The design rules and components are in [DESIGN.md](DESIGN.md).

## Plan: core + plugins

The starter is planned to become one core with plugins that can be installed and uninstalled, editions per industry, and separate data per customer. Documentation (plan, not built yet): [docs/README.md](docs/README.md).

## Commands

- Tests (in-memory database): `docker run --rm -v $PWD/src:/app -w /app intellnix-php:8.4 vendor/bin/phpunit`
- Assets: `docker run --rm -v $PWD/src:/app -w /app node:22-alpine sh -c "npm ci && npm run build"`
- Deploy: back up `data/database.sqlite`, then `docker compose up -d --build`.
- First admin: `docker exec -u www-data <container> php artisan admin:create <email> --file=/data/pw`, then move the password to `.admin-pass` (mode 600).
