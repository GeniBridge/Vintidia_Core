# Decisions

Last updated: 7 December 2026. Only the founder moves a line from "Proposed" or "Open" to "Decided".

## Decided by the founder

| Topic | Decision | Date |
|---|---|---|
| Design | The Vintidia Center design is the base for all next dashboard projects | 7 Dec 2026 |
| Direction | One core for every industry, features as plugins that can be installed and uninstalled, customers kept separate | 7 Dec 2026 |
| Self-service | Customers sign up, choose their industry, see compatible plugins; plugins are included in the membership or bought as paid add-ons | 7 Dec 2026 |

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
| O11 | Can one customer have several workspaces (for example two branches or two businesses)? | Portal account model |
| O12 | Which industry launches first in the SaaS? | First edition and first business plugins |
