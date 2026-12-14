# Self-service SaaS: sign-up, industry, plugins, membership

Founder's request (7 December 2026): *"customer register, select his industry, get list of compatible plugins, free in membership or add paid plugins"*.

This turns the core + plugins into a product customers buy by themselves. It uses separation **C** (one shared app, one database per customer), see SEPARATION.md.

## 1. Two applications

```
 ┌──────────────── PORTAL (central) ────────────────┐        ┌──── WORKSPACE (one per customer) ────┐
 │ app.<product-domain>                              │        │ <customer>.<product-domain>          │
 │ sign-up · industry · plans · plugin catalogue ·   │ ─────▶ │ the core dashboard + the customer's  │
 │ checkout · billing · invoices · account           │ create │ plugins, own database, own files     │
 │ central database: customers, workspaces, plans,   │ ◀───── │ asks the portal what it may use      │
 │ catalogue, prices, subscriptions, payments        │  sync  │ (entitlements)                       │
 └───────────────────────────────────────────────────┘        └──────────────────────────────────────┘
          ▲ your team manages plans, prices and catalogue (Vintidia OS "SaaS" module)
```

- The **portal** is where people sign up and pay. It never holds the customer's business data.
- The **workspace** is the core dashboard of this starter, running for that customer only, with its own database.
- Same code base: the portal is a core installation with the *Portal* plugins; workspaces are core installations served by the tenancy layer.

## 2. Customer journey

