# Plugins

Specification for v1. Code samples show the intended shape; names may change during the build and this document will be updated.

## 1. Folder

```
src/modules/
  Crm/
    module.json                    manifest (§2)
    CrmServiceProvider.php         registers everything (§4)
    routes.php                     pages, each with ->can('crm.…')
    Http/Controllers/
    Models/
    Listeners/                     reactions to events (§5)
    database/migrations/           only this plugin's tables
    resources/views/               used as view('crm::customers')
    resources/svg/                 extra icons (optional)
    lang/ar.json it.json           translations of this plugin
    tests/                         tests of this plugin
    CHANGELOG.md
```

The folder name is the plugin's name in PascalCase; the manifest `name` is lower-case (`crm`).

## 2. Manifest: `module.json`

```json
{
  "name": "crm",
  "title": "CRM",
  "description": "Customers, contacts and notes",
  "version": "1.0.0",
  "core": ">=1.0 <2.0",
  "requires": { "files": ">=1.0" },
  "industries": ["all"],
  "conflicts": [],
  "provider": "Modules\\Crm\\CrmServiceProvider",
  "icon": "users"
}
```

| Field | Rule |
|---|---|
| `version` | Semantic versioning: MAJOR changes may need manual steps, MINOR adds features, PATCH fixes |
| `core` | The core versions this plugin works with; install is refused otherwise |
| `requires` | Other plugins and their versions; installed first, cannot be uninstalled while needed |
| `industries` | Tags used by editions, the sign-up plugin list and the Plugins page filter |
| `conflicts` | Plugins that cannot be installed together with this one |

Prices, plans and texts for customers are **not** in the manifest; they live in the portal catalogue (SAAS.md §3) so they change without a release. In a SaaS workspace, install and enable are also refused when the plugin is not in the workspace's entitlements.

## 3. Life cycle

```
 available ──install──▶ on ◀──enable── off
     ▲                   │──disable──▶   │
     └──── uninstall ────┴───────────────┘
```

| Action | Steps | Data |
|---|---|---|
| **Install** | Check core version and `requires` → run the plugin's migrations → add its permissions → state *on* → activity log entry | Tables created |
| **Disable** | State *off* → menu, routes, permissions, dashboard tiles, search and listeners are no longer loaded | **Kept** |
| **Enable** | State *on* | Back as before |
| **Update** | New version found → backup → run only the new migrations → record version | Kept and changed |
| **Uninstall** | Refused if another installed plugin requires it → confirm by typing the plugin name → backup (database file or export) → roll back its migrations → remove its permissions from roles → state *available* | **Deleted** (backup kept) |

Who: only Super admin, from System → Plugins or with `php artisan module:*`. Backups go to `data/backups/`. Every action is written to the activity log.

Role permissions of a disabled plugin stay in the role, so enabling it restores access. Uninstall removes them.

## 4. Connection points

The service provider registers the plugin with the core. It runs only when the plugin is *on*.

```php
class CrmServiceProvider extends ModuleServiceProvider   // App\Modules\ModuleServiceProvider
{
    public function boot(): void
    {
        $this->routes(__DIR__.'/routes.php');          // signed-in group + 404 while the plugin is off
        $this->views(__DIR__.'/resources/views');      // view('crm::customers')
        $this->translations(__DIR__.'/lang');

        $this->permissions('Workspace', ['Customers' => ['crm.view' => 'View', 'crm.edit' => 'Edit', 'crm.create' => 'Add', 'crm.delete' => 'Delete']]);
        $this->roleDefaults(['Manager' => ['crm.view', 'crm.edit', 'crm.create'], 'Viewer' => ['crm.view']]);
        $this->menu('own', 'All customers', '/crm', 'users', 'crm.view', 10);       // the plugin's own menu
        $this->menu('own', 'New customer', '/crm/new', 'plus', 'crm.create', 20);   // 2+ links: a sub menu
        $this->menu('settings', 'Customers', '/crm/settings', 'users', 'crm.settings'); // under Settings
        $this->action('New customer', '/crm/new', 'plus', 'crm.create');
        $this->kpi('Customers', 'users', '/crm', 'crm.view', fn () => [Customer::count(), Customer::where('created_at', '>=', now()->subDays(30))->count(), '']);
        $this->card('crm::dashboard.recent', 'crm.view', fn () => ['rows' => Customer::latest()->take(6)->get()], 'main', 50, 'Customers');
        $this->step('First customer', 'Add someone you work with', fn () => Customer::exists(), '/crm/new', 'crm.create');
        $this->search('Customers', 'users', 'crm.view', fn ($like) => Customer::where('name', 'like', $like)->take(12)->get()->map(fn ($c) => ['title' => $c->name, 'sub' => $c->email, 'url' => "/crm/{$c->id}"]));
    }
}
```

The working example is `src/modules/Projects/ProjectsServiceProvider.php`.

| Connection point | Adds | Core uses it in | Built |
|---|---|---|---|
| `permissions()` | Permission groups and rows | Roles page, permission checks | ✅ |
| `roleDefaults()` | Permissions given to existing roles (Manager, Viewer…) at install | Install | ✅ |
| `menu()`, `menuGroup()` | `own`: the plugin's own menu (title and icon from module.json; one link = single item, more = sub menu; `"menu": {"place": "top" \| "users" \| "tools" \| "settings", "order": 10}` in module.json says where it goes). `users`, `tools`, `settings`: a link in that core group. Another key: a new group | Sidebar | ✅ |
| `kpi()`, `card()`, `step()`, `action()` | Number tiles, cards (start column main or side, and a title; each person can move or hide a card), setup steps, top buttons; each checks its permission and shows real data only | Dashboard | ✅ |
| `search()` | A result group for the header search | Search page | ✅ |
| Settings pages | A settings page for the plugin | Settings | ⬜ |
| Notifications | Notification types (bell, e-mail) | Bell, e-mail | ⬜ |
| `webhook()`, `api()`, `Connect::to()` | Work with other systems: events in, API addresses, calls out ([SDK.md](SDK.md)) | `/hooks`, `/api/v1`, Tools → Connections | ✅ |
| Events | Listeners for core or other plugins' events (plain Laravel events for now) | Event bus | 🔶 |

