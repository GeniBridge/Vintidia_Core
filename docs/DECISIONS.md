# Decisions

Last updated: 14 December 2026. Only the founder moves a line from "Proposed" or "Open" to "Decided".

## Decided by the founder

| Topic | Decision | Date |
|---|---|---|
| Design | The Vintidia Center design is the base for all next dashboard projects | 7 Dec 2026 |
| Direction | One core for every industry, features as plugins that can be installed and uninstalled, customers kept separate | 7 Dec 2026 |
| Self-service | Customers sign up, choose their industry, see compatible plugins; plugins are included in the membership or bought as paid add-ons | 7 Dec 2026 |
| First industry | Shops in Egypt first (answers O12). The pilot and the requirements are in [shop/REQUIREMENTS.md](shop/REQUIREMENTS.md); its questions S1–S6 are still open | 14 Dec 2026 |
| Connection SDK | Any plugin can connect to other systems through an API. Built in Core 1.1.0 ([SDK.md](SDK.md)) | 14 Dec 2026 |
| Developer mode | Developers can test their plugins while writing them ([SDK.md §5](SDK.md)) | 14 Dec 2026 |
| Several projects | One customer can have several projects on the SaaS, each with its own membership (answers O11; [SAAS.md §9](SAAS.md)) | 14 Dec 2026 |
| Developers and our code | Outside developers use Vintidia Core only on a test system run by Vintidia. They may not download or copy the Core code (answers O15). `docker/dev` is for our own team only | 14 Dec 2026 |
| PostgreSQL | Yes, but later, not now | 14 Dec 2026 |
| Outside developers: method | The same logic as Shopify: developers download our SDK, their plugin runs on their side, no migrations and no code in our system. Built in Core 1.2.0 ([APPS.md](APPS.md)). Uploaded plugins are only for our own team | 14 Dec 2026 |

## Proposed (needs approval)

| # | Proposal | Why |
|---|---|---|
| P1 | Build the plugin engine inside the starter (Laravel), plugins as folders in `src/modules/`, not separate packages yet | One repository is simpler while the core changes often; plugins can move to private Composer packages later |
| P2 | Separation A for your own companies and big customers; C (one database per workspace) for the self-service SaaS; never B (shared tables) | Self-service needs C; A stays for custom installations |
| P3 | Plugins talk only through events and published contracts, never through each other's tables | Install, disable and uninstall stay safe |
| P4 | Disable keeps data; uninstall deletes it only after typed confirmation and a backup | No accidental data loss |
| P5 | Only team-written or reviewed plugins; no public marketplace | Plugins run with full access to the application |
| P6 | Semantic versions for core and plugins; each plugin declares the core versions it supports | Safe updates across many installations |
| P7 | The roadmap order in ROADMAP.md (engine first, then security, services, Vintidia on the core, editions) | Each step builds on the previous one |
| P8 | Same core for Vintidia and INTELLNIX products, each in its own installations | One code base to maintain; data never shared |

## Open (founder)

| # | Question | Why it matters |
|---|---|---|
| O1 | Approve P1–P8? | Defines the build |
| O2 | Which edition comes first after Vintidia Center: Agency, Academy, Clinic, Restaurant, other? | Decides the first business plugins (CRM, Invoices…) |
| O3 | Keep Italian as a standard language, or Arabic and English only by default (Italian per project)? | Every plugin must ship every standard language |
| O4 | ~~Customers choose plugins themselves?~~ Answered 7 Dec 2026: yes, within their plan and paid add-ons | — |
| O5 | When SaaS (vintidia.me) starts, which products first? | Decides when separation C is needed |
| O6 | Should INTELLNIX use this core too (P8)? | Today INTELLNIX has its own admin in `/srv/intellnix_laravel` |
| O7 | Product domain for the SaaS: vintidia.me for all industries, or one domain per product? | Portal and workspace addresses |
| O8 | Plan names, prices per currency (EGP, AED, USD), limits and trial length | Entered as configuration before launch |
| O9 | Payment providers for Egypt first (and later UAE/USA) | Checkout and renewals; only providers with a contract |
| O10 | Grace period after failed payment, and how long data is kept after cancellation | Billing life cycle (SAAS.md §6) |
| O11 | ~~Can one customer have several workspaces?~~ Answered 14 Dec 2026: yes, each with its own membership | Portal account model |
| O12 | ~~Which industry launches first in the SaaS?~~ Answered 14 Dec 2026: shops | First edition and first business plugins |
| O13 | Free trial: one for each customer, or one for each project? | Recommendation: one for each customer, so a trial cannot be repeated with new projects |
| O14 | Several projects of one customer: separate payments, or one monthly invoice? | Recommendation: separate payments first; one invoice later |
| O15 | ~~May outside developers receive the developer kit?~~ Answered 14 Dec 2026: no | They get the SDK instead, which holds none of the Core code (APPS.md) |
