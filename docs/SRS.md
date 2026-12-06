# Vintidia OS: Software Requirements Specification

Version 0.1, 6 December 2026. Draft for review.

Requirement IDs: `FR-<module>-<n>` functional, `NFR-<n>` non-functional. Priority: **M** must (in its phase), **S** should, **C** could. Phase numbers refer to [ROADMAP.md](ROADMAP.md).

## 1. Purpose and scope

Vintidia OS is the single place where Vintidia staff run customers, sales, contracts, projects, SaaS subscriptions, academy, support, affiliates, finance, tax, people, assets and automation for four divisions:

| Business unit | Code | Revenue models | Affiliate model |
|---|---|---|---|
| vintidia.com: Custom Development | `DEV` | Fixed price, hourly, milestones, maintenance contracts, custom agreements | Fixed or % per eligible collected payment |
| vintidia.me: SaaS | `SAAS` | Monthly, annual, usage-based, per-country prices, several plans | Recurring on each eligible successful payment; stops when ineligible; reversed on refund/chargeback |
| vintidia.academy: Education | `ACA` | Memberships (monthly, annual), single courses, training programs | Recurring on memberships; fixed or % on courses |
| vintidia.digital: Digital marketing | `DIG` | Fixed price, monthly retainers, campaign pricing | Fixed or % per eligible collected payment |

Out of scope until decided: building the SaaS products themselves (O9), hosting academy video (O10), payroll calculation under Egyptian labour/tax law (the system records payroll **costs**; payroll is calculated outside or by a later certified integration).

## 2. Users

| Role (default) | Main needs |
|---|---|
| Super Admin | Everything, including configuration and permissions |
| CEO / Director | Executive dashboard, all reports, approvals |
| Finance Manager / Accountant | Invoices, payments, ledger, tax, payouts, reconciliation |
| Sales Manager | Leads, pipeline, quotations, price lists |
| Project Manager / Development Manager / Digital Marketing Manager | Projects, tasks, milestones, time, profitability of own unit |
| SaaS Manager | Catalogue, plans, subscriptions, tenants |
| Academy Manager | Courses, students, memberships, instructors |
| Support Manager | Tickets, SLA, knowledge base |
| Affiliate Manager | Affiliates, programs, rules, fraud review (payout approval needs Finance) |
| HR Manager | People, contracts, attendance, compensation |
| Employee / External Contractor | Own tasks, time entries, tickets assigned |
| Affiliate (partner portal) | Links, clicks, referrals, commissions, wallet, payout requests |
| Platform (API client) | Push customers, orders, payments, usage; receive events |

## 3. Functional requirements

### 3.0 Organisation & configuration (Phase 1)

| ID | Requirement | P |
|---|---|---|
| FR-ORG-1 | Manage countries with currency, timezone, locales, active flag and feature flags; EG active, AE and US present but inactive | M |
| FR-ORG-2 | Manage legal entities (name AR/EN, country, registration numbers, functional currency, timezone, address, logo, bank accounts) | M |
| FR-ORG-3 | Manage business units (DEV, SAAS, ACA, DIG) and platforms (domains) linked to them | M |
| FR-ORG-4 | Manage currencies and exchange rates (source, timestamp, rate); rates never overwritten | M |
| FR-ORG-5 | Activating a country requires a checklist (legal entity, tax registration, invoice sequence, payment provider, approved templates) and a Super Admin approval, audited | M |

### 3.1 Executive dashboard (Module 1; Phase 1 shell, figures added per phase, full in Phase 8)

| ID | Requirement | P |
|---|---|---|
| FR-DASH-1 | Show: total revenue, MRR, ARR, expenses, gross profit, net profit, cash flow, outstanding receivables, active subscriptions, active memberships, active/new customers, active/completed projects, open tickets, affiliate commissions, pending payouts | M |
| FR-DASH-2 | Break down revenue by business unit, country, product, service, currency | M |
| FR-DASH-3 | Filters: date range, country, legal entity, business unit, currency (shown in reporting currency O6 or original) | M |
| FR-DASH-4 | Label cash collected, recognised revenue, accounting profit and cash flow separately (Architecture §4.5) | M |
| FR-DASH-5 | Trend charts with tooltip and table view; export PDF/XLSX/CSV | M |
| FR-DASH-6 | Every figure respects the viewer's scope; a figure the viewer may not see is hidden, not zero | M |

