# Vintidia Core — plugin starter

Everything you need to build plugins for **Vintidia Core**, the Vintidia dashboard that customers extend with installable plugins.

A plugin is one folder. It adds pages, tables, permissions, menu links, dashboard tiles and search results to the core, without changing the core. An administrator installs, switches off, updates and uninstalls it from **System → Plugins**.

```
template/Projects/   a complete, working plugin to copy from (the reference)
make-plugin.sh       creates a new plugin from the template
plugins/             your new plugins are created here
```

---

## 1. Set up Vintidia Core on your computer

You need **PHP 8.4** (with the `pdo_sqlite`, `intl`, `mbstring` extensions), **Composer** and **Node.js 22**.

```sh
git clone -b vintidia-core git@github.com:GeniBridge/Vintidia_Core.git vintidia-core
cd vintidia-core/src
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan admin:create you@example.com --file=../admin-pass.txt   # your password is in that file
npm ci && npm run build
php artisan serve                                                     # http://localhost:8000
```

Check that the core works before you start: `vendor/bin/phpunit` must end with `OK`.

## 2. Make a plugin

```sh
git clone -b plugin-starter git@github.com:GeniBridge/Vintidia_Core.git plugin-starter
cd plugin-starter
./make-plugin.sh Customers                  # plural name, PascalCase; singular is "Customer"
./make-plugin.sh Categories Category        # give the singular when it is not just "remove the s"

cp -r plugins/Customers ../vintidia-core/src/modules/
cd ../vintidia-core/src
composer dump-autoload
php artisan module:install customers
vendor/bin/phpunit modules/Customers/tests
```

Sign in: **Customers** is now in the sidebar, with its tile and card on the dashboard. From here, change the copy into your own plugin: the manifest, the table, the model, the pages, the permissions, the texts and the tests.

## 3. What is in a plugin

```
Customers/
  module.json                      the manifest (§4)
  CustomersServiceProvider.php     connects the plugin to the core (§5)
  routes.php                       its pages; every route has ->can('customers.…')
  Http/Controllers/
  Models/
  database/migrations/             only this plugin's tables
  resources/views/                 used as view('customers::index')
  lang/ar.json, lang/it.json       every text of the plugin in Arabic and Italian
  tests/                           the plugin's tests
  CHANGELOG.md
```

The folder name is the plugin's name in PascalCase (`Customers`); the manifest `name` is lower case (`customers`). PHP classes use the namespace `Modules\Customers\…`.

## 4. The manifest: `module.json`

```json
{
  "name": "customers",
  "title": "Customers",
  "description": "People and companies you work with",
  "version": "0.1.0",
  "core": ">=1.0 <2.0",
  "requires": {},
  "conflicts": [],
  "industries": ["all"],
  "provider": "Modules\\Customers\\CustomersServiceProvider",
  "icon": "users",
  "menu": { "place": "top", "order": 20 }
}
```

| Field | Meaning |
|---|---|
| `version` | Semantic versioning: MAJOR may need manual steps, MINOR adds features, PATCH fixes. Raise it for every release and write it in `CHANGELOG.md` |
| `core` | The core versions the plugin works with; installing is refused otherwise |
| `requires` | Other plugins and the versions it needs, for example `{ "files": ">=1.0" }`; they must be installed first, and cannot be uninstalled while needed |
| `conflicts` | Plugins that cannot be installed together with this one |
| `industries` | Tags for filtering the plugin list (`["all"]` when it fits every business) |
| `icon` | Name of an icon in the core (list in §5) |
| `menu.place` | Where the plugin's own menu goes: `top` (under Dashboard), `users`, `tools` or `settings`; `menu.order` sorts it |

## 5. Connecting to the core

Everything is registered in the service provider. It runs only while the plugin is **on**; when it is off, its pages answer 404 and nothing of it shows, but its data is kept.

```php
namespace Modules\Customers;

use App\Modules\ModuleServiceProvider;
use Modules\Customers\Models\Customer;

class CustomersServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->routes(__DIR__.'/routes.php');
        $this->views(__DIR__.'/resources/views');
        $this->translations(__DIR__.'/lang');

        $this->permissions('Workspace', ['Customers' => ['customers.view' => 'View', 'customers.edit' => 'Edit', 'customers.create' => 'Add', 'customers.delete' => 'Delete']]);
        $this->roleDefaults(['Manager' => ['customers.view', 'customers.edit', 'customers.create'], 'Viewer' => ['customers.view']]);

        $this->menu('own', 'All customers', '/customers', 'users', 'customers.view', 10);
        $this->menu('own', 'New customer', '/customers/new', 'plus', 'customers.create', 20);
        $this->action('New customer', '/customers/new', 'plus', 'customers.create');

        $this->kpi('Customers', 'users', '/customers', 'customers.view', fn () => [
            Customer::count(), Customer::where('created_at', '>=', now()->subDays(30))->count(), '',
        ]);
        $this->card('customers::dashboard.recent', 'customers.view', fn () => ['customers' => Customer::latest()->take(6)->get()], 'main', 50, 'Customers');
        $this->step('First customer', 'Add someone you work with', fn () => Customer::exists(), '/customers/new', 'customers.create');
        $this->search('Customers', 'users', 'customers.view', fn (string $like) => Customer::where('name', 'like', $like)->take(12)->get()
            ->map(fn ($c) => ['title' => $c->name, 'sub' => $c->email, 'url' => "/customers/{$c->id}"]));
    }
}
```