## 5. How plugins talk to each other

- **Never** read or write another plugin's tables or models.
- **Events** for things that happened: `crm.customer.created`, `invoices.payment.received`. The producer documents the payload in its `EVENTS.md`.
- **Contracts** for questions: a plugin may publish an interface (for example `CustomerDirectory::find($id)`) in its `Contracts/` folder. Others use it only if the plugin is in their `requires`.
- **Links to core data are allowed**: users, companies, settings, files.
- If a listening plugin is off or missing, the event is simply not heard; the producer must not depend on it.

Example: Invoices raises `invoices.payment.received`; CRM listens and adds a note on the customer; Affiliates (if installed) calculates a commission. Invoices knows neither of them.

## 6. Database rules

- Table names start with the plugin name: `crm_customers`, `crm_notes`.
- Foreign keys only to the plugin's own tables and to core tables (`users`, `companies`, `files`).
- References to another plugin's records: two columns `subject_type` + `subject_id`, no foreign key.
- Every migration has a working `down()`; tests run up, down, up.
- Money (when needed): `DECIMAL(20,4)` + `currency CHAR(3)`; never float. Times in UTC.
- No sample data in migrations. Default lists (statuses, types) are allowed.

## 7. Design and language rules

- Pages use the core layout and components (DESIGN.md); no plugin CSS framework.
- Every text through `__()`; the plugin ships `lang/ar.json` and `lang/it.json` with every key.
- Right to left must work: `inset-inline-*`, `margin-inline-*`, never `left`/`right`.
- Empty states instead of sample rows.

## 8. Security rules

- Every route has `->can('plugin.permission')`; every dashboard tile, menu link and search provider checks a permission.
- Validate all input on the server; never trust IDs or amounts sent by the browser.
- Uploaded files go through the core Files service (private, checked).
- Every change worth knowing goes to the activity log (`AdminLog::add(…)`).
- Plugins are trusted code: install only plugins written or reviewed by the team.

## 9. Tests every plugin must have

| Test | Checks |
|---|---|
| Permissions | Every route returns 403 without its permission |
| Pages | Every page opens in English, Arabic and Italian without template code |
| Life cycle | Install → disable (pages 404, data kept) → enable → uninstall (tables gone) |
| Migrations | Up, down, up |
| Translations | Every key exists in every language |
| Its own logic | CRUD, validation, events raised |

## 10. Making a new plugin

```sh
php artisan module:make Crm          # creates the folder from a template (copy of Projects)
php artisan module:install crm       # installs it locally
vendor/bin/phpunit modules/Crm/tests
```

Then: fill the manifest, tables, pages, permissions, menu, translations and tests; add it to an edition if needed (EDITIONS.md).

## 11. Uploading a plugin as a zip

System → Plugins → **Upload a plugin** (Super admin, `modules.manage`). The marketplace will come later and use the same checks (`App\Modules\PluginInspector`).

The zip holds **one** plugin folder (e.g. `Notes/`) at the top, at most 8 MB. Every upload is checked before it can be installed:

| Group | Checks |
|---|---|
| File format | `.zip` name and real zip content, size, archive opens |
| Archive safety | ≤ 1000 files, ≤ 50 MB unpacked, no zip bomb, no passwords, safe names, no links |
| Files | one PascalCase folder; `module.json` complete (name = folder in lower case, provider `Modules\<Folder>\…ServiceProvider` exists, icon exists); routes.php, lang/ar.json, lang/it.json, CHANGELOG.md, tests/*Test.php present; ar and it have the same keys; every text the plugin shows (title, description, menu links, search, card titles, `__()` in code and pages) has a non-empty Arabic and Italian translation in the plugin or the core; only php json md txt svg png jpg jpeg gif webp css js csv; content matches the extension; no file over 2 MB; no scripts in SVGs |
| Code safety | PHP and Blade parse; classes in `Modules\<Folder>`; no system commands, eval, file access, raw request/server variables, outside includes, hidden or obfuscated code, outside network calls other than through the [SDK](SDK.md), raw SQL; tables only `<name>` or `<name>_…` |
| Viruses and malware | ClamAV (container `clamav`, `CLAMAV_HOST`/`CLAMAV_PORT`); if the scanner cannot be reached the check fails |
| Compatibility | not a bundled plugin; folder free; core version; required plugins present; no conflicts; an update must have a higher version |

**Any failed check blocks the install and deletes the upload.** There are no warnings. (Developer mode accepts unfinished drafts: [SDK.md §5](SDK.md).) When everything passes, the plugin waits (1 hour at most) for **Install** or **Update**; Cancel deletes it.

Uploaded plugins live in `config('core.plugins_path')` (default `storage/app/plugins`, persistent). A bundled plugin in `src/modules` always wins over an upload with the same name. An uploaded plugin that is not installed can have its files deleted from the list. On update the old files are kept until the new version is installed, and come back if it fails.

The checks are static: they cannot catch everything. Install only plugins written or reviewed by the team.