### 3.2 CRM & customers (Module 2; Phase 1 identity, Phase 2 CRM)

| ID | Requirement | P |
|---|---|---|
| FR-CRM-1 | One customer record per person or company, with ID `CUS-…`, type individual/business, company profile, tax ID, status, source, classification, segments | M |
| FR-CRM-2 | Contacts (many per business customer), addresses (billing/shipping, country-aware fields), phones in E.164 | M |
| FR-CRM-3 | Duplicate detection on e-mail, phone, tax ID; merge with audit, never silent | M |
| FR-CRM-4 | Timeline: notes, communications, documents, invoices, payments, tickets, subscriptions, projects across all units the viewer may see | M |
| FR-CRM-5 | Customer lifetime value per unit and total (from ledger revenue) | S |
| FR-CRM-6 | Affiliate attribution shown per program; never one shared attribution | M |
| FR-CRM-7 | Platforms create/update customers via API using the platform's external ID; identity resolution returns the central customer | M |

### 3.3 Sales & quotations (Module 13; Phase 2)

| ID | Requirement | P |
|---|---|---|
| FR-SAL-1 | Leads with source, unit, owner, status (new → contacted → requirements → qualified/lost) | M |
| FR-SAL-2 | Opportunities with pipeline stages per unit, value, probability, expected close date | M |
| FR-SAL-3 | Quotations: bilingual, lines from catalogue or free text, price lists per country/currency, discounts with approval limits, tax preview, validity date, versions, PDF | M |
| FR-SAL-4 | Accepting a quotation creates a draft contract and, when signed, a project or subscription/order | M |
| FR-SAL-5 | Sales reports: pipeline value, win rate, cycle time, by owner/unit | S |

### 3.4 Contracts & documents (Module 5; Phase 2)

| ID | Requirement | P |
|---|---|---|
| FR-CON-1 | Contract types listed in the master prompt §4 Module 5 | M |
| FR-CON-2 | Templates in Arabic and English with merge fields; template versions approved before use | M |
| FR-CON-3 | Contract versions, parties, status (draft → in review → approved → sent → signed → active → expired/terminated) | M |
| FR-CON-4 | Approval workflow with configurable approvers | M |
| FR-CON-5 | Expiry and renewal reminders | M |
| FR-CON-6 | E-signature through a provider chosen per jurisdiction and document type; the signed file and provider evidence stored; no claim of legal validity beyond the provider's | S (Phase 7) |
| FR-CON-7 | Private storage, access by permission, every view/download audited | M |

### 3.5 Projects (Module 6; Phase 2)

| ID | Requirement | P |
|---|---|---|
| FR-PRJ-1 | Client projects for DEV and DIG linked to customer, opportunity, contract, unit, legal entity, currency | M |
| FR-PRJ-2 | Requirements, tasks, subtasks, milestones, deliverables, client approval of milestones | M |
| FR-PRJ-3 | Team members with role and cost rate (from People); time entries with approval | M |
| FR-PRJ-4 | Budget, costs, expenses; profitability = collected/recognised revenue − direct costs − commissions (Module 11 example) | M |
| FR-PRJ-5 | Billing modes: fixed, milestones, hourly (from approved time), retainer | M |
| FR-PRJ-6 | Closure checklist (all invoices paid or written off, deliverables approved) | S |

### 3.6 Support (Module 7; Phase 2)

| ID | Requirement | P |
|---|---|---|
| FR-SUP-1 | Tickets from staff, e-mail, website forms, API; WhatsApp-ready channel field | M |
| FR-SUP-2 | Departments per unit, categories, priorities, assignment rules, internal notes, attachments | M |
| FR-SUP-3 | SLA policies (first response, resolution) with business hours per country; breach alerts and escalation | M |
| FR-SUP-4 | Knowledge base AR/EN; satisfaction survey after close | S |

