# What the core contains

Status: ✅ built in Vintidia Core (dev.vintidia.com) · 🔶 partly there · ⬜ to build.

Previous line kept for the starter: ✅ in the starter today · 🔶 partly there · ⬜ to build.
Priority: **v1** = needed before the first real plugin · **later** = can wait until a plugin needs it.

Rule: the core holds only what **every** project needs. If one industry could live without it, it is a plugin.

## 1. Plugin engine

| Part | What it does | Status | Priority |
|---|---|---|---|
| Plugin loader | Finds plugins in `modules/`, reads each `module.json`; every provider boots, the core shows only switched-on plugins and their pages answer 404 while off (works with the route cache) | ✅ | v1 |
| Manifest | Name, title, version, required core version, required plugins, conflicts, industries (see PLUGINS.md §2) | ✅ | v1 |
| Plugin manager | Install (required plugins first), switch on, switch off, update, uninstall; checks core version, requirements and conflicts; backup (`data/backups`) before update and uninstall | ✅ | v1 |
| `modules` table | Name, version installed, on/off, dates; who did it is in the activity log | ✅ | v1 |
| Plugins page | System → Plugins: list, status, version, requirements, buttons, typed confirmation to uninstall; Super admin only | ✅ | v1 |
| Artisan commands | `module:list`, `module:install`, `module:enable`, `module:disable`, `module:update`, `module:uninstall`, `module:make` | ✅ | v1 |
| Connection points | ✅ menu, permissions, role defaults, dashboard (tiles, cards, steps, buttons), search · ⬜ settings pages, notifications (PLUGINS.md §4) | 🔶 | v1 |
| Events | Named events with fixed payloads; plugins listen, never call each other's code | 🔶 Laravel events exist, no rules yet | v1 |
| Editions | Install a preset of plugins, roles and wording (EDITIONS.md) | ⬜ | later |
| Entitlements client | In a SaaS workspace: receives from the portal the allowed plugins and limits; the plugin manager refuses anything else; read-only and suspended modes (SAAS.md) | ⬜ | SaaS (roadmap step 12) |

## 2. Identity and security

| Part | Status | Priority |
|---|---|---|
| Sign-in, sign-out, rate limits, switched-off accounts | ✅ | — |
| First password must be changed | ✅ | — |
| Users; several roles per user; roles add up | ✅ | — |
| Nobody can give more permissions than they have; last Super admin protected | ✅ | — |
| Permissions supplied by plugins (today a fixed list in `app/Admin/Perms.php`) | ⬜ | v1 |
| Two-step sign-in (authenticator app, recovery codes) | ⬜ | v1 |
| Password reset by e-mail | ⬜ | v1 |
| Sign-in history, active sessions, sign out other devices | ⬜ | later |
| Permissions limited by scope (company, branch, country) | ⬜ | later |
| API keys with permissions, end date and rate limits (SDK.md §4) | ✅ | — |

## 3. Organisation

| Part | Status | Priority |
|---|---|---|
| System name and website (Settings) | ✅ | — |
| Brand: name, tagline, colours, logo, favicon | ✅ (`.env`, `theme.css`, `views/brand`) | — |
| Company profile: legal name (AR/EN), logo, address, phone, e-mail, registration and tax numbers | 🔶 exists only in the Vintidia Countries plugin | v1 |
| Currency, timezone, date and number format | ⬜ | v1 |
| Several companies or branches in one installation | ⬜ | later |

## 4. Shared services

| Part | What it does | Status | Priority |
|---|---|---|---|
| Activity log | Who did what, when, from where | ✅ basic | before/after values: later |
| Notifications | Bell in the header | ✅ | — |
| | E-mail notifications; WhatsApp/SMS adapters | ⬜ | e-mail v1, others later |
| Files | Private uploads, type and size checks, image previews, signed download links | ⬜ | v1 |
| E-mail | Sending, templates in Arabic and English, sent log | ⬜ | v1 |
| Search | Header search with Ctrl K; plugins add result groups | 🔶 fixed list | v1 |
| Background jobs | Queue for e-mails, imports, exports | ⬜ | v1 |
| Scheduled tasks | Reminders, renewals, clean-up | ⬜ | later |
| Import / export | Excel, CSV for any list; PDF in Arabic and English | ⬜ | later |
| Numbering | Gap-free numbers per series and year (invoices, orders) | ⬜ | later (first needed by Invoices) |
| Money | Exact decimal amounts with currency; never float; formatting per language | ⬜ | later (first needed by Invoices) |
| Connections with other systems | Plugins call other systems and receive signed events; secrets encrypted, log, test and practice modes (SDK.md). Sending our own events out: ⬜ | ✅ | — |
| Developer mode | Drafts, plugin folder, practice answers and events, checks, errors (SDK.md §5) | ✅ | — |
| Comments / notes | Notes on any record, mentions | ⬜ | later |

## 5. Languages

| Part | Status | Priority |
|---|---|---|
| English, Arabic (right to left), Italian; each user's choice saved | ✅ | — |
| Language list in one place (`app/Support/Languages.php`) | ✅ | — |
| Each plugin brings its own translation files | ⬜ | v1 |
| Dates and numbers per language | 🔶 dates yes, numbers partly | v1 |
| Check that every text has every translation (test) | ⬜ | v1 |

### Languages added per installation ✅ (7 Dec 2026)

System → Languages: add French, Spanish or German (Languages::CATALOGUE, founder choice), translate by hand (no automatic translation, founder decision), switch on; missing texts fall back to English; right to left detected; files in data/storage/app/lang.

## 6. Design system

| Part | Status | Priority |
|---|---|---|
| Layout, sidebar groups, header (search, website, bell, language, account), loader | ✅ | — |
| Sign-in page (flat card, logo centred, fits every screen) | ✅ | — |
| Components: KPI tiles, cards, tables, lists, empty states, status, chart, timeline, steps, toasts, delete dialog | ✅ | — |
| Self-hosted fonts (Montserrat, Alexandria) | ✅ | — |
| Shared Blade components for plugins: list page (search, filters, paging), form page, field, delete button | 🔶 copied in each view | v1 |
| Dark mode | ⬜ | later |

## 7. Operations

| Part | Status | Priority |
|---|---|---|
| Docker image, `new-project.sh`, proxy template | ✅ | — |
| Tests on a separate in-memory database | ✅ (16 tests) | — |
| Core version number, changelog, upgrade notes | ⬜ | v1 |
| Automatic encrypted backups, kept off the server; monthly restore test | ⬜ | v1 |
| Health page with queue and disk checks; error alerts | 🔶 `/up` only | later |
| PostgreSQL option | ⬜ | later (before money tables) |

## 8. Not in the core

Customers, products, projects, invoices, payments, tax rates, payment providers, bookings, stock, courses, tickets. These are plugins, even when many industries use them. Shared business plugins (for example **Invoices**) are switched on by many editions but stay plugins.
