# Vintidia Core (dev.vintidia.com)

The core + plugins system (founder request 2026-12-07: "Vintidia_Core … plugins structure that can install on any customer later"). dev.vintidia.com is the test installation. Created from /srv/dashboard_starter; design rules in DESIGN.md, plan in docs/ (only the founder decides items in docs/DECISIONS.md).

- Engine: src/app/Modules (Modules = found plugins + state + connection points, Manager = install/enable/disable/update/uninstall, ModuleServiceProvider = base class). Middleware `module:<name>` gives 404 while a plugin is off.
- A plugin never touches another plugin's tables; tables only in its own migrations, prefixed by its name for new plugins; every route ->can(); every text through __() with lang/ar.json and it.json in the plugin.
- Core permissions: src/app/Admin/Perms.php (System only); plugin permissions come from providers. `modules.manage` is Super admin only.
- Show only real data. Never invent business data, tax rates, payment providers or sample records.
- Secrets: .env and .admin-pass (mode 600). Never print or commit them.
- Before deploy: back up data/database.sqlite. After changes: run the tests (README.md) and check in the browser (EN, AR, phone).