### 3.7 Catalogue & SaaS subscriptions (Module 3; Phase 3)

| ID | Requirement | P |
|---|---|---|
| FR-SAAS-1 | Products, categories, plans (free, trial, paid), billing intervals, usage meters, add-ons | M |
| FR-SAAS-2 | Prices per plan × country × currency, with tax category and inclusive/exclusive flag, effective dates | M |
| FR-SAAS-3 | Subscriptions linked to customer, product, plan, country, legal entity, currency, tax profile, payment provider, attribution | M |
| FR-SAAS-4 | Lifecycle: trial → active → past_due → suspended → cancelled/expired; upgrades/downgrades with proration rules | M |
| FR-SAAS-5 | Renewal invoicing, failed-payment retries (dunning), coupons and discounts | M |
| FR-SAAS-6 | Tenants: one or more per subscription, status synced to the product platform by events | M |
| FR-SAAS-7 | Analytics: MRR movements (new, expansion, contraction, churn), churn rate, ARPA | S |

### 3.8 Academy (Module 4; Phase 3)

| ID | Requirement | P |
|---|---|---|
| FR-ACA-1 | Students (linked to central customers), instructors (linked to People or contractors), courses, categories, lessons, learning paths | M |
| FR-ACA-2 | Course purchases and membership plans (monthly/annual) with renewals | M |
| FR-ACA-3 | Progress, attendance (live training), completion, quizzes/exams, certificates with verification code | M (delivery scope per O10) |
| FR-ACA-4 | Instructor assignments and compensation rules feeding costs | S |

### 3.9 Billing (Module 9 part; Phase 4)

| ID | Requirement | P |
|---|---|---|
| FR-BIL-1 | Invoices per legal entity with gap-free numbering per series, bilingual PDF, tax breakdown per line, country-specific template | M |
| FR-BIL-2 | Credit notes (never edit an issued invoice), refunds linked to the original payment | M |
| FR-BIL-3 | Payments from providers (webhook), bank transfer and cash, with allocation to invoices; partial payments | M |
| FR-BIL-4 | Provider reconciliation: imported settlement reports matched to payments; differences flagged | M |
| FR-BIL-5 | Receivables ageing; reminders through Automation | M |

### 3.10 Finance & accounting (Module 9; Phase 4)

| ID | Requirement | P |
|---|---|---|
| FR-FIN-1 | Chart of accounts per legal entity (template reviewed by accountant, O4) | M |
| FR-FIN-2 | Automatic journal entries from invoices, payments, refunds, commissions, payouts, expenses, payroll costs, depreciation | M |
| FR-FIN-3 | Manual journal entries with maker-checker approval | M |
| FR-FIN-4 | Posted entries immutable; corrections by reversal | M |
| FR-FIN-5 | Supplier bills, accounts payable, expenses (direct/operating) with dimensions | M |
| FR-FIN-6 | Bank accounts, statement import (CSV/MT940/CAMT where available), reconciliation | M |
| FR-FIN-7 | Revenue recognition schedules per policy O7 | M |
| FR-FIN-8 | Trial balance, P&L, balance sheet, cash flow, per legal entity, with dimension filters | M |
| FR-FIN-9 | Fiscal periods open/close; closed periods refuse postings | M |

### 3.11 Tax (Module 10; Phase 4)

| ID | Requirement | P |
|---|---|---|
| FR-TAX-1 | Jurisdictions (country → state/emirate → county/city), registrations per legal entity, nexus records | M |
| FR-TAX-2 | Tax categories for products/services; customer tax status; exemptions with certificate | M |
| FR-TAX-3 | Rates and rules with effective dates, versions, approver; no rate in code | M |
| FR-TAX-4 | Calculation stores the rule version used on each document line | M |
| FR-TAX-5 | Input/output tax, liabilities per filing period, adjustments, reports | M |
| FR-TAX-6 | Egyptian e-invoicing/e-receipt integration after accountant review | S (O4) |
| FR-TAX-7 | UI states "calculated by configuration, reviewed by …"; never "automatically compliant" | M |

