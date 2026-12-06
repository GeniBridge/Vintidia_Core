# Vintidia Center — os.vintidia.com

Signed-in control center for Vintidia: dashboard, projects, countries (tax, payment methods, company details, each with its own values or the default), users, multiple roles and permissions, activity log, settings.

- Code: `src/` (Laravel 13, Blade, Bootstrap 5 / Tabler). Data: `data/` (SQLite, storage), not in git.
- Deploy: `docker compose up -d --build` (container `vintidia_os`, network `srv_frontend`). The proxy config is `/srv/docker/nginx/conf.d/vintidia-os.conf`.
- Base image: `intellnix-php:8.4` (PHP 8.4 + nginx + supervisor), shared with intellnix.com; build it from `docker/base.Dockerfile` if it is missing.
- Tests: `docker run --rm -v $PWD/src:/app -w /app intellnix-php:8.4 php artisan test` (in-memory database).
- First administrator: `docker exec -u www-data vintidia_os php artisan admin:create <email> --file=/data/pw`, then move the password to `.admin-pass` (mode 600) and delete /data/pw.
