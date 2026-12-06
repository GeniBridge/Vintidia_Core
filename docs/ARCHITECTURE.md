# Vintidia OS: system architecture

Version 0.1, 6 December 2026. Draft for review. Proposals marked **P#** and open questions marked **O#** refer to [DECISIONS.md](DECISIONS.md).

## 1. Context

```mermaid
flowchart LR
    subgraph Platforms["Vintidia platforms (external)"]
        COM[vintidia.com<br/>Custom Development]
        ME[vintidia.me<br/>SaaS products]
        ACA[vintidia.academy<br/>Academy]
        DIG[vintidia.digital<br/>Digital marketing]
    end
    STAFF((Staff)) -->|browser, MFA| OS[os.vintidia.com<br/>Admin]
    AFF((Affiliates)) -->|browser| PARTNERS[partners.vintidia.com<br/>Partner portal]
    Platforms -->|signed webhooks + REST v1| API[api.vintidia.com<br/>Central API]
    OS & PARTNERS & API --> CORE[(Vintidia OS<br/>Laravel modular monolith)]
    CORE -->|signed webhooks| Platforms
    CORE --> PAY[Payment providers]
    CORE --> SIGN[E-signature provider]
    CORE --> MAIL[E-mail / SMS / WhatsApp]
    CORE --> ETA[Egyptian Tax Authority<br/>e-invoicing, after review]
```

One Laravel application serves three hosts. The host only decides which routes and guards apply:

| Host | Audience | Auth | Routes |
|---|---|---|---|
| os.vintidia.com | Staff | Session + MFA (TOTP) | `routes/admin.php` (exists today) |
| partners.vintidia.com | Affiliates | Separate guard `partner`, session + optional MFA | `routes/partners.php` |
| api.vintidia.com | Platforms, integrations | OAuth2 client credentials (Laravel Passport) or Sanctum tokens per API client, scoped | `routes/api_v1.php` |

## 2. Runtime and deployment

```mermaid
flowchart TB
    NGINX[nginx proxy<br/>TLS, rate limits] --> APP[vintidia_os<br/>PHP 8.4-FPM + Laravel 13]
    APP --> PG[(PostgreSQL 16)]
    APP --> REDIS[(Redis 7<br/>cache, sessions, queues)]
    HORIZON[vintidia_os_worker<br/>Horizon queues] --> PG & REDIS
    SCHED[vintidia_os_scheduler<br/>schedule:work] --> PG & REDIS
    APP & HORIZON --> S3[(MinIO / S3<br/>private documents)]
    BACKUP[backup job<br/>encrypted, off-site] --> PG & S3
```

- Docker Compose on the current server, behind the existing nginx proxy container. Same image for web, worker and scheduler; different commands.
- Queues: `webhooks-in`, `webhooks-out`, `finance` (single worker, ordered), `notifications`, `exports`, `default`.
- Logs: JSON to stdout → central log store (Loki or similar, Phase 7). Errors alerted by e-mail or Telegram.
- Health: `/up` (exists), plus queue lag and failed-job count checks.
- Backups (P8): nightly `pg_dump` + storage sync, encrypted with age/GPG, copied off the server, 30 daily + 12 monthly, monthly restore test.

## 3. Modular monolith

### 3.1 Code layout

```
src/app/
  Core/            shared kernel: Money, Currency, Locale, Clock, IDs, events base, audit, permissions engine
  Modules/
    Organization/  countries, legal entities, business units, platforms, currencies, exchange rates, settings
    Identity/      users, roles, permissions, MFA, sessions, login history
    Customers/     central customer identity, contacts, addresses, notes, documents, timeline
    Sales/         leads, opportunities, pipeline, quotations, price lists, orders
    Contracts/     contracts, versions, templates, signature requests
    Projects/      client projects, tasks, milestones, members, time entries, deliverables
    Support/       tickets, messages, departments, SLA, knowledge base
    Catalog/       products, services, categories, plans, prices per country/currency
    Subscriptions/ subscriptions, items, usage, tenants, trials, coupons
    Academy/       students, instructors, courses, lessons, memberships, progress, certificates
    Billing/       invoices, credit notes, payments, refunds, invoice sequences, payment providers
    Ledger/        chart of accounts, journal entries, ledger, wallets, reconciliation
    Tax/           jurisdictions, registrations, categories, rates (versioned), profiles, tax transactions, filing periods
    Affiliates/    affiliates, programs, links, clicks, referrals, attributions, rules, commissions, payouts, fraud flags
    People/        employees, contractors, departments, positions, contracts, attendance, compensation, payroll costs
    Assets/        assets, inventory, suppliers, purchase orders, depreciation
    Automation/    workflows, triggers, conditions, actions, executions, notifications, templates
    Integrations/  API clients, webhook endpoints, inbox/outbox, event log, retries, provider connections
    Reporting/     read models, dashboards, profitability, exports
```