| Step | Screen | What happens |
|---|---|---|
| 1 | **Sign up** | Name, e-mail, password, company name, country, language (Arabic/English). E-mail confirmation. Rate limits and bot check. Affiliate link remembered if present |
| 2 | **Choose industry** | Cards: Clinic, Restaurant, Store, Agency, Academy, Real estate, School, Other. Each card = an edition (EDITIONS.md) |
| 3 | **Choose plan** | Plans side by side (for example Free / Starter / Business). Each plan shows: plugins included for this industry, limits (users, storage, records), price per month or year in the customer's currency |
| 4 | **Plugins** | The compatible list for the chosen industry: **Recommended** (the edition's plugins, pre-ticked), **Included in your plan** (free), **Add-ons** (paid, price shown), **Not available on this plan** (upgrade hint). Required plugins added automatically |
| 5 | **Pay or start trial** | Total per month/year. Card or other method on the payment provider's own page (no card data on our servers). Or a free trial without payment if the plan allows |
| 6 | **Workspace created** | Address `acme.<product-domain>`, its database, the chosen plugins installed, default roles of the edition, the customer as Super admin. E-mail with the link |
| 7 | **First sign-in** | Setup checklist (company profile, invite team, first records) |

Later, inside the workspace, an **Apps** page (the Plugins page for customers) shows the same catalogue: install included plugins, buy add-ons, cancel add-ons, upgrade the plan. Buying and cancelling happen in the portal; the workspace follows.

## 3. Catalogue

Kept in the **central database**, not in code, so prices and texts change without a release.

| Field | Example |
|---|---|
| Plugin | `booking` (must match an existing plugin `name`) |
| Title, short and long description | Arabic and English |
| Icon, screenshots | |
| Industries | `clinic`, `salon`, `academy` or `all` |
| Requires / conflicts | from the plugin manifest, shown to the customer |
| Status | beta / available / retired |
| Pricing | included in plans [Starter, Business]; add-on price per month and per year, per currency (EGP, AED, USD) |
| Limits | for example "200 bookings per month on Starter" |

**Compatible list for an industry** = plugins whose industries contain that industry or `all`, status available, core version supported by the customer's workspace.

## 4. Plans (membership)

| Field | Meaning |
|---|---|
| Name, description | Arabic and English |
| Price | Per month and per year, per currency; tax handled by the billing configuration |
| Trial | Number of days, with or without payment details |
| Included plugins | By industry (a Clinic Starter can include different plugins than a Restaurant Starter) |
| Limits | Users, storage, records per plugin, e-mails per month |
| Add-ons allowed | Which paid plugins can be bought on this plan |

Plans and prices are entered by your team; none are invented in code.

## 5. Entitlements: what a workspace may use

```
allowed plugins = plugins included in the plan for the workspace's industry
                + paid add-ons with an active subscription item
                + their required plugins
limits          = plan limits + add-on limits
```

- The portal sends the entitlements to the workspace (signed message on every change, plus a daily check).
- The workspace's plugin manager refuses to install or enable a plugin that is not allowed, and the Apps page shows a "Buy" or "Upgrade" button instead.
- Limits are checked by the core (users, storage) and by plugins (their own records), with a friendly message and an upgrade link.

## 6. Billing life cycle

| Event | Effect in the workspace |
|---|---|
| Trial ends without payment | Read-only for 7 days, then suspended |
| Payment succeeded | Entitlements stay or grow |
| Payment failed | Retries over a set period with e-mails; banner in the workspace |
| Still unpaid after the grace period | Read-only (data visible, nothing can be changed) |
| Suspended | Only the billing page opens |
| Add-on cancelled | At the end of its paid period the plugin is **disabled, data kept** |
| Plan downgraded | Plugins not included any more are disabled (data kept); limits apply from the next period |
| Upgrade | Immediately; price difference charged pro rata |
| Workspace cancelled | Export offered (Excel/CSV + files); data deleted after a notice period, with a final e-mail |

All numbers (grace days, notice period) are settings, decided by the founder (DECISIONS.md).

Billing data (subscriptions, invoices, payments, refunds, taxes) follows the finance rules of Vintidia OS: exact decimal money with currency, invoices never edited (credit notes instead), payment webhooks processed once only.

## 7. What your team sees (Vintidia OS)

| Screen | Content |
|---|---|
| Plans & pricing | Plans, included plugins per industry, prices per currency, limits, trials |
| Catalogue | Plugins, texts, screenshots, industries, add-on prices, status |
| Customers & workspaces | Who signed up, industry, plan, plugins, status, last activity |
| Subscriptions & payments | Renewals, failed payments, refunds, revenue (MRR, churn) |
| Support | Tickets linked to the workspace |

This is the SaaS module of the Vintidia OS architecture (`/srv/vintidia_os/docs/`), with affiliate commissions on SaaS payments.

## 8. Rules

- No business data in the portal; no billing data in workspaces except what the workspace needs to show.
- Card details only on the payment provider's page.
- A workspace never decides its own entitlements; it only follows the portal.
- Disabling for non-payment never deletes data; deletion only after cancellation and the notice period.
- Every price, plan and limit is configuration entered by the team, never hard-coded.
- Arabic and English in every customer-facing screen and e-mail.

## 9. One customer, several projects

Decided by the founder on 14 December 2026. Not built yet; it belongs to roadmap steps 10 to 13.

```
Customer account (one login)
 ├─ Project "Nour Café"     café     Professional    nour-cafe.vintidia.me
 ├─ Project "Nour Books"    shop     Starter         nour-books.vintidia.me
 └─ Project "Nour Clinic"   clinic   Trial           nour-clinic.vintidia.me
```

A project is one workspace. Everything that costs money or holds data belongs to the **project**, not to the account:

| Belongs to the account | Belongs to each project |
|---|---|
| Name, e-mail, mobile, password | Address, industry and plugins |
| Company and invoice details (a project may use other details) | Membership: plan, add-ons, limits, trial, renewal date, status |
| List of projects | Its own database, users, roles and backups |
| People who may manage payments | Its own connections and API keys (SDK.md) |

Rules:

- Changing, stopping or not paying one project never touches another.
- One project can move to another account only if both owners confirm.
- Staff are users of one project. A person who works in two projects has a user in each; the owner opens all from the account page.
- Cancelling a project offers its data first; the account stays.
- Prices and limits are counted per project, never added together.

Main tables of the portal: `accounts`, `projects` (account, address, industry, status), `subscriptions` (project, plan, dates, status), `subscription_items` (add-ons), `invoices` (account, project), `account_members` (account, person, owner or payments).

Pages: *My projects*, *New project*, *One project* (membership, add-ons, payments, open), and the account details.