### 3.12 Affiliates (Module 8; Phase 5)

| ID | Requirement | P |
|---|---|---|
| FR-AFF-1 | Registration on partners.vintidia.com, application per program, approval by Affiliate Manager, agreement acceptance | M |
| FR-AFF-2 | Signed tracking links, campaigns, click tracking (hashed IP, user agent, time), conversion funnel | M |
| FR-AFF-3 | Attribution per (customer, program): first-valid by default, window and lock configurable per program; history; admin override with reason | M |
| FR-AFF-4 | Coupon attribution: a coupon owned by an affiliate attributes within its program | M |
| FR-AFF-5 | Commission rules: fixed, percentage, recurring (n payments or unlimited), hybrid, tiers, caps, effective dates, per affiliate/program/product/service/project | M |
| FR-AFF-6 | Commissions only from eligible succeeded payments, server-calculated, one per (payment, affiliate, rule), with rule snapshot | M |
| FR-AFF-7 | States pending → available → reserved → paid; reversals on refund/chargeback | M |
| FR-AFF-8 | Wallet per affiliate and currency; payout requests with minimum, approval (Finance), processing, history; balance cannot go below zero through concurrent requests | M |
| FR-AFF-9 | Fraud rules (self-referral, click flood, abnormal patterns) → flags → hold | M |
| FR-AFF-10 | Partner portal: dashboard, links, referrals (masked customer data), commissions, wallet, payouts, profile/tax/bank details | M |

### 3.13 Profitability & BI (Module 11; Phase 4 basic, Phase 8 full)

| ID | Requirement | P |
|---|---|---|
| FR-BI-1 | Profitability by company, legal entity, unit, project, customer, product, subscription, service, country, affiliate | M |
| FR-BI-2 | Components: revenue, direct costs (developers, contractors, hosting, ads), commissions, operating expenses, tax expenses; gross profit, contribution margin, net profit | M |
| FR-BI-3 | Worked example must reproduce: revenue 5,000; developer 1,500; commission 500; infrastructure 100; other 200 → contribution 2,700 | M |
| FR-BI-4 | Monthly/annual reports, unit comparison, forecasts (Phase 8) | S |

### 3.14 People (Module 12; Phase 6)

| ID | Requirement | P |
|---|---|---|
| FR-HR-1 | Employees and contractors, departments, positions, employment contracts, documents | M |
| FR-HR-2 | Attendance, working hours, leave | S |
| FR-HR-3 | Compensation records and cost rates per hour feeding project costs | M |
| FR-HR-4 | Payroll **cost** records posted to the ledger; payroll data visible only with `hr.payroll` | M |
| FR-HR-5 | Performance reviews | C |

### 3.15 Assets & inventory (Module 14; Phase 6)

| ID | Requirement | P |
|---|---|---|
| FR-AST-1 | Assets (hardware, licences, cloud, hosting), assignment to people, maintenance | M |
| FR-AST-2 | Suppliers, purchase orders → supplier bills | M |
| FR-AST-3 | Depreciation schedules posted to the ledger | S |

### 3.16 Automation & notifications (Module 15; Phase 7, basic notifications Phase 2)

| ID | Requirement | P |
|---|---|---|
| FR-AUT-1 | Workflows: trigger (event or schedule) → conditions → actions (notify, create task, change status, call webhook) | M |
| FR-AUT-2 | Executions log with result and retry | M |
| FR-AUT-3 | In-app notification centre and e-mail; SMS/WhatsApp adapters | M / S |
| FR-AUT-4 | Templates in Arabic and English, chosen by recipient language | M |

### 3.17 Integrations & API (Module 16; Phase 1 base, Phase 7 full)