Each module has its own `ServiceProvider`, `routes/`, `database/migrations/`, `Models/`, `Actions/` (one class per use case), `Events/`, `Listeners/`, `Policies/`, `Http/` and `tests/`.

### 3.2 Boundary rules

1. **A module owns its tables.** Table names carry the module's prefix where ambiguity is possible (`billing_payments`, `ledger_entries`). Only the owner writes to them.
2. **Other modules read through the owner's public service** (`Customers\Contracts\CustomerDirectory`), never through its Eloquent models. Reporting is the only exception: it reads through database **views** that the owning module publishes.
3. **Writes across modules happen through events or the owner's Action classes.** Example: Billing records a payment and raises `PaymentSucceeded`; Ledger posts the journal entry; Affiliates calculates commissions; Projects marks the milestone paid. Billing does not know the other three exist.
4. **Foreign keys across modules are allowed only towards Core, Organization and Customers** (shared identity). Everything else references by ID + type and is checked by the owner.
5. Architecture tests (Pest arch) fail the build if a module imports another module's internals.

### 3.3 Module dependency map

Arrows read "depends on". Lower layers never depend on higher ones.

```mermaid
flowchart BT
    subgraph L0["Layer 0: Kernel"]
        CORE[Core<br/>Money · Locale · Audit · Events · Permissions engine]
    end
    subgraph L1["Layer 1: Foundation"]
        ORG[Organization<br/>countries · legal entities · business units · currencies]
        IDN[Identity<br/>users · roles · MFA]
        INT[Integrations<br/>API clients · webhooks inbox/outbox]
    end
    subgraph L2["Layer 2: Shared master data"]
        CUS[Customers]
        TAX[Tax]
        CAT[Catalog]
        PPL[People]
    end
    subgraph L3["Layer 3: Money core"]
        LED[Ledger]
        BIL[Billing]
    end
    subgraph L4["Layer 4: Business operations"]
        SAL[Sales]
        CON[Contracts]
        PRJ[Projects]
        SUB[Subscriptions]
        ACA[Academy]
        SUP[Support]
        AFF[Affiliates]
        AST[Assets]
    end
    subgraph L5["Layer 5: Cross-cutting consumers"]
        AUT[Automation]
        REP[Reporting & BI]
    end
    ORG & IDN & INT --> CORE
    CUS & TAX & CAT & PPL --> ORG
    CUS --> IDN
    TAX --> ORG
    LED --> ORG
    BIL --> CUS & TAX & LED & CAT
    SAL --> CUS & CAT & TAX
    CON --> CUS
    PRJ --> CUS & PPL
    SUB --> CUS & CAT & BIL
    ACA --> CUS & CAT & BIL & PPL
    SUP --> CUS & PPL
    AFF --> CUS & LED
    AST --> LED
    AUT -.events.-> L4
    REP -.read views.-> L3 & L4
```

Event links (not compile-time dependencies):

| Event (producer) | Consumers |
|---|---|
| `customer.registered` (Customers) | Affiliates (attribution), Automation |
| `quotation.accepted` (Sales) | Contracts (draft contract), Projects or Subscriptions |
| `contract.signed` (Contracts) | Projects (start), Sales (won), Automation |
| `invoice.issued` (Billing) | Ledger (AR + revenue/deferred + output tax), Tax, Automation |
| `payment.succeeded` (Billing) | Ledger, Affiliates (commission), Projects/Subscriptions/Academy (mark paid / renew), Automation |
| `payment.refunded`, `payment.charged_back` (Billing) | Ledger (reversal), Affiliates (commission reversal), Subscriptions (status) |
| `subscription.renewed`, `subscription.cancelled` (Subscriptions) | Billing (next invoice), Affiliates (eligibility), Reporting |
| `milestone.approved` (Projects) | Billing (invoice milestone) |
| `time_entry.approved` (Projects), `payroll.posted` (People) | Ledger (cost), Reporting (profitability) |
| `commission.created`, `payout.approved` (Affiliates) | Ledger, Automation |

## 4. Cross-cutting design

### 4.1 Organisation scope on every record

