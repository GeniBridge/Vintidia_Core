# Vintidia Core (dev.vintidia.com)

The core + plugins system (founder request 2026-12-07: "Vintidia_Core … plugins structure that can install on any customer later"). dev.vintidia.com is the test installation. Created from /srv/dashboard_starter; design rules in DESIGN.md, plan in docs/ (only the founder decides items in docs/DECISIONS.md).

- Engine: src/app/Modules (Modules = found plugins + state + connection points, Manager = install/enable/disable/update/uninstall, ModuleServiceProvider = base class). Middleware `module:<name>` gives 404 while a plugin is off.
- A plugin never touches another plugin's tables; tables only in its own migrations, prefixed by its name for new plugins; every route ->can(); every text through __() with lang/ar.json and it.json in the plugin.
- Sidebar: Dashboard, then each plugin's own menu (`menu('own', …)`, sub menu when 2+ links, place in module.json "menu"), then core groups Users / Tools / Settings (Modules::CORE_MENU). Dashboard cards: each person orders and hides their own (users.dashboard); plugin cards have an id (= view name) and a title.
- Zip upload (System → Plugins): PluginInspector checks everything (format, archive safety, files, code safety, ClamAV, compatibility); any failed check = no install and the upload is deleted (founder: no warnings, pass or fail). PluginInstaller installs into config('core.plugins_path'), keeps the old files until an update works, refreshes cached routes. ClamAV container `clamav` (docker/clamav), CLAMAV_HOST in .env.
- Other systems: src/app/Sdk (docs/SDK.md; founder 2026-12-14). Plugins use only Connect::to('<plugin>.<connection>'), webhook() and api(); the inspector refuses Http/curl and reading stored secrets. connections.manage is Super admin only. API addresses need ->middleware('scope:…').
- Developer mode: config('core.dev') from CORE_DEV_MODE in .env only; on at dev.vintidia.com, never on a customer system. docker/dev = kit for a developer's computer; examples/Rates = example plugin (keep it passing module:check).
- Core permissions: src/app/Admin/Perms.php (System only); plugin permissions come from providers. `modules.manage` is Super admin only.
- Languages: built-in en/ar/it in lang/*.json and each plugin's lang/; added languages (System → Languages) in config('core.lang_path')/<code>.json, translated by hand only; any language (built-ins too) can be switched off except the default (setting language_default; built-ins off in setting languages_off; Languages::default()/all()/switch()): the founder does not want automatic translation (no ANTHROPIC_API_KEY, no translation API). New texts need ar and it in the code; added languages pick them up as "Not translated".
- Show only real data. Never invent business data, tax rates, payment providers or sample records.
- Secrets: .env and .admin-pass (mode 600). Never print or commit them.
- Before deploy: back up data/database.sqlite. After changes: run the tests (README.md) and check in the browser (EN, AR, phone).
