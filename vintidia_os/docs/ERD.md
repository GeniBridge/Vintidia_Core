# Vintidia OS: database ERD and schema rules

Version 0.1, 6 December 2026. Draft for review. Target: PostgreSQL 16 (P2).

The ERD is split by module. Each module's tables are created in that module's own migrations, in the phase that needs them ([ROADMAP.md](ROADMAP.md)); nothing is created all at once.

## 1. Conventions

| Rule | Detail |
|---|---|
| Keys | `id BIGINT GENERATED ALWAYS AS IDENTITY`; public references use ULIDs or readable numbers (`CUS-000001`) in a separate unique column |
| Money | `NUMERIC(20,4)` + `currency CHAR(3)`; functional-currency copy `amount_functional NUMERIC(20,4)` + `fx_rate_id` |
| Rates | `NUMERIC(9,6)` for percentages (0.140000 = 14 %); exchange rates `NUMERIC(20,10)` |
| Time | `TIMESTAMPTZ` stored UTC; business dates (invoice date, period) as `DATE` |
| Scope | `legal_entity_id`, `country_code CHAR(2)`, `business_unit_id` on business and finance rows |
| Bilingual text | `JSONB` `{ "en": "…", "ar": "…" }` for names, descriptions, templates |
| Status | `TEXT` + CHECK constraint on allowed values (no PostgreSQL enums, easier to extend) |
| Deletion | Soft delete (`deleted_at`) for master data; **never** for financial rows (immutable, reversed instead) |
| Audit | `created_by`, `updated_by`, timestamps on every table; changes also in `audit_logs` |
| Idempotency | `idempotency_key TEXT UNIQUE` on journal entries, payments, commissions, webhook inbox |
| Naming | snake_case, plural tables, `<table>_id` foreign keys, module prefix where a name could clash |

## 2. Core & organisation (Phase 1)

```mermaid
erDiagram
    countries ||--o{ legal_entities : "registered in"
    countries ||--o{ country_settings : has
    currencies ||--o{ countries : "default currency"
    currencies ||--o{ exchange_rates : "base/quote"
    legal_entities ||--o{ invoice_sequences : owns
    legal_entities ||--o{ bank_accounts : owns
    legal_entities ||--o{ business_unit_entities : operates
    business_units ||--o{ business_unit_entities : "run by"
    business_units ||--o{ platforms : has
    locales }o--|| countries : "used in"
    users ||--o{ role_user : has
    roles ||--o{ role_user : grants
    roles ||--o{ role_grants : "scoped by"
    users ||--o{ login_events : logs
    users ||--o{ user_sessions : has
    users ||--o{ audit_logs : "acts in"

    countries { char2 code PK "EG, AE, US" jsonb name text currency_code text timezone bool is_active jsonb features }
    currencies { char3 code PK smallint minor_units text symbol }
    exchange_rates { bigint id PK char3 base char3 quote numeric rate text source timestamptz rated_at }
    legal_entities { bigint id PK text code UK "VNT-EG" jsonb legal_name char2 country_code char3 functional_currency text timezone text commercial_reg text tax_id_enc jsonb address bool is_active }
    business_units { bigint id PK text code UK "DEV SAAS ACA DIG" jsonb name text domain }
    business_unit_entities { bigint business_unit_id FK bigint legal_entity_id FK char2 country_code }
    platforms { bigint id PK bigint business_unit_id FK text name text url text status }
    locales { text code PK "ar-EG en-EG" char2 country_code text language bool is_active }
    country_settings { char2 country_code PK jsonb address_format jsonb phone_format jsonb invoice_rules }
    invoice_sequences { bigint id PK bigint legal_entity_id FK text series text prefix int year bigint next_number }
    users { bigint id PK text name text email UK text locale text timezone text password bool is_active text mfa_secret_enc timestamptz last_login_at }
    roles { bigint id PK text name UK bool is_super jsonb permissions }
    role_grants { bigint id PK bigint role_id FK text permission jsonb business_unit_ids jsonb legal_entity_ids jsonb country_codes jsonb data_classes }
    audit_logs { bigint id PK bigint user_id FK text actor_type text action text subject_type bigint subject_id jsonb before jsonb after text ip text request_id timestamptz created_at }
```