Every business record carries `legal_entity_id`, `country_code`, `business_unit_id` where relevant. Financial records always carry all three plus `currency`. Queries go through a `Scope` object built from the user's permissions, so an Academy Manager never receives SaaS finance rows even through search or exports.

### 4.2 Permissions (Module 17)

- Today: roles hold a list of permission keys (`projects.view`, …), roles add up, Super admin bypasses. This stays.
- Added: **grants with scope**. A role grant can be limited to business units, legal entities, countries, and data classes (`finance.sensitive`, `hr.payroll`, `customers.pii`). Record-level rules live in Policies (e.g. a project member sees their project).
- Permission keys follow `module.resource.action` (`billing.invoice.issue`, `affiliates.payout.approve`).
- Separation of duties: the person who requests a payout or creates a journal entry cannot approve it.

### 4.3 Money

- `Core\Money` value object: `amount` as string/brick-math `BigDecimal`, `currency` ISO 4217. No float anywhere; a static analysis rule blocks `float` casts on money columns.
- Rounding: to the currency's minor units (EGP, AED, USD: 2 decimals), HALF_UP at document line level; tax rounding (per line or per document) set in the tax rule configuration.
- Every financial row keeps the **original currency and amount**, plus `fx_rate_id` and the converted amount in the legal entity's functional currency.

### 4.4 Ledger (Module 9)

- Double entry: `journal_entries` (header) and `journal_entry_lines` (debit or credit, account, amount, currency, functional amount, dimensions: legal entity, business unit, country, customer/supplier, project, product, affiliate, tax code).
- States: `draft` → `posted`. Posted entries and lines are immutable: a PostgreSQL trigger rejects UPDATE/DELETE. Corrections create a **reversal entry** linked by `reverses_entry_id`.
- Each posting is in one DB transaction and must balance per currency (deferred constraint + application check).
- Source link: `source_module`, `source_type`, `source_id`, and a **unique `idempotency_key`** so the same event can never post twice.
- Periods: `fiscal_periods` open/closed per legal entity; posting into a closed period is refused (adjustments go to the current period).
- Wallets (affiliates): balance is the sum of ledger lines on the affiliate's sub-account by state (`pending`, `available`, `reserved`, `paid`). A payout request locks the wallet row (`SELECT … FOR UPDATE`), checks the available balance and moves it to `reserved` in the same transaction, so concurrent requests cannot overdraw.

### 4.5 Revenue: four numbers kept apart

| Number | Source |
|---|---|
| Cash collected | Succeeded payments minus refunds, by payment date |
| Recognised revenue | Ledger revenue accounts by period (deferred revenue released over the service period per O7) |
| Accounting profit | Revenue minus expenses on ledger accounts, by period |
| Cash flow | Bank and cash accounts movement |

The executive dashboard labels each one and never mixes them in one figure.

### 4.6 Tax engine (Module 10)

- Nothing hard-coded. `tax_rates` are rows with `jurisdiction`, `tax_category`, `rate` or rule, `valid_from`, `valid_to`, `version`, and an author/approver.
- Calculation input: seller legal entity + registration, buyer country/region + tax status (registered business, consumer, exempt), product tax category, price inclusive/exclusive, document date. Output: lines with tax code, base, rate, amount, and the **rule version used**, stored on the invoice.
- USA: jurisdiction tree (state → county → city → special district) and nexus records per state; no single US rate.
- Egypt e-invoicing / e-receipt with the Tax Authority is a separate integration in Phase 4, enabled only after the accountant's review (O4).

### 4.7 Affiliates (Module 8)

- **One affiliate account, many program memberships.** Programs: Custom Development, SaaS, Academy, Digital Marketing (one per business unit).
- **Attribution is per (customer, program)**: unique index `customer_attributions(customer_id, program_id)` where `status = 'active'`. A new referral for another program creates another row and never overwrites. Changes go to `attribution_history`; admin overrides need a reason and are audited.
- Tracking: signed tokens (HMAC with key rotation) in links, `ref` cookie set by the platform, resolved **server-side** through `api.vintidia.com`. Browser-supplied affiliate IDs or amounts are ignored.
- Rule selection order: affiliate + specific item → affiliate + program → program default. Rules are versioned; every commission stores a **snapshot** of the rule used.
- Commission trigger: only `payment.succeeded` on an eligible item (never project created/completed). One commission per (payment, affiliate, rule) — unique index → idempotent.
- Lifecycle: `pending` (inside the lock period) → `available` → `reserved` (payout requested) → `paid`. Refund/chargeback → `commission_adjustments` reversal entry; if already paid, the affiliate's balance may go negative and is recovered from future commissions (policy O8).
- Fraud checks: self-referral (same customer identity, e-mail, phone, payment fingerprint, IP/device), click flooding, abnormal conversion ratios, coupon leaks. Hits create `fraud_flags` and hold the commission.