| Method | What it adds |
|---|---|
| `routes($file)` | The plugin's pages, for signed-in people only. **Each route still needs its own `->can('…')`** |
| `views($dir)` | Views, used as `view('customers::index')` |
| `translations($dir)` | The plugin's `lang/ar.json` and `lang/it.json` |
| `permissions($area, $rows)` | Permission rows on the Roles page: `[row label => [code => label]]`. Codes start with the plugin name |
| `roleDefaults($byRole)` | Permissions given to existing roles (`Manager`, `Viewer`…) when the plugin is installed |
| `menu($group, $label, $url, $icon, $can, $order = 50)` | A sidebar link. `own` = the plugin's own menu (one link: a single item; two or more: a sub menu with the plugin's title and icon). `users`, `tools`, `settings` = a link inside that core group, for example the plugin's settings page |
| `menuGroup($key, $label, $order = 50, $icon = 'category')` | A new sidebar group, then `menu($key, …)` puts links in it |
| `action($label, $url, $icon, $can)` | A button at the top of the dashboard |
| `kpi($label, $icon, $url, $can, $value, $order = 50)` | A number tile on the dashboard. `$value()` returns `[number, new in the last 30 days or null, short note]` |
| `card($view, $can, $data, $column = 'main', $order = 50, $title = null)` | A dashboard card: your view, fed by `$data()`. `$column` is where it starts (`main` or `side`); each person can move or hide it; `$title` names it in *Customize* |
| `step($title, $hint, $done, $url, $can)` | A step in the dashboard's *Get set up* list; `$done()` returns true when it is done |
| `search($title, $icon, $can, $find)` | A group in the header search; `$find($like)` returns `[['title', 'sub', 'url'], …]` |

Icons available in the core: `alert-circle apps arrow-right bell briefcase building calendar category check chevron-down clock cpu download edit external-link eye eye-off grip-vertical history home inbox language layout-cards layout-dashboard lock logout mail menu-2 phone photo plus power puzzle refresh scale search settings shield-lock stack-2 tool trash user users world`. Ask the core team if you need another one.

## 6. Rules

**Data**
- Tables only in the plugin's own migrations, and their names start with the plugin name: `customers`, `customers_notes`.
- Never read or write another plugin's tables or models. Links to core tables (`users`) are allowed.
- To point at another plugin's record: two columns `subject_type` + `subject_id`, without a foreign key.
- Every migration has a working `down()`: uninstalling rolls the plugin's migrations back.
- Money: `DECIMAL(20,4)` and a `currency CHAR(3)` column, never float. Times in UTC.
- **No sample or invented data** in migrations or pages. Show an empty state instead ("No customers yet" + a button to add the first one). Default lists such as statuses are fine.

**Security**
- Every route has `->can('plugin.permission')`; every menu link, tile, card and search group has its permission too.
- Validate every input on the server; never trust IDs or amounts sent by the browser.
- Write every change worth knowing to the activity log: `AdminLog::add('Added customer', $customer->name)`.

**Design and languages**
- Use the core layout (`@extends('admin.layout')`) and its classes, as in the template's views. No CSS framework of your own.
- Every text goes through `__('…')`, in English in the code, and every text is in `lang/ar.json` and `lang/it.json`.
- Arabic is written right to left: use `margin-inline-*`, `padding-inline-*`, `inset-inline-*`, `text-align: start`; never `left` / `right`.
- Check every page in English, Arabic and on a phone.

## 7. Tests every plugin must have

| Test | Checks |
|---|---|
| Permissions | Every route answers 403 without its permission |
| Pages | Every page opens in English, Arabic and Italian |
| Life cycle | Install → disable (pages 404, data kept) → enable → uninstall (tables gone) |
| Its own work | Add, change, delete, validation, activity log |

`template/Projects/tests/ProjectsTest.php` shows how. Run with `vendor/bin/phpunit modules/Customers/tests` inside the core; the whole core suite (`vendor/bin/phpunit`) must stay green too.

## 8. Plugin commands (inside the core's `src/`)

```sh
php artisan module:list                 # every plugin found, with version and state
php artisan module:install customers    # runs its migrations, adds its permissions, switches it on
php artisan module:disable customers    # hides it, keeps its data
php artisan module:enable customers
php artisan module:update customers     # after raising "version": runs only the new migrations
php artisan module:uninstall customers  # backs up, rolls back its migrations, removes its permissions
```

## 9. Delivering a plugin

Send the plugin folder (or a pull request that adds it) with:
- `module.json` with the right `version` and `CHANGELOG.md` updated,
- translations complete in `lang/ar.json` and `lang/it.json`,
- the tests above, passing together with the core's tests,
- screenshots of its pages in English and Arabic.

The core team reviews every plugin before it is installed on a customer's system.