`invoice_sequences.next_number` is read and incremented with `SELECT … FOR UPDATE` inside the invoice transaction, so numbering is gap-free per series.

## 3. Customers, sales, contracts (Phases 1–2)

```mermaid
erDiagram
    customers ||--o{ customer_contacts : has
    customers ||--o{ customer_addresses : has
    customers ||--o{ customer_external_ids : "known as"
    customers ||--o{ customer_notes : has
    customers ||--o{ customer_documents : has
    customers ||--o{ customer_activity_logs : timeline
    customers ||--o{ leads : "converted from"
    customers ||--o{ opportunities : has
    opportunities ||--o{ quotations : has
    quotations ||--o{ quotation_items : has
    quotations ||--o| contracts : "accepted into"
    contracts ||--o{ contract_parties : has
    contracts ||--o{ contract_versions : has
    contract_versions ||--o{ contract_documents : files
    document_templates ||--o{ contract_versions : "generated from"
    contracts ||--o{ signature_requests : has

    customers { bigint id PK text number UK "CUS-000001" text type "individual business" jsonb name text email text phone_e164 text tax_id_enc char2 country_code text status text source }
    customer_external_ids { bigint customer_id FK bigint platform_id FK text external_id "UK(platform, external_id)" }
    leads { bigint id PK bigint business_unit_id FK bigint customer_id FK text status text source bigint owner_id FK }
    opportunities { bigint id PK bigint customer_id FK bigint business_unit_id FK text stage numeric value char3 currency smallint probability date expected_close }
    quotations { bigint id PK text number UK bigint opportunity_id FK bigint legal_entity_id FK int version text status date valid_until char3 currency text language }
    quotation_items { bigint id PK bigint quotation_id FK bigint product_id FK jsonb description numeric qty numeric unit_price numeric discount bigint tax_category_id FK }
    contracts { bigint id PK text number UK text type bigint customer_id FK bigint legal_entity_id FK bigint business_unit_id FK text status date starts_on date ends_on date renew_notice_on }
    document_templates { bigint id PK text type text language char2 country_code int version text status bigint approved_by FK }
    signature_requests { bigint id PK bigint contract_id FK text provider text provider_ref text status timestamptz signed_at }
```

Customers have **no** affiliate column. Attribution lives in `customer_attributions` (§7).

## 4. Projects & support (Phase 2)

```mermaid
erDiagram
    projects ||--o{ project_milestones : has
    projects ||--o{ project_tasks : has
    project_tasks ||--o{ project_tasks : subtasks
    projects ||--o{ project_members : has
    projects ||--o{ time_entries : logs
    projects ||--o{ project_expenses : incurs
    projects ||--o{ deliverables : delivers
    project_categories ||--o{ projects : groups
    tickets ||--o{ ticket_messages : has
    ticket_messages ||--o{ ticket_attachments : has
    ticket_departments ||--o{ tickets : owns
    tickets ||--o{ ticket_assignments : history
    sla_policies ||--o{ tickets : applies

    projects { bigint id PK text number UK bigint customer_id FK bigint contract_id FK bigint opportunity_id FK bigint business_unit_id FK bigint legal_entity_id FK text billing_mode "fixed milestones hourly retainer" numeric budget char3 currency text status }
    project_milestones { bigint id PK bigint project_id FK jsonb name numeric amount date due_on text status "planned delivered approved invoiced paid" }
    project_members { bigint project_id FK bigint person_id FK text role numeric cost_rate numeric bill_rate }
    time_entries { bigint id PK bigint project_id FK bigint task_id FK bigint person_id FK date worked_on int minutes bool billable text status }
    tickets { bigint id PK text number UK bigint customer_id FK bigint business_unit_id FK bigint department_id FK text channel text priority text status timestamptz first_response_due timestamptz resolution_due }
```

## 5. Catalogue, subscriptions, academy (Phase 3)

