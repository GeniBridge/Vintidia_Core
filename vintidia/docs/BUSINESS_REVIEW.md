# Business model: review and open decisions

14 December 2026. Compares [BUSINESS_MODEL.md](BUSINESS_MODEL.md) with what is built and with the earlier decisions in `/srv/vintidia_core/docs/DECISIONS.md` and `/srv/vintidia_os/docs/DECISIONS.md`.

Only the founder moves a line to "Decided". Nothing here has been decided yet.

My recommended model, which answers B1–B8 with one complete proposal, is in [business-model.html](business-model.html) (PDF: Vintidia-business-model.pdf). It also waits for approval, and where the two differ, it is the newer one.

## 1. Where things stand today

| Part of the model | Today |
|---|---|
| Vintidia Core (users, roles, languages, plugin engine, upload checks) | Working at dev.vintidia.com |
| Business plugins | One: Projects. POS, stock, invoices, customers and bookings are not built |
| Website | New design on the preview; the live page is the holding page |
| Sign-up | Design and checks work; it does not create an account yet |
| Academy | Two courses (customers, developers), free, on the preview |
| Developers area | Guide, login and register pages, on the preview |
| Customer accounts across products, subscriptions, billing, payments | Not built |
| Affiliates, resellers, partner portal, finance | Designed in the Vintidia OS documents, not built |

## 2. What needs fixing in the model

### 2.1 Plugin sales can lose money

The model gives the developer 70–80% and has affiliate levels up to 30%. It does not say whether affiliates earn on third-party plugins. If they do, and the commission is on the full price, this is left for Vintidia from each EGP 100, before payment fees, hosting and support:

| | Affiliate 15% | 20% | 25% | 30% |
|---|---|---|---|---|
| Standard developer (70%) | 15 | 10 | 5 | 0 |
| Certified developer (75%) | 10 | 5 | 0 | −5 |
| Strategic partner (80%) | 5 | 0 | −5 | −10 |

**Recommendation:** no affiliate commission on third-party plugins at launch. If it is added later, calculate it on Vintidia's share, not on the full price.

### 2.2 Two different SaaS commissions

Section 7 says 20% recurring for SaaS; the levels table starts at 15% (Bronze). A new affiliate cannot have both.

**Recommendation:** one rate, 20%, for the first 12 months of each customer, and no levels until real retention is known. Rates can be raised later; the model itself says existing agreements must not be changed retroactively, so a high start cannot be taken back.

### 2.3 The first three months hold too much

Phase 1 asks for production-ready products, customer accounts, billing and onboarding in three months. The Core roadmap estimates, for one developer:

| Work left | Estimate |
|---|---|
| Core steps 3–9 (security, shared services, company profile, backups, editions) | 6–7 weeks |
| SaaS steps 10–14 (separate workspaces, sign-up, plans, billing, team screens) | 8–10 weeks |
| POS, products, stock, invoices, customers | No estimate yet |

The first two rows alone are about 14–17 weeks. The model's own first risk is "too many products at launch".

**Recommendation:** one industry first. The model names retail and restaurants as the Egypt focus. Start with shops: POS, products, stock, invoices and customers. A café needs the same plugins plus a menu and kitchen orders, so it comes second.

### 2.4 Third-party plugins and safety

The model asks for restricted permissions and isolation. Today a plugin runs inside the application with full access, and Core proposal P5 says team-written or reviewed plugins only, no public marketplace. Upload checks and review lower the risk; they do not isolate a plugin.

**Recommendation:** until there is isolation, developers submit code, the team reviews it and only the team publishes it. Later, outside plugins should connect through an API with limited permissions instead of running inside the application.

### 2.5 Academy: developers only, or customers too?

The model says the Academy is only for developers. The Academy built on the preview also has a customer course, "Use Vintidia", because you asked for both.

**Recommendation:** keep both. The customer course is product training, free for customers. The paid part is for developers. Keep the first developer course free, because the marketplace needs developers before it can earn from them.

### 2.6 Smaller points

| Point | Detail |
|---|---|
| VAT | The prices (EGP 499 / 999 / 1,999) do not say whether VAT is included |
| Plan limits | Users, branches and included plugins per plan are not defined, so the plans cannot be sold yet |
| GCC or UAE + USA | The model puts the GCC second; the Vintidia OS decisions name UAE and USA. UAE first fits both |
| Affiliate attribution | The model says "first eligible referral"; Vintidia OS keeps attribution separate per division. Both work together if "first" is counted per division |
| Industries | The model lists nine; the website shows six. Repairs, car rental and professional services are missing from the Industries page |
| Brand line | "One Platform. Every Business. Unlimited Possibilities." is new. The brand kit says "Smart tech for everything" |

## 3. Earlier questions this model answers

| Question | Answer in the model |
|---|---|
| Core O8, trial length | 14 days, for eligible products |
| Core O11, several businesses per customer | Yes: one account, several companies and branches |
| Core O12, first industry | Retail and restaurants |
| Vintidia OS O8, attribution window | 90 days, first referral |

Still not answered: the legal entity, payment providers, accountant, time allowed after a failed payment, and how long data is kept after cancellation.

## 4. Decisions for the founder

| # | Question | Recommendation |
|---|---|---|
| B1 | Which industry is first? | Shops, then cafés and restaurants |
| B2 | Affiliate commission on SaaS? | 20% for 12 months, no levels yet |
| B3 | Affiliate commission on third-party plugins? | None at launch |
| B4 | Who publishes third-party plugins? | Only the Vintidia team, after review |
| B5 | Academy for customers too? | Yes, free; paid courses are for developers |
| B6 | Do the prices include VAT? | Decide with the accountant |
| B7 | The five principles: Vintidia owns the main products, Developers is closed to Vintidia plugins, specialised Academy, affiliates separate from resellers, one central finance system | Approve all five, with B5 for the Academy. They fit the current design |
| B8 | The "One Platform. Every Business. Unlimited Possibilities." line: replace the brand line? | Keep "Smart tech for everything" until decided |

## 5. The three documents that follow

| Document | Can start | Needs first |
|---|---|---|
| Financial model, 3 years | After B1–B3 and B6 | Monthly salaries, hosting and other costs, cash available, sales target, payment provider fees |
| Product and technical requirements | After B1 and B4 | Nothing else. It extends the existing Vintidia OS SRS and Core documents instead of starting a second set |
| Commercial and legal policies | Drafts after B2–B5 | Legal entity details, and a local lawyer to review them before use |

Recommended order: requirements for the first industry, then the financial model, then the policies.

## 6. Before anything is public

- Do not publish the prices, commissions or developer shares until they are approved.
- Keep "Planned" on every plugin that is not built.
