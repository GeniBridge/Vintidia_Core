# Dashboard starter

Base for every new admin dashboard (the user asked on 2026-12-07 to keep the Vintidia Center design "for all next projects"). Copy it with `./new-project.sh`; do not build new projects inside this folder.

Laravel 13 + Blade, Bootstrap 5 (Tabler). Design rules and components: DESIGN.md. Brand: `.env` (BRAND_NAME, BRAND_TAGLINE), `src/resources/css/theme.css`, `src/resources/views/brand/`.

- The whole site is signed in: routes/admin.php at the root. Permissions in src/app/Admin/Perms.php, checked with Gate::before → User::allows(). Roles add up.
- Projects is the example module: copy it for new lists (README.md, "Add a module").
- Every text through __() with Arabic and Italian; Arabic is right to left.
- Show only real data. Never invent business data, tax rates, payment providers or sample records.
- Secrets: .env and .admin-pass (mode 600) in each project. Never print or commit them.
- Tests: vendor/bin/phpunit on an in-memory database. When the starter changes, run them and build the assets.
- Plan for core + plugins (not built yet): docs/ (OVERVIEW, CORE, PLUGINS, EDITIONS, SEPARATION, ROADMAP, SAAS, DECISIONS). Follow PLUGINS.md rules when building; only the founder decides items in docs/DECISIONS.md.