```mermaid
erDiagram
    product_categories ||--o{ products : groups
    products ||--o{ subscription_plans : offers
    subscription_plans ||--o{ plan_prices : "priced per country/currency"
    customers ||--o{ subscriptions : holds
    subscription_plans ||--o{ subscriptions : "on plan"
    subscriptions ||--o{ subscription_items : has
    subscriptions ||--o{ tenants : provisions
    subscription_items ||--o{ usage_records : meters
    coupons ||--o{ coupon_redemptions : used
    customers ||--|| students : "is a"
    instructors ||--o{ courses : teaches
    courses ||--o{ lessons : has
    learning_paths ||--o{ courses : includes
    students ||--o{ course_purchases : buys
    students ||--o{ memberships : holds
    students ||--o{ learning_progress : tracks
    courses ||--o{ quizzes : has
    students ||--o{ certificates : earns

    products { bigint id PK bigint business_unit_id FK bigint category_id FK text code UK jsonb name bigint tax_category_id FK text kind "saas course service membership" }
    subscription_plans { bigint id PK bigint product_id FK text code text interval "month year usage" int trial_days bool is_free }
    plan_prices { bigint id PK bigint plan_id FK char2 country_code char3 currency numeric amount bool tax_inclusive date valid_from date valid_to }
    subscriptions { bigint id PK text number UK bigint customer_id FK bigint plan_id FK bigint legal_entity_id FK char2 country_code char3 currency bigint tax_profile_id FK bigint payment_provider_id FK text status date current_period_start date current_period_end timestamptz cancelled_at }
    tenants { bigint id PK bigint subscription_id FK text slug UK text status }
    usage_records { bigint id PK bigint subscription_item_id FK numeric quantity timestamptz recorded_at text idempotency_key UK }
    memberships { bigint id PK bigint student_id FK bigint plan_id FK text status date current_period_end }
    course_purchases { bigint id PK bigint student_id FK bigint course_id FK bigint invoice_id FK text status }
    certificates { bigint id PK bigint student_id FK bigint course_id FK text verify_code UK timestamptz issued_at }
```

## 6. Billing, ledger, tax (Phase 4)

```mermaid
erDiagram
    invoices ||--o{ invoice_items : has
    invoice_items ||--o{ tax_transactions : taxed
    invoices ||--o{ payment_allocations : "paid by"
    payments ||--o{ payment_allocations : allocates
    payments ||--o{ refunds : "refunded by"
    invoices ||--o{ credit_notes : "corrected by"
    payment_providers ||--o{ payments : processes
    chart_of_accounts ||--o{ journal_entry_lines : posts
    journal_entries ||--o{ journal_entry_lines : has
    journal_entries ||--o| journal_entries : reverses
    fiscal_periods ||--o{ journal_entries : in
    suppliers ||--o{ supplier_bills : sends
    bank_accounts ||--o{ bank_transactions : has
    bank_transactions }o--o{ payments : "reconciled with"
    tax_jurisdictions ||--o{ tax_jurisdictions : parent
    tax_jurisdictions ||--o{ tax_rates : defines
    tax_categories ||--o{ tax_rates : for
    legal_entities ||--o{ tax_registrations : holds
    tax_registrations ||--o{ tax_filing_periods : files

    invoices { bigint id PK text number UK bigint legal_entity_id FK bigint business_unit_id FK char2 country_code bigint customer_id FK char3 currency date issued_on date due_on text status "draft issued partially_paid paid void" numeric subtotal numeric tax_total numeric total text source_type bigint source_id text language }
    invoice_items { bigint id PK bigint invoice_id FK bigint product_id FK jsonb description numeric qty numeric unit_price numeric discount numeric net bigint tax_category_id FK date service_from date service_to }
    payments { bigint id PK text number UK bigint legal_entity_id FK bigint customer_id FK bigint provider_id FK text provider_ref numeric amount char3 currency numeric fee text status "pending succeeded failed refunded charged_back" timestamptz paid_at text idempotency_key UK }
    refunds { bigint id PK bigint payment_id FK numeric amount text reason text status text idempotency_key UK }
    journal_entries { bigint id PK text number UK bigint legal_entity_id FK date entry_date text status "draft posted" text source_module text source_type bigint source_id bigint reverses_entry_id FK text idempotency_key UK bigint approved_by FK }
    journal_entry_lines { bigint id PK bigint journal_entry_id FK bigint account_id FK numeric debit numeric credit char3 currency numeric debit_functional numeric credit_functional bigint fx_rate_id FK bigint business_unit_id FK char2 country_code bigint customer_id bigint supplier_id bigint project_id bigint product_id bigint affiliate_id text tax_code }
    chart_of_accounts { bigint id PK bigint legal_entity_id FK text code jsonb name text type "asset liability equity revenue expense" bigint parent_id FK bool is_postable }
    tax_rates { bigint id PK bigint jurisdiction_id FK bigint category_id FK text customer_status numeric rate jsonb rule date valid_from date valid_to int version bigint approved_by FK }
    tax_transactions { bigint id PK text document_type bigint document_line_id bigint tax_rate_id FK int rule_version numeric base numeric amount char3 currency text direction "input output" }
```