| ID | Requirement | P |
|---|---|---|
| FR-INT-1 | API clients with scopes, secret rotation, IP allow-list, usage stats | M |
| FR-INT-2 | Webhook endpoints, event subscriptions, delivery history, retries, dead-letter, replay | M |
| FR-INT-3 | Versioned REST `/v1`, OpenAPI document | M |
| FR-INT-4 | Provider connections (payments, e-signature, e-mail, storage) with health status | M |

### 3.18 Users & permissions (Module 17; Phase 1)

| ID | Requirement | P |
|---|---|---|
| FR-USR-1 | Default roles from master prompt §4 Module 17, editable; roles add up | M |
| FR-USR-2 | Grants by module, action, business unit, legal entity, country, data class (finance, payroll, PII) and record policies | M |
| FR-USR-3 | TOTP MFA required for staff; recovery codes | M |
| FR-USR-4 | Login history, active sessions, remote sign-out | M |
| FR-USR-5 | Password policy (length ≥ 12, breached-password check), lockout with backoff | M |
| FR-USR-6 | Audit of every permission change | M |

### 3.19 Reporting & export (Section 13; each phase)

| ID | Requirement | P |
|---|---|---|
| FR-REP-1 | Reports per module as listed in master prompt §13 | M |
| FR-REP-2 | Export PDF, XLSX, CSV in Arabic or English, queued for large sets, download link expiring | M |
| FR-REP-3 | Exports apply the same scope as the screen | M |

## 4. Non-functional requirements

| ID | Requirement |
|---|---|
| NFR-1 | Money never in float; NUMERIC + currency code |
| NFR-2 | Timestamps stored UTC; shown in user timezone; documents in entity timezone |
| NFR-3 | Every inbound webhook and mutating API call idempotent |
| NFR-4 | Financial operations in DB transactions; posted ledger immutable (DB-enforced) |
| NFR-5 | Complete audit log, append-only, retained ≥ 10 years for finance (confirm with accountant) |
| NFR-6 | Availability 99.5 % monthly for os/api; RPO ≤ 24 h (≤ 15 min after WAL archiving in Phase 4), RTO ≤ 4 h |
| NFR-7 | Page server time p95 < 300 ms at 50 concurrent staff; API p95 < 400 ms |
| NFR-8 | Arabic RTL and English LTR on every screen, document, e-mail, export; CI fails on missing translations |
| NFR-9 | WCAG 2.2 AA contrast and keyboard access on admin screens |
| NFR-10 | Responsive: desktop and tablet full, phone usable for approvals and lookups |
| NFR-11 | Light mode (brand kit); dark mode as a second theme (Phase 8) |
| NFR-12 | Test suite runs on a separate test database, never on production data |
| NFR-13 | OWASP ASVS level 2 checklist passed before Phase 4 go-live |

## 5. Acceptance scenarios (end-to-end, from master prompt §15)

These run as automated feature tests from Phase 5 on; each step checks database state, ledger balance and dashboard figures.

1. Customer C buys a SaaS plan via affiliate A (SaaS program) → attribution (C, SaaS) = A.
2. Subscription renews → second payment succeeded.
3. A receives one commission per eligible payment, per rule snapshot; pending until lock period ends.
4. C buys an Academy membership via affiliate B → attribution (C, Academy) = B; (C, SaaS) still A.
5. Both attributions independent; history shows no overwrite.
6. C starts a development project via affiliate D → attribution (C, DEV) = D.
7. Project billed in three milestones; three payments.
8. D receives commission per paid milestone, none at project creation or completion.
9. One milestone refunded → commission reversal entry; ledger balanced; D's available balance reduced.
10. A requests a payout; two parallel requests cannot exceed the available balance.
11. Finance approves; payout recorded in ledger (wallet → bank); state paid.
12. Executive dashboard shows cash collected, recognised revenue, commissions and pending payouts equal to the ledger totals for the period.

## 6. Constraints and assumptions

- Hosting on the current server (Docker, nginx proxy) until load requires more.
- No real tax rates, payment providers, legal names or sample business data are entered by developers; they come from the founder or the accountant.
- External platforms (vintidia.com, .me, .academy, .digital) integrate through the API; their own code is outside this SRS.
