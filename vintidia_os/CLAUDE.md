# Vintidia Center (os.vintidia.com)

Laravel 13 + Blade dashboard, Bootstrap 5 (Tabler), Vintidia brand kit LIGHT version (/srv/Vintidia-brand-kit): white, navy #121A2B, green #3DFF8B, Montserrat, logo with capital "V". No gradients or green "smoke".
Started 2026-12-06 from the intellnix.com admin (/srv/intellnix_laravel), with the website parts removed. The two projects are separate: different database, container and domain.

- The whole site is signed in: routes/admin.php at the root (no /admin prefix). Cookie vintidia_os, path /.
- Permissions: src/app/Admin/Perms.php, checked with Gate::before → User::allows(). Roles add up (many per user).
- Countries / projects: tax, payment methods, company details, resolved project → country → default (src/app/Support/Markets.php).
- Show only real data. Never invent tax rates, payment providers, company details or sample projects.
- Secrets: .env and .admin-pass (mode 600). Never print or commit them.
- Run the tests before deploying (in-memory database) and back up data/database.sqlite first.
