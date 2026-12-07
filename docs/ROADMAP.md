# Roadmap

Each step ends with tests passing, a check in the browser (English, Arabic, phone), and the founder's approval before the next step. Estimates assume one developer working with Claude Code.

| Step | Work | Done when | Estimate |
|---|---|---|---|
| **1. Plugin engine** ✅ 7 Dec 2026 (settings pages and notifications points still to do) | Loader, `module.json`, `modules` table, manager, Artisan commands, Plugins page; registries for menu, permissions, dashboard, search, settings; plugin translations and views | An empty test plugin installs, appears in the menu and Roles page, disables (pages 404, data kept), enables, uninstalls (tables gone, backup made) | 1–1.5 weeks |
| **2. Projects as a plugin** ✅ 7 Dec 2026 | Move the example module to `modules/Projects`; `module:make` template copies it | Fresh install has no Projects until it is installed; all current tests pass with the plugin installed | 2–3 days |
| **3. Security** | Two-step sign-in (authenticator app, recovery codes), password reset by e-mail, sign-in history | Super admin can require two-step sign-in for everyone; reset links expire and work once | 1 week |
| **4. Shared services** | Files (private uploads), e-mail sending with AR/EN templates, background jobs, scheduled tasks | A plugin can attach a file, send a templated e-mail in the user's language, and queue work | 1–1.5 weeks |
| **5. Company profile** | Legal name AR/EN, logo, address, registration and tax numbers, currency, timezone, formats | Shown in Settings; available to plugins through one service | 3–4 days |
| **6. Shared building blocks** | Blade components: list page (search, filters, paging, export), form page, fields, delete button; translation-completeness test | Projects plugin rebuilt with them in fewer lines; test fails if any key is missing in AR or IT | 1 week |
| **7. Backups and versions** | Encrypted automatic backups off the server, restore test; core version + changelog; backup before every plugin update/uninstall | A restore on a test copy succeeds; Plugins page shows core and plugin versions | 3–4 days |
| **8. Vintidia Center on the core** | Countries & Tax becomes a plugin; os.vintidia.com runs core + Projects + Countries & Tax; data migrated | Same pages and data as today; tests pass; backup taken before switch | 1 week |
| **9. Editions and fleet update** | Edition files, `--edition` option, script to update all installations | A new clinic installation is created with one command; all installations updated with one command | 1 week |
| **10. Tenancy** | One app, one database per workspace (separation C), workspace address by subdomain, files/cache/queues per workspace, migrations for all workspaces | Two test workspaces with different plugins never see each other's data (tested) | 1.5–2 weeks |
| **11. Portal: sign-up and industry** | Central portal: sign-up with e-mail confirmation, industry choice, workspace creation with the edition's plugins and roles | A new customer gets a working workspace in under a minute | 1.5 weeks |
| **12. Catalogue, plans, entitlements** | Central catalogue (AR/EN texts, industries, prices per currency), plans with included plugins and limits, entitlements sent to workspaces, Apps page in the workspace | A plugin not in the plan cannot be installed; buying it unlocks it | 1.5–2 weeks |
| **13. Billing** | Subscriptions (plan + add-ons), payment provider checkout and webhooks (O9), invoices, failed payments, grace, read-only, suspension, cancellation with export | Full life cycle in SAAS.md §6 covered by tests | 2–3 weeks |
| **14. Team screens** | In Vintidia OS: plans & pricing, catalogue, customers & workspaces, subscriptions, revenue | Team changes a price without a release; revenue matches payments | 1–1.5 weeks |
| **Later** | Scoped permissions, public API and webhooks, import/export/PDF, PostgreSQL for the portal, affiliate commissions on SaaS payments | Each when needed | — |

Total: steps 1–9 about 8–10 weeks; SaaS steps 10–14 about 8–10 weeks more.

## First business plugins after the core

Driven by real need, not built in advance. Likely first: **CRM**, **Invoices** (with numbering, tax configuration reviewed by an accountant, payments), **Tickets**.
