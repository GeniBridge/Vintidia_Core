# Keeping customers and industries separate

There are three ways to separate customers. The plan uses **A** for your own companies and big custom customers, and **C** for the self-service SaaS (SAAS.md); B is not used.

| | A. One installation per customer | B. Shared database, `tenant_id` on every row | C. Shared app, one database per customer |
|---|---|---|---|
| How | Own container, database and domain for each customer (today's `new-project.sh`) | All customers in the same tables, filtered by `tenant_id` | One app serves all; each customer has its own database, chosen by domain or sign-in |
| Data isolation | Complete | One missing filter can show another customer's data | Strong (separate databases) |
| Different plugins per customer | Yes | Hard | Yes (plugin state stored per tenant) |
| Updates | Each installation updated (scriptable) | Once | Once, migrations run per database |
| Server cost | One container each | Lowest | Low |
| Self sign-up (SaaS) | No | Yes | Yes |
| Good for | Own companies (Vintidia, INTELLNIX), large customers, custom work | — | vintidia.me-style SaaS with many small customers |

## A. One installation per customer (now)

- `new-project.sh <folder> <domain> "<Name>" ["<tagline>"]` (later with `--edition`).
- Each installation has its own `.env` (mode 600), database file, storage, backups and domain.
- Updating many installations: a script pulls the new core and plugins into each folder, runs tests, backs up, rebuilds. To be written in the roadmap (step "Fleet update").
- Data never leaves its installation.

## C. One database per customer (self-service SaaS)

Needed for self sign-up (SAAS.md). Planned with the well-known Laravel package *stancl/tenancy* (or equivalent):

- A **central** database (the portal): customers, workspaces, domains, plans, catalogue, subscriptions, payments.
- A **tenant** database per customer: the core tables and the tables of the tenant's plugins.
- The tenant is identified by domain (`acme.vintidia.me`) or subdomain before anything else runs.
- Files stored under a folder per tenant; cache keys and queues tagged with the tenant.
- Plugin state (`modules` table) lives in each tenant database, so each customer can have different plugins; what may be installed comes from the portal's entitlements.
- Migrations run for every tenant database during updates.

**Rule for plugin authors now, so C works later without rewrites:** never use global static state for customer data, never hard-code a database connection, use the core Files and Cache services, and keep all tables inside the plugin's migrations.

## Within one installation

Some customers need separation inside their own installation (several companies or branches). That is the core feature "Permissions limited by scope" (CORE.md §2, later): records carry `company_id`, and roles can be limited to some companies. This is access control, not tenant isolation.
