# Core + plugins: documentation

Version 0.1 · 7 December 2026 · Status: **plan, not built yet**. Nothing in these documents exists in the code until it is marked ✅.

The dashboard starter (`/srv/dashboard_starter`) becomes **one core** that every project uses, with **plugins** that can be installed, switched off and uninstalled. Each industry gets its own set of plugins (an *edition*), and each customer's data stays separate.

| # | Document | What it answers |
|---|---|---|
| 1 | [OVERVIEW.md](OVERVIEW.md) | The idea in one page: core, plugins, editions, separation |
| 2 | [CORE.md](CORE.md) | Everything the core must contain, with what exists today and what is missing |
| 3 | [PLUGINS.md](PLUGINS.md) | How a plugin is built: folder, manifest, life cycle, connection points, rules |
| 4 | [EDITIONS.md](EDITIONS.md) | Industry presets: which plugins, roles and wording each one uses |
| 5 | [SEPARATION.md](SEPARATION.md) | How customers and industries are kept apart (own installation, or one database per SaaS workspace) |
| 6 | [ROADMAP.md](ROADMAP.md) | Build order, with what must be true at the end of each step |
| 7 | [SAAS.md](SAAS.md) | Self-service: customer signs up, chooses industry, gets compatible plugins, included in the membership or paid add-ons |
| 8 | [DECISIONS.md](DECISIONS.md) | What is decided, what is proposed, and open questions for the founder |
| 9 | [shop/REQUIREMENTS.md](shop/REQUIREMENTS.md) | The first industry: what the shop system must do, with build order and time ([visit questions](shop/VISITS.md)) |
| 10 | [SDK.md](SDK.md) | For our own plugins: other systems through an API, and Developer mode |
| 11 | [APPS.md](APPS.md) | Connected plugins: how outside developers write plugins with the SDK; their code never enters the system |

Related:
- Design rules and components: [../DESIGN.md](../DESIGN.md)
- Using the starter today: [../README.md](../README.md)
- Vintidia OS architecture (uses this core): `/srv/vintidia_os/docs/`

## Words used

| Word | Meaning |
|---|---|
| **Core** | The part every project has: sign-in, users, roles, settings, languages, design, plugin manager |
| **Plugin** (module) | A self-contained feature: its own pages, tables, permissions, translations, tests |
| **Connection point** (registry) | A place in the core where plugins add things: menu, permissions, dashboard, search, settings, notifications |
| **Edition** | A named list of plugins plus default roles and wording for one industry |
| **Installation** | One running copy: one container, one database, one domain |
| **Tenant / workspace** | One customer inside the shared SaaS app, with its own database |
| **Portal** | The central SaaS site where customers sign up, choose plugins and pay |
| **Plan / membership** | What a customer pays for: included plugins, limits, price |
| **Add-on** | A paid plugin bought on top of the plan |
| **Entitlements** | The plugins and limits a workspace is allowed to use, set by the portal |
