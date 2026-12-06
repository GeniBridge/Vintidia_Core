# Vintidia OS: decisions

Last updated: 6 December 2026.

Only the founder moves a line from "Proposed" or "Open" to "Decided".

## 1. Decided by the founder

| Topic | Decision | Source |
|---|---|---|
| Product | Vintidia OS: one central business operating system for all Vintidia divisions | Master prompt §1 |
| Admin domain | **os.vintidia.com** (replaces `admin.vintidia.com` in the master prompt) | Founder, 6 Dec 2026 |
| Other domains | `api.vintidia.com` (central API), `partners.vintidia.com` (affiliate portal) | Master prompt §1 |
| Divisions | vintidia.com = Custom Development · vintidia.me = SaaS · vintidia.academy = Education & memberships · vintidia.digital = Digital marketing | Master prompt §2 |
| Countries | Egypt first. UAE and USA must be possible through configuration only, and stay switched off until legal and tax review | Master prompt §6 |
| Languages | Arabic and English across the whole system, RTL/LTR, per-user preference | Master prompt §5 |
| Architecture | Modular monolith on Laravel, API-first, events between modules, versioned API | Master prompt §3 |
| Money | NUMERIC, never float; currency code on every amount; immutable posted ledger; reversals, never edits | Master prompt §9 |
| Method | Phased; each phase tested and approved before the next | Master prompt §14 |
| Design | Vintidia brand kit, light version (white, navy #121A2B, green #3DFF8B, Montserrat), professional dashboard style of the current Vintidia Center | Founder, 5–6 Dec 2026 |

## 2. Proposed (needs approval)

| # | Proposal | Why |
|---|---|---|
| P1 | **Build on the live Vintidia Center** (Laravel 13, same repo folder `/srv/vintidia_os`), not a new project | Sign-in, roles and permissions, activity log, languages with RTL, countries with tax/payment/company details and the dashboard design already work and are tested |
| P2 | **Move the database from SQLite to PostgreSQL 16 in Phase 1**, before any financial table exists | Finance needs row locks (`SELECT … FOR UPDATE`), CHECK constraints, partial unique indexes, triggers that block edits to posted ledger lines, and concurrent writers. SQLite cannot do this safely |
| P3 | **Redis 7 + Laravel Horizon** in Phase 1 | Queues for webhooks, events, e-mails, exports |
| P4 | **Admin screens stay server-rendered (Blade + Bootstrap/Tabler), with TypeScript for interactive parts** (tables, charts, forms). The partner portal (`partners.vintidia.com`) is built as a separate small front end on the same API | The admin already works in Arabic RTL and English, and server-side pages keep sessions, permissions and CSRF simple. Every action is also exposed through the versioned API, so a React or Vue front end can replace any screen later without backend changes. If the founder prefers a full Vue + TypeScript SPA now, Phase 1 grows by about 3–4 weeks |
| P5 | The current **"Projects" in the Vintidia Center become "Platforms"** (vintidia.com, vintidia.me, …) linked to a business unit. The word "Project" is freed for client projects (Module 6) | Today "Projects" means the company's own sites; the master prompt uses "project" for client work. Keeping both meanings would confuse users and reports |
| P6 | Locale codes `ar-EG`, `en-EG` for formatting; the UI language stays `ar` / `en` per user | Matches master prompt §5 and keeps the existing per-user setting |
| P7 | S3-compatible private storage (MinIO on the server in Phase 1, AWS S3 or similar later) | Documents and attachments must never be on a public path |
| P8 | Encrypted nightly backups of PostgreSQL and storage, kept off the server, with a monthly restore test | Master prompt §11; today only manual SQLite copies exist |
| P9 | Amount columns `NUMERIC(20,4)` + `CHAR(3)` currency; exchange rates `NUMERIC(20,10)` | Enough for EGP/AED/USD and for rate precision |
| P10 | Account numbering: a Vintidia OS ID per customer (`CUS-000001`), per invoice per legal entity and series (`EG-INV-2027-000001`) | Unique, readable, gap-free per series |

## 3. Open: only the founder can decide

| # | Question | Why it matters |
|---|---|---|
| O1 | **Legal entity in Egypt**: exact legal name in Arabic and English, commercial registration and tax registration numbers. Is it a new company or an existing one? | Every invoice, contract and journal entry must reference it. Nothing will be invented |
| O2 | **Italian**: the current Center also has Italian. Keep it as a third UI language, or remove it and keep Arabic and English only? | Every new text needs a translation per language |
| O3 | **Frontend**: approve P4 (Blade + TypeScript, API-first), or build a Vue/React SPA now? | Changes Phase 1 duration and skills needed |
| O4 | **Accountant**: who reviews the chart of accounts, VAT setup and Egyptian e-invoicing (ETA) before go-live? | The system can store and calculate, but compliance needs a qualified local accountant and the Tax Authority integration |
| O5 | **Payment providers in Egypt** (e.g. card gateway, wallets, bank transfer): which ones does Vintidia have contracts with? | Only real providers will be configured |
| O6 | **Base / reporting currency**: EGP for the Egyptian entity; USD for group reports? | Dashboard totals across currencies need one reporting currency |
| O7 | **Revenue recognition policy** for subscriptions, memberships and milestone projects (recognise over the service period, or on delivery) | Decides how "recognised revenue" differs from "cash collected" on the dashboard |
| O8 | **Affiliate defaults** per program: attribution window (days), first-valid vs last-valid referral, lock period before commission becomes available (e.g. after refund period), minimum payout | Encoded as configuration, but defaults are needed |
| O9 | Is the **SaaS products' own software** (ERP, CRM, POS …) in scope, or only their **commercial management** (catalogue, plans, subscriptions, tenants, billing)? | The master prompt manages SaaS products; building each product is a separate program of work |
| O10 | Is the **Academy LMS** (lessons, quizzes, video) delivered inside Vintidia OS, or on vintidia.academy with Vintidia OS holding students, purchases, memberships and certificates? | Big difference in scope and hosting (video) |
| O11 | MFA method: authenticator app (TOTP) for all staff; passkeys later? | Security baseline for Phase 1 |
| O12 | Relation with **INTELLNIX**: separate companies with separate data, or should Vintidia OS ever manage INTELLNIX too? | Today they are fully separate (different database, container and domain) |
