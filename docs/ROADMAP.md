# Vintidia OS: implementation roadmap

Version 0.1, 6 December 2026. Draft for review.

Each phase ends with: all tests green, a demo on a staging copy, the founder's approval, then deployment to os.vintidia.com with a backup first. The next phase does not start before approval (master prompt §14).

Durations assume one senior full-stack developer working with Claude Code; they are estimates for planning, not commitments.

## Phase 0: Approval of this pack (now)

- Founder answers [DECISIONS.md](DECISIONS.md) §3 (O1–O12) and approves or changes §2 (P1–P10).
- **Exit:** decisions recorded; Phase 1 scope frozen.

## Phase 1: Foundation (≈ 5–6 weeks)

| Work | Detail |
|---|---|
| Infrastructure | PostgreSQL 16, Redis 7, Horizon worker, scheduler, MinIO; staging copy at a private host; encrypted off-site backups with restore test |
| Data move | SQLite → PostgreSQL migration command; current users, roles, settings, activity log, countries, projects (→ platforms) carried over |
| Module skeleton | `app/Core`, `app/Modules/*` layout, architecture tests, CI (tests, static analysis, translation completeness) |
| Organisation | Countries (EG active; AE, US inactive), currencies, exchange rates, legal entities, business units DEV/SAAS/ACA/DIG, platforms, locales, country settings, activation checklist |
| Identity | Default roles from the master prompt, scoped grants, TOTP MFA, sessions, login history, password policy |
| Customers | Central customer identity, contacts, addresses, external IDs per platform, duplicate check and merge, timeline shell |
| Audit | `audit_logs` append-only, viewer with filters |
| API base | `api.vintidia.com` `/v1`, API clients with scopes, webhook inbox (signature + idempotency), outbox, OpenAPI docs; first endpoints: customers upsert/lookup |
| UI | New navigation groups (Overview, Business, Operations, Financial, System) driven by permissions; empty states for modules not yet built are hidden, not shown as fake pages |
| Localisation | AR/EN complete (+IT per O2), `ar-EG`/`en-EG` formatting, translation CI check |

**Deliverables produced in this phase:** roles & permission matrix (#9), localisation spec (#13), multi-country spec (#14), deployment architecture (#18), security checklist (#19), backup & DR plan (#20), testing strategy (#17), API architecture (#6) and first endpoint docs (#7), event/webhook spec (#8), UI wireframes for Phase 1–2 screens (#15).

**Exit:** a platform can create a customer by API idempotently; an Academy-scoped user cannot see SaaS data; MFA enforced; backup restored on staging; all screens in Arabic and English.

## Phase 2: Business operations (≈ 6 weeks)

Sales (leads, pipeline, quotations with PDF AR/EN), contracts (templates, versions, approvals, reminders), client projects (tasks, milestones, members, time entries, expenses), document storage, support tickets (departments, SLA, knowledge base), basic notifications (in-app + e-mail AR/EN).

**Exit:** lead → quotation → contract → project flow works end to end; ticket SLA breach raises an alert; quotation PDF in Arabic renders with correct shaping (tested).

## Phase 3: SaaS & Academy (≈ 5 weeks)

Catalogue and prices per country/currency, subscription lifecycle, trials, upgrades/downgrades, coupons, tenants, usage records; academy students, courses, memberships, purchases, progress, certificates (scope per O9, O10). Billing events are emitted; invoices are created in Phase 4.

**Exit:** subscription and membership lifecycles covered by tests; platforms receive tenant/membership events with signature.

## Phase 4: Finance & tax (≈ 7–8 weeks)

Chart of accounts (accountant-reviewed), journal engine with immutability triggers, invoices with gap-free numbering and AR/EN PDFs, credit notes, payments + provider webhooks (O5), refunds, allocation, AR ageing, suppliers and bills, expenses, bank accounts and reconciliation, revenue recognition (O7), fiscal periods, financial statements, tax engine (jurisdictions, categories, versioned rates, registrations, filing periods, reports), basic profitability by project/unit. Egyptian e-invoicing integration designed and enabled after review (O4).

**Deliverables:** finance & accounting architecture (#11), tax architecture (#12).

**Exit:** ledger always balanced (property tests), posted rows cannot be changed even by direct SQL as the app user, the Module 11 worked example gives 2,700, accountant signs off the configuration, OWASP ASVS L2 checklist passed.

## Phase 5: Affiliates (≈ 5 weeks)

Affiliate accounts, four independent programs, applications and approval, signed links, clicks, server-side attribution per (customer, program), coupons, versioned commission rules, commission engine on succeeded payments, reversals, wallets, payouts with maker-checker, fraud flags, partner portal at `partners.vintidia.com`.

**Deliverable:** affiliate attribution & commission specification (#10).

**Exit:** the 12 acceptance scenarios in [SRS.md](SRS.md) §5 pass as automated tests, including concurrent payout requests.

## Phase 6: People & operations (≈ 4 weeks)

Employees, contractors, departments, positions, contracts, attendance, compensation and hourly cost rates feeding project costs, payroll cost postings, assets, suppliers, purchase orders, depreciation.

**Exit:** project profitability includes real people costs; payroll data hidden from every role without `hr.payroll` (tested).

## Phase 7: Automation & integrations (≈ 4–5 weeks)

Workflow engine (triggers, conditions, actions, schedules, execution log), notification centre, e-mail/SMS/WhatsApp adapters, AR/EN templates, outbound webhook management UI with replay, provider connections (payments, e-signature, e-mail, storage) with health, central logging and alerting.

**Exit:** each event in master prompt §12 can trigger a workflow; a failed delivery goes to dead-letter and can be replayed by an admin with audit.

## Phase 8: Analytics & optimisation (≈ 4 weeks)

Full executive dashboard (all FR-DASH figures with filters), profitability dashboards across all dimensions, forecasting, advanced reports and exports, dark mode, performance tuning (read models/materialised views), load test against NFR-7.

**Exit:** dashboard figures reconcile with the ledger for a closed month; p95 targets met.

## Expansion: UAE, USA (after Phase 4, when the founder decides)

Configuration only: legal entity, tax registrations, jurisdictions and rates (US by state/locality with nexus), invoice sequences and templates, payment providers, locales (`ar-AE`, `en-AE`, `en-US`), then the activation checklist (FR-ORG-5). No code change should be needed; any need for one is treated as a defect in the foundation.

## Summary

| Phase | Weeks (est.) | Cumulative |
|---|---|---|
| 1 Foundation | 5–6 | 6 |
| 2 Business operations | 6 | 12 |
| 3 SaaS & Academy | 5 | 17 |
| 4 Finance & tax | 7–8 | 25 |
| 5 Affiliates | 5 | 30 |
| 6 People & operations | 4 | 34 |
| 7 Automation & integrations | 4–5 | 39 |
| 8 Analytics | 4 | 43 |