DB-level guarantees:

- `journal_entry_lines`: CHECK (`debit >= 0 AND credit >= 0 AND (debit = 0) <> (credit = 0)`).
- Trigger `forbid_posted_change`: UPDATE/DELETE on `journal_entries` with `status = 'posted'` and on their lines raises an exception.
- Deferred constraint trigger: on commit, sum(debit) = sum(credit) per entry and currency.
- `invoices` with status ≠ `draft`: amounts frozen by trigger; changes only via credit notes.

## 7. Affiliates (Phase 5)

```mermaid
erDiagram
    affiliates ||--o{ affiliate_program_members : joins
    affiliate_programs ||--o{ affiliate_program_members : has
    affiliate_programs ||--o{ affiliate_applications : receives
    affiliates ||--o{ affiliate_domains : "promotes on"
    affiliates ||--o{ affiliate_tracking_links : owns
    affiliate_tracking_links ||--o{ affiliate_clicks : records
    affiliate_clicks ||--o| referrals : "may become"
    referrals ||--o| customer_attributions : creates
    customers ||--o{ customer_attributions : "one per program"
    affiliate_programs ||--o{ customer_attributions : scopes
    customer_attributions ||--o{ attribution_history : changes
    commission_rules ||--o{ commission_rule_versions : versions
    commission_rule_versions ||--o{ commissions : "snapshot used"
    payments ||--o{ commissions : "earned from"
    commissions ||--o{ commission_adjustments : "reversed by"
    affiliates ||--o{ affiliate_wallets : "per currency"
    affiliate_wallets ||--o{ payout_requests : requests
    payout_requests ||--o{ payout_transactions : paid
    affiliates ||--o{ fraud_flags : flagged

    affiliates { bigint id PK text code UK bigint customer_id "self-referral check" jsonb profile text status text payout_details_enc }
    affiliate_programs { bigint id PK bigint business_unit_id FK, UK text attribution_model "first_valid last_valid" int window_days int lock_days numeric min_payout }
    affiliate_tracking_links { bigint id PK bigint affiliate_id FK bigint program_id FK text token UK text campaign text target_url }
    affiliate_clicks { bigint id PK bigint link_id FK text ip_hash text ua_hash text landing timestamptz clicked_at }
    customer_attributions { bigint id PK bigint customer_id FK bigint program_id FK bigint affiliate_id FK bigint referral_id FK text source "link coupon admin" text status timestamptz attributed_at timestamptz locked_until }
    commission_rules { bigint id PK bigint program_id FK bigint affiliate_id "null = program default" text item_type bigint item_id text kind "fixed percent recurring hybrid tiered" }
    commission_rule_versions { bigint id PK bigint rule_id FK int version jsonb terms date valid_from date valid_to bigint approved_by FK }
    commissions { bigint id PK bigint affiliate_id FK bigint program_id FK bigint customer_id FK bigint payment_id FK bigint rule_version_id FK jsonb rule_snapshot numeric base numeric amount char3 currency text status "pending available reserved paid reversed" timestamptz available_at text idempotency_key UK }
    commission_adjustments { bigint id PK bigint commission_id FK text reason "refund chargeback admin" numeric amount bigint refund_id }
    affiliate_wallets { bigint id PK bigint affiliate_id FK char3 currency "UK(affiliate, currency)" bigint version }
    payout_requests { bigint id PK bigint wallet_id FK numeric amount text status "requested approved processing paid rejected" bigint requested_by bigint approved_by }
    fraud_flags { bigint id PK text subject_type bigint subject_id text rule text severity text status bigint reviewed_by }
```

