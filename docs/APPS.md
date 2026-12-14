# Connected plugins: how outside developers write plugins

Core 1.3.0, 14 December 2026. Founder: the Shopify logic; developers download an SDK; no migrations; nothing that can harm the system or carry a virus; nobody copies our code. **Built and tested**, except section 6.

## 1. The idea

The plugin runs on the developer's own computer or server. It sends and receives **plain data**. None of its code is ever in our system.

| | Plugins (`src/modules`, PLUGINS.md) | Connected plugins (this document) |
|---|---|---|
| Written by | The Vintidia team only | Outside developers |
| Runs | Inside the Core | On the developer's side |
| Tables | Own migrations | None: records are saved through the SDK |
| Pages | Blade | A description in data; the Core draws the page |

## 2. The way of a page

1. A person opens `/apps/<plugin>/<page>`.
2. The Core asks the plugin: which page, who, which language (`App\Apps\Bridge`).
   - While it is being written: the developer's computer fetches the question (`php vintidia dev`). Nothing connects to that computer.
   - Live: signed POST to the plugin's https address (`X-Vintidia-Time`, `X-Vintidia-Signature` = HMAC-SHA256 of `time.body` with the secret).
3. The answer names ready parts: text, notice, stats, details, table, form, buttons. `App\Apps\Page` keeps only these, as plain text, with links only to the plugin's own pages.
4. The Core draws it: our design, right to left, phone.

**Cards on the dashboard:** `"cards"` in `vintidia.json` (at most 5) and `$app->card('key', …)`. The dashboard opens first, then asks each plugin (`/apps/<plugin>/cards/<key>`), so a slow plugin never holds it up. At most 6 rows and 4 columns, no forms.

## 3. What it may use

| | Address | Rule |
|---|---|---|
| Own records | `/api/plugin/data/<list>` | Only its own; 10,000 records, 20 lists, 32 KB each |
| Vintidia data | `/api/v1/…` | Permissions in `vintidia.json`, approved by a person who has them; new ones wait again |
| Events | `project.created`, `.changed`, `.deleted` | Need the permission; kept one day, sent again until they arrive |

A plugin of ours offers data with `$this->api()` and `scope:…`, and events with `$this->event('name', 'permission')` and `App\Apps\Events::fire()`.

## 4. People

- **Super admin:** all connected plugins, Tools → Connected plugins.
- **Role Developer** (made in Developer mode): writes plugins, sees only their own, at most 10. No users, settings, uploads or other plugins.
- Everyone else: only after approval, and with the permission of that plugin in their role.

**Review:** draft → sent (the developer writes what it does) → approved, or returned with a note. Only a Super admin decides, and the plugin's permissions are approved first. Until approval only the developer and a Super admin can open it. Asking for a new permission makes it a draft again. A plugin made by a Super admin is approved from the start.

## 5. Files

| | |
|---|---|
| `sdk/php` | What developers download: `sdk/sdk.php`, the command `vintidia`, a first page. PHP 8.1 and curl, nothing else |
| `sdk/examples/bookings` | The finished plugin of the Academy course |
| `src/app/Apps`, `PluginApiController`, `ConnectedPluginController` | The Core side. Tests: `ConnectedPluginTest` |
| `/srv/vintidia/site/plugindocs.py` | Course (12 lessons) and reference on the website, English and Arabic. Change it together with the SDK |

## 6. Not built yet

| | Needed |
|---|---|
| One plugin on many customer systems | Today each system gives its own secret, and a live plugin serves one system. Needs a central list of plugins and an install with approval |
| Marketplace | Review exists in one system (section 4). Missing: publishing to customers, and a stop button for all systems |
| Test systems made with one click | Today developers share one test system and see only their own plugins; its projects are shared, so only example data belongs there |
| More data | Customers, invoices, stock: each plugin must offer its API and events |
| Other languages than PHP | The protocol is plain JSON; a JavaScript SDK would come next |

## 7. Honest limits

- A connected plugin receives the data a person approved. What its developer does with it happens outside our control: that is what the review and a contract are for.
- A page waits for the plugin, at most 10 seconds. Never use one for work that must be instant, such as selling at a till.
