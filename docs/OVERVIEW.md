# Overview

## The idea

```
                ┌───────────────────────── one code base ─────────────────────────┐
                │                                                                  │
                │   CORE  sign-in · users · roles · settings · languages · design  │
                │         activity log · notifications · files · e-mail · search   │
                │         PLUGIN MANAGER + connection points                       │
                │                                                                  │
                │   PLUGINS  Projects · Countries & Tax · CRM · Invoices · POS ·   │
                │            Booking · Clinic · Academy · Tickets · Inventory …    │
                └──────────────────────────────────────────────────────────────────┘
                         │                    │                     │
             edition "Vintidia Center"   edition "Clinic"     edition "Restaurant"
             Projects, Countries & Tax   CRM, Booking,        POS, Menu, Inventory,
                                         Invoices             Invoices
                         │                    │                     │
                  os.vintidia.com     clinic-a.example     resto-b.example
                  own database        own database         own database
```

1. **One core.** Fix a bug or add a feature in the core once, and every project gets it at its next update.
2. **Plugins.** Each business feature lives in its own folder. A plugin can be installed, switched off (data kept), switched on again, updated, or uninstalled (data removed after a backup).
3. **Editions.** An industry is a list of plugins plus default roles and wording. Same code, different plugins.
4. **Separation.** Each customer has its own database: own installation for your companies and big customers, or a workspace in the shared SaaS app.
5. **Self-service.** A customer signs up, chooses an industry, gets the compatible plugins, included in the membership or as paid add-ons (SAAS.md).

## Why this shape

| Need | How it is met |
|---|---|
| Same quality and design everywhere | One core, one design system (DESIGN.md) |
| Different businesses, different features | Plugins and editions |
| Add or remove features without breaking others | Plugins own their tables; they talk through events, never through each other's tables |
| Customer data never mixed | Own database per installation (later per tenant) |
| Arabic and English everywhere | Core handles direction and formatting; every plugin brings its translations |
| Safe to grow | Versions for core and plugins, tests per plugin, backups before uninstall and update |

## What it is not

- Not microservices: one application, one deployment per installation. Simpler to run and to debug.
- Not a marketplace for third-party code: plugins are written by the team and reviewed. Plugins run with full access to the application, so only trusted code is installed.
- Not a website builder: the core is the signed-in dashboard. Public sites talk to it through the API (later).