Key constraints:

- `customer_attributions`: partial unique index `(customer_id, program_id) WHERE status = 'active'`. This is the rule that the same customer can belong to A (SaaS), B (Academy), C (Digital) and D (Development) without overwrite.
- `commissions`: unique `(payment_id, affiliate_id, rule_version_id)` + unique `idempotency_key`.
- Wallet amounts are **not stored as a balance column**; they are sums of ledger lines on the affiliate's sub-accounts. The wallet row exists to be locked (`FOR UPDATE`) during payout requests.

## 8. People, assets, automation, integrations (Phases 1, 6, 7)

```mermaid
erDiagram
    departments ||--o{ people : has
    positions ||--o{ people : holds
    people ||--o{ employment_contracts : signs
    people ||--o{ attendance_records : logs
    people ||--o{ compensation_records : paid
    people ||--o{ payroll_cost_records : costs
    users |o--o| people : "login of"
    suppliers ||--o{ purchase_orders : receives
    purchase_orders ||--o{ assets : delivers
    assets ||--o{ asset_assignments : assigned
    assets ||--o{ depreciation_schedules : depreciates
    automation_workflows ||--o{ automation_executions : runs
    notification_templates ||--o{ notifications : renders
    api_clients ||--o{ webhook_endpoints : subscribes
    webhook_endpoints ||--o{ webhook_deliveries : sends
    outbox_events ||--o{ webhook_deliveries : delivered
    webhook_inbox }o--|| api_clients : "received from"

    people { bigint id PK text kind "employee contractor instructor" bigint legal_entity_id FK bigint department_id FK bigint position_id FK jsonb name text status }
    compensation_records { bigint id PK bigint person_id FK numeric amount char3 currency text basis "monthly hourly" numeric hourly_cost date valid_from }
    payroll_cost_records { bigint id PK bigint person_id FK date period numeric gross_cost char3 currency bigint journal_entry_id FK }
    assets { bigint id PK text tag UK text kind bigint legal_entity_id FK numeric cost char3 currency date acquired_on bigint supplier_id FK }
    automation_workflows { bigint id PK text trigger jsonb conditions jsonb actions bool is_active }
    outbox_events { bigint id PK text event_id UK text type jsonb payload timestamptz occurred_at timestamptz dispatched_at }
    webhook_inbox { bigint id PK text source text event_id text type jsonb payload text status int attempts "UK(source, event_id)" }
    webhook_deliveries { bigint id PK bigint endpoint_id FK bigint outbox_event_id FK int attempt int response_code text status timestamptz next_retry_at }
    api_clients { bigint id PK text name jsonb scopes text secret_hash jsonb ip_allow bigint platform_id FK }
```

## 9. Migration from today's Vintidia Center (Phase 1)

| Today (SQLite) | Target (PostgreSQL) |
|---|---|
| `users`, `roles`, `role_user`, `settings` | Same tables, plus `role_grants`, MFA columns, `user_sessions`, `login_events` |
| `admin_logs` | Copied into `audit_logs` |
| `countries` (tax, payment methods, company details JSON) | `countries`, `legal_entities`, `tax_registrations`, `payment_providers` (only data actually entered; nothing invented) |
| `projects`, `project_countries` | `platforms`, `business_unit_entities` (P5) |

The copy is done by a one-off, tested migration command run on a backup first; the SQLite file is kept read-only for 90 days.