### 4.8 Integration contract (Module 16)

- REST, JSON, `/v1/…`, OpenAPI 3.1 generated from code (Scribe or l5-swagger), published at `api.vintidia.com/docs` for authorised clients.
- **Inbound webhooks**: stored first in `webhook_inbox` with unique `(source, event_id)`, signature verified (HMAC-SHA256 with timestamp, 5-minute tolerance), then processed by a queued job. Duplicate → 200 with no effect.
- **Outbound events**: transactional **outbox** table written in the same DB transaction as the business change; a worker delivers to subscribed endpoints with signature, exponential retry (1 m → 24 h, 10 attempts), then **dead-letter**; admins can replay with an audit entry.
- Event envelope:

```json
{
  "id": "evt_01JF…",            "type": "payment.succeeded",
  "version": 1,                  "occurred_at": "2026-12-06T10:15:00Z",
  "source": "vintidia.me",       "legal_entity": "VNT-EG",
  "country": "EG",               "reference": "PAY-EG-2026-000123",
  "idempotency_key": "…",        "data": { }
}
```

- Mutating API requests require an `Idempotency-Key` header; responses are stored for 24 h and replayed on repeat.

### 4.9 Localisation (Section 5)

- UI language per user (`users.locale`, exists), guests by cookie (exists), RTL stylesheet and Arabic font (exists). All strings through `__()`; JSON translation files per language; CI check that every key exists in every language.
- Formatting locale = UI language + entity country (`ar-EG`, `en-EG`, later `en-AE`, `en-US`): dates, numbers, currency via PHP `intl` (`NumberFormatter`, `IntlDateFormatter`). Stored times in UTC; shown in the user's timezone, documents in the legal entity's timezone.
- Bilingual business content (product names, templates, notifications) stored as JSON columns `{ "en": …, "ar": … }` with fallback.
- PDFs: rendered with a Chromium-based renderer (Browsershot/Gotenberg) so Arabic shaping and bidi are correct; fonts embedded (Montserrat + an Arabic face such as Alexandria or Noto Kufi/ Naskh). A test renders an Arabic invoice and checks text extraction.
- Exports: XLSX/CSV in UTF-8 with BOM; Arabic headers when the user's language is Arabic; numbers as numbers, not text.

### 4.10 Security baseline (Section 11)

| Area | Measure |
|---|---|
| Authentication | Argon2id passwords, breached-password check, TOTP MFA required for staff, recovery codes, login history, session list with remote sign-out, idle timeout |
| Authorisation | Scoped RBAC (§4.2), policies on every model, deny by default, permission changes audited |
| Web | CSRF (Laravel), output escaping in Blade, strict CSP, HSTS, `SameSite=Lax` secure cookies, rate limits per route group |
| API | OAuth2 client credentials with scopes, per-client rate limits, IP allow-list optional, signed webhooks |
| Data | PII and secrets encrypted at rest with Laravel encryption (`encrypted` casts) for bank details, tax IDs, API secrets; private S3 with short-lived signed URLs; upload type + size checks and AV scan |
| Finance | Immutable ledger, maker-checker approvals for payouts, refunds above threshold and manual journal entries |
| Audit | `audit_logs` append-only (who, what, before/after, IP, user agent, request ID) for every change in business and admin data |
| Operations | Least-privilege DB users (app user cannot drop/alter; migration user separate), encrypted backups, secrets only in `.env` (mode 600), dependency scanning in CI |

## 5. What carries over from the live Vintidia Center

| Today | In Vintidia OS |
|---|---|
| Users, roles (additive), permission keys, Super admin | Identity module, extended with scoped grants and MFA |
| Activity log (`admin_logs`) | Becomes `audit_logs` (data migrated) |
| Countries with tax, payment methods, company details | Split into Organization (countries, legal entities), Tax (registrations, rates) and Billing (payment providers). Data migrated |
| "Projects" (Vintidia's own sites) | Renamed **Platforms**, linked to business units (P5) |
| Settings (system name, main website) | Organization settings |
| EN / AR / IT, per-user language, RTL | Kept; Italian depends on O2 |
| Dashboard design, sidebar groups, loader | Kept as the design system for all modules |
