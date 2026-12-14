"""Every page of the Vintidia platform, in one list. Run: python3 -B pages.py -> PAGES.md and page-map.html
Line: name | address | what it is for | stage"""
import html
from pathlib import Path
STAGE = {'now': ('Working', 'Works today'), 'design': ('Designed', 'On the website preview, not public yet'), 'pilot': ('First 3 shops', 'Needed before the first shops start'),
         'v1': ('Version 1', 'Completes the shop system for 10 shops'), 'launch': ('Public launch', 'Needed before anyone can sign up and pay alone'), 'growth': ('Growth', 'Built when customer numbers are reached')}
AREAS = [
('Shared business pages', 'Products, sales, stock, customers, invoices and reports. Shops use them first; other industries use the parts they need.', {
 'Till': '''
Open shift | /pos/shift/open | Choose the till and enter the starting cash | pilot
Till sign-in | /pos/pin | Cashier enters a PIN; also works without internet | pilot
Selling screen | /pos | Scan, search, favourites, quantity, discount | pilot
Payment | on the till | Cash, card, wallet or several together; change to give back | pilot
Sales on hold | on the till | Keep a sale and bring it back | pilot
Return | /pos/return | Find the receipt, choose the items, give a reason | pilot
Cash in or out | on the till | Add or take out cash, with a reason | pilot
Close shift | /pos/shift/close | Count the cash, then see the difference | pilot
Waiting sales | on the till | Sales not sent yet and the connection status | pilot''',
 'Sales': '''
All sales | /sales | Every receipt, with search and filters | pilot
One sale | /sales/… | Items, payments, returns, print again | pilot
Shifts | /shifts | All shifts and their cash differences | pilot
One shift | /shifts/… | Full shift report | pilot''',
 'Products': '''
All products | /products | List, search, active or inactive | pilot
New or edit product | /products/… | Names, price, cost, barcodes, photo, VAT | pilot
Categories | /products/categories | Order and colours for the till | pilot
Import products | /products/import | Excel file, check errors, save | pilot
Print labels | /products/labels | Barcode and price labels | pilot''',
 'Stock': '''
Stock now | /stock | Quantity and value by branch | pilot
Product movements | /stock/… | Every change of one product | pilot
Deliveries | /stock/receive | Goods received from suppliers | pilot
Receive goods | /stock/receive/new | Supplier, quantities and cost | pilot
Suppliers | /stock/suppliers | List, and one page for each supplier | pilot
Stock corrections | /stock/adjust | Damaged, lost or corrected items | pilot
Stock counts | /stock/counts | Start a count and see old counts | pilot
One count | /stock/counts/… | Enter quantities, check differences, approve | pilot
Move between branches | /stock/transfers | Send and receive goods | pilot
Low stock | /stock/low | What to order | pilot''',
 'Customers': '''
All customers | /customers | List and search by name or mobile | v1
One customer | /customers/… | Details, purchases, balance and statement | v1
Receive a payment | /customers/…/pay | Payment for sales on account | v1
Late balances | /customers/late | Who owes money and since when | v1''',
 'Invoices': '''
All invoices | /invoices | Paid, part paid, unpaid and late | v1
New invoice | /invoices/new | From a sale or directly | v1
One invoice | /invoices/… | PDF, payments, credit note | v1''',
 'Reports': '''
Today | /reports | Sales, payments, returns and average receipt | pilot
Sales by period | /reports/sales | By day, branch, till or cashier | v1
Profit | /reports/profit | By product and category, for permitted people | v1
Best and slow products | /reports/products | By quantity and value | v1
Stock value | /reports/stock | By branch and category | v1
VAT | /reports/vat | Sales and VAT by rate | v1''',
 'Shop settings': '''
Company details | /settings/company | Names, logo, tax number, receipt text | pilot
Branches | /settings/branches | Branches and their staff | pilot
Tills and printers | /settings/tills | Register a till and print a test receipt | pilot
Payment types and VAT | /settings/sales | Discount limits, payment types, VAT | pilot
E-receipt connection | /settings/e-receipt | Link to the tax authority and sending status | launch''',
}),
('Industry pages', 'What each kind of business needs on top of the shared pages. The order is decided by real demand.', {
 'Cafés and restaurants': '''
Menu | /menu | Dishes, extras and daily items | growth
Tables | /tables | Free, open and paid tables | growth
Kitchen screen | /kitchen | Orders to prepare | growth''',
 'Bookings (clinics, sports, services)': '''
Calendar | /bookings | Day and week, by person or place | growth
New or edit booking | /bookings/… | Customer, service and time | growth
Services and working hours | /bookings/settings | Length, price and days off | growth
Online booking page | /book | Customers book for themselves | growth''',
 'Clinics': '''
Waiting room | /clinic/today | Who is here and who is next | growth
Patient file | /clinic/patients/… | Visits, notes and files, for doctors only | growth
Visit | /clinic/visits/… | Notes, prescription and bill | growth''',
 'Academies and sports': '''
Courses and groups | /courses | Trainer, times and places left | growth
One group | /courses/… | Students, lessons and progress | growth
Attendance | /courses/…/attendance | Present or absent, for each lesson | growth
Memberships | /memberships | Plans, renewals and who has expired | growth
Member check-in | /memberships/check-in | Scan a card at the door | growth''',
 'Agencies and professional services': '''
Projects | /projects | List, and one page for each project | now
Tasks | /projects/…/tasks | Who does what, and by when | growth
Time spent | /time | Hours by person and project | growth
Offers | /offers | Write, send and follow up | growth
Support tickets | /tickets | Requests, owner and status | growth''',
 'Real estate and rentals': '''
Units | /units | Free, rented or sold, with photos | growth
One unit | /units/… | Owner, contract, payments and repairs | growth
Interested people | /leads | Requests and viewings | growth
Rent due | /rent | Paid, due and late | growth''',
 'Repair centres': '''
Repairs | /repairs | Board by status | growth
New repair | /repairs/new | Device, problem, price and receipt | growth
One repair | /repairs/… | Parts, work, history and delivery | growth
Repair status | /repair-status | The customer checks with a number | growth''',
 'Car rental': '''
Cars | /cars | Free, out or in service | growth
Rental | /cars/rentals/… | Contract, deposit and dates | growth
Hand over and return | /cars/rentals/…/check | Distance, fuel and damage photos | growth''',
 'For several industries': '''
Contracts | /contracts | Templates, signatures and renewal dates | growth
AI assistant | /assistant | Prepares work for a person to approve | growth''',
}),
('Core pages', 'The same in every system, for every industry.', {
 'Account and access': '''
Sign in | /login | E-mail and password | now
My account | /account | Name, language and password | now
Two-step sign-in | /account/security | Code from an authenticator app | v1
Forgotten password | /password | Reset link by e-mail | launch''',
 'Daily use': '''
Dashboard | / | Each person’s own cards | now
Search | /search | Results from every plugin | now
First steps | on the dashboard | Company, products, first sale | pilot''',
 'Administration': '''
Users | /users | List, and add or edit a person | now
Roles and permissions | /roles | List, and edit a role | now
Activity log | /activity | Who did what and when | now
Languages | /languages | Choose and translate languages | now
Plugins | /modules | Install, switch off, update and upload | now
Connections and API keys | /connections | Other systems that plugins work with | now
One connection | /connections/… | Sign-in details, webhook, test and log | now
New API key | /api-keys/new | Access for another system | now
Developer | /developer | Test plugins while writing them; only in Developer mode | now
General settings | /settings | System name and website | now
Backups | /settings/backups | Last backup and its result | pilot''',
 'Messages to the user': '''
No permission, not found, error | – | Clear text and a way back | pilot''',
}),
('Website', 'Public pages in English and Arabic: vintidia.com.', {
 'Main pages': '''
Home | / | What Vintidia is | design
Marketplace | /marketplace/ | All plugins, with filters | design
Plugin details | /marketplace/…/ | Screens, price and industries of one plugin | launch
Industries | /industries/ | All industries | design
One page per industry | /industries/…/ | Its full system, with a demo; shops first | launch
Membership and prices | /membership/ | Plans; prices to add after your approval | design
About Vintidia | /about/ | The company | design
Contact | /contact/ | Message, phone and address | launch
Help centre | /help/ | Short guides in Arabic and English | launch''',
 'Sign-up and login': '''
Sign up | /signup/ | Steps to create a project | design
Log in | /login/ | Customer login | design''',
 'Legal': '''
Terms of service | /terms/ | Text from your lawyer | launch
Privacy | /privacy/ | Text from your lawyer | launch
Refunds and cancellation | /refunds/ | Text from your lawyer | launch''',
 'Academy': '''
Academy | /academy/ | Two courses | design
Academy login and register | /academy/login/ | Two pages | design
Customer course | /academy/use/ | 10 lessons | design
Developer course | /academy/build/ | 10 lessons | design
Shop course | /academy/shop/ | Lessons for shop staff | v1
Certificate check | /academy/certificate/ | Confirm a certificate number | growth''',
 'Developers': '''
Developers area | /developers/ | Guide, for registered developers | design
Developer login and register | /developers/login/ | Two pages | design''',
}),
('Customer account', 'Where a customer manages the subscription, separate from daily shop work.', {
 'Account': '''
Overview | /account/ | Shops, plan and next payment | launch
My projects | /account/projects/ | All projects of the customer, each with its own membership | launch
New project | /account/projects/new/ | Name, industry, address and plan | launch
One project | /account/projects/…/ | Its membership, add-ons, payments and open button | launch
Choose a plan | /account/plan/ | Compare, upgrade or downgrade | launch
Add-ons | /account/add-ons/ | Buy or cancel a plugin | launch
Pay | provider’s page | Card or other method; no card data on our server | launch
Payment result | /account/payment/ | Paid, waiting or failed | launch
Payments and invoices | /account/invoices/ | History and PDF | launch
Company and contact details | /account/company/ | Used on your invoices | launch
Support | /account/support/ | Requests and replies | launch
Cancel and export | /account/cancel/ | Download data, then close | launch''',
}),
('Vintidia Center', 'For your own team: os.vintidia.com.', {
 'Working today': '''
Dashboard | / | Overview of projects and activity | now
Projects | /projects | Your sites and products | now
Countries | /countries | Currency, tax and payment methods | now
Users and roles | /users, /roles | Your team and its access | now
Activity log | /activity | Who did what | now
Settings | /settings | System name and website | now''',
 'To run the subscriptions': '''
Customers | /customers | All customers, and one page for each | launch
Customer systems | /systems | Status, version and last activity | launch
Subscriptions | /subscriptions | Trials, active, late and cancelled | launch
Plans and prices | /plans | Prices, limits and included plugins | launch
Plugin catalogue | /catalogue | Texts, pictures and prices | launch
Invoices | /invoices | Your invoices to customers | launch
Payments and refunds | /payments | Received, failed and returned | launch
Support requests | /tickets | List, and one page for each | launch
Monthly numbers | /reports | The seven numbers of the business model | launch''',
 'To grow': '''
Partners | /partners | Applications, approval and results | growth
Commissions and payouts | /commissions | Amounts owed and paid | growth
Developers | /developers | Applications and accounts | growth
Plugin review | /reviews | Check, approve or stop a plugin | growth
Developer payouts | /payouts | Amounts owed and paid | growth
Service projects | /service-projects | Custom work, milestones and payments | growth
Finance | /finance | Income, costs, debts and tax | growth''',
}),
('Partner portal', 'For affiliates, resellers and agencies: partners.vintidia.com. Opens at 100 paying customers.', {
 'Partner': '''
About the programme | / | How it works and what it pays | growth
Apply | /apply | Request and agreement | growth
Log in | /login | Partner login | growth
Dashboard | /dashboard | Visits, customers and income | growth
My links | /links | Personal links and codes | growth
My customers | /customers | Referred customers, with private details hidden | growth
Commissions | /commissions | Waiting, approved and paid | growth
Payout requests | /payouts | Ask for payment and see history | growth
Sales material | /material | Pictures and texts to use | growth
Reseller orders | /orders | Create and manage customers as a reseller | growth
Profile and bank details | /profile | Contact, tax and payment details | growth''',
}),
('Developer portal', 'For outside developers. Opens at 300 paying customers.', {
 'Developer': '''
Dashboard | /developers/dashboard/ | Plugins, sales and messages | growth
My plugins | /developers/plugins/ | List, and one page for each | growth
Send a plugin or update | /developers/submit/ | Upload and automatic checks | growth
Review status | /developers/reviews/ | Comments from your team | growth
Sales and payouts | /developers/sales/ | The developer’s share | growth
Test system | /developers/sandbox/ | Try a plugin safely | growth
API keys | /developers/keys/ | Limited access for outside plugins | growth
Profile and agreement | /developers/profile/ | Details and signed terms | growth''',
}),
]
data = [(a, d, [(g, [tuple(x.strip() for x in l.split(' | ')) for l in t.strip().split('\n')]) for g, t in gs.items()]) for a, d, gs in AREAS]
rows = [(a, r) for a, _, gs in data for _, rs in gs for r in rs]
assert all(len(r) == 4 and r[3] in STAGE for _, r in rows), [r for _, r in rows if len(r) != 4 or r[3] not in STAGE]
N = {k: sum(r[3] == k for _, r in rows) for k in STAGE}; total = len(rows)
here = Path(__file__).parent
INTRO = 'Similar pages are one line: “New or edit product” is one page design, and a course with its lessons is one line. Addresses are proposals unless the page works today.'
md = [f'# Vintidia: all pages', '', f'Made by `pages.py`; change the list there, not here. {total} pages. {INTRO}', '', '| Stage | Meaning | Pages |', '|---|---|---|'] + [f'| {v[0]} | {v[1]} | {N[k]} |' for k, v in STAGE.items()]
for a, d, gs in data:
    md += ['', f'## {a}', '', d]
    for g, rs in gs: md += ['', f'### {g}', '', '| Page | Address | For | Stage |', '|---|---|---|---|'] + [f'| {r[0]} | `{r[1]}` | {r[2]} | {STAGE[r[3]][0]} |' for r in rs]
(here / 'PAGES.md').write_text('\n'.join(md) + '\n')

e = html.escape
cnt = lambda gs: sum(len(rs) for _, rs in gs)
bars = ''.join(f'<li><a href="#a{i}"><b>{e(a)}</b><span>{cnt(gs)}</span><i>' + ''.join(f'<u class="{k}" style="flex:{n}"></u>' for k in STAGE if (n := sum(r[3] == k for _, rs in gs for r in rs))) + f'<u class="sp" style="flex:{max(cnt(g) for _, _, g in data) - cnt(gs)}"></u></i></a></li>' for i, (a, _, gs) in enumerate(data))
btn = f'<button type="button" data-s="" aria-pressed="true">All <b>{total}</b></button>' + ''.join(f'<button type="button" data-s="{k}" aria-pressed="false" title="{e(v[1])}"><i class="{k}"></i>{v[0]} <b>{N[k]}</b></button>' for k, v in STAGE.items())
body = ''.join(f'<section id="a{i}"><div class="hd"><h2>{e(a)}</h2><p>{e(d)}</p></div><div class="gs">' + ''.join(f'<div class="g"><h3>{e(g)}</h3><ul>' + ''.join(f'<li data-s="{r[3]}"><i class="{r[3]}"></i><div><b>{e(r[0])}</b><p>{e(r[2])}</p></div><span>{STAGE[r[3]][0]}</span></li>' for r in rs) + '</ul></div>' for g, rs in gs) + '</div></section>' for i, (a, d, gs) in enumerate(data))
(here / 'page-map.html').write_text(f'''<title>Vintidia page map</title>
<meta name="claude:search" content="A list of every page the Vintidia business software platform needs: shared business pages, industry pages, core pages, website, customer account, team center, partner and developer portals. A reader filters pages by the stage when each is built. White and royal blue reference list, also called a sitemap or screen list.">
<meta name="claude:viewport-fit-sides" content="cover">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600&display=swap">
<style>
/* VOICE work reference
   IDEA an index of the whole platform, coloured by when each page is built
   PICTURE one bar per area, at true relative length, split by stage
   COLOUR royal blue field, white ground; green for working, blues for coming
   TYPE Plus Jakarta Sans, the Vintidia brand face
   LAYOUT title left and bars right; filter; areas below. Phone stacks */
:root{{color-scheme:light dark;--bg:light-dark(#fff,#0b1430);--ink:light-dark(#0b225f,#eaf0ff);--text:light-dark(#4b5978,#b9c6e6);--line:light-dark(#dde5f3,#26355f);--tint:light-dark(#f1f5fd,#121e42);--now:#10a37f;--design:#8fe0d0;--pilot:#1747c2;--v1:#4ea8ff;--launch:#f2b33d;--growth:#b4c0d6}}
:root[data-theme=light]{{color-scheme:light}}
:root[data-theme=dark]{{color-scheme:dark}}
*{{box-sizing:border-box;min-width:0}}
html{{scroll-padding-top:90px}}
body{{background:var(--bg);color:var(--text);font:16px/1.55 "Plus Jakarta Sans",system-ui,sans-serif;overflow-x:clip}}
.band{{padding-left:max(5vw,16px,env(safe-area-inset-left,0px));padding-right:max(5vw,16px,env(safe-area-inset-right,0px))}}
.in{{max-width:1180px;margin-inline:auto}}
h1,h2,h3,p,ul{{margin:0;padding:0}}
ul{{list-style:none}}
h1,h2,h3,li b{{color:var(--ink);font-weight:600}}
.top{{background:#0f2e80;color:#d5e2ff;margin-top:calc(-1*env(safe-area-inset-top,0px));padding-top:calc(env(safe-area-inset-top,0px) + 40px);padding-bottom:36px}}
.top .in{{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:32px 64px;align-items:center}}
.top h1{{color:#fff;font-size:clamp(32px,4vw,46px);line-height:1.1;letter-spacing:-.02em}}
.top p{{margin-top:14px;font-size:17px}}
.top small{{display:block;margin-top:12px;font-size:14px}}
.bars a{{display:grid;grid-template-columns:11.5em 2em minmax(0,1fr);gap:12px;align-items:center;color:inherit;text-decoration:none;min-height:36px;font-size:15px}}
.bars b{{color:#fff;font-weight:500}}
.bars span{{text-align:right;font-variant-numeric:tabular-nums}}
.bars i{{display:flex;height:18px;gap:2px}}
.bars a:hover b{{text-decoration:underline}}
.now{{background:var(--now)}}
.design{{background:var(--design)}}
.pilot{{background:var(--pilot)}}
.top .pilot{{background:#5b8bff}}
.v1{{background:var(--v1)}}
.top .v1{{background:#a9d4ff}}
.launch{{background:var(--launch)}}
.growth{{background:var(--growth)}}
.f{{position:sticky;top:env(safe-area-inset-top,0px);z-index:2;background:var(--bg);border-bottom:1px solid var(--line);padding-block:10px}}
.f .in{{display:flex;gap:8px;overflow-x:auto}}
.f button{{flex:none;display:flex;align-items:center;gap:8px;min-height:44px;padding:0 14px;border:1px solid var(--line);border-radius:99px;background:none;color:var(--text);font:inherit;font-size:15px;cursor:pointer}}
.f button i,li>i{{width:11px;height:11px;border-radius:50%;flex:none}}
.f button b{{font-weight:600;color:var(--ink)}}
.f [aria-pressed=true]{{background:#1747c2;border-color:#1747c2;color:#fff}}
.f [aria-pressed=true] b{{color:#fff}}
button:focus-visible,a:focus-visible{{outline:2px solid #4ea8ff;outline-offset:2px}}
section{{padding-block:40px;border-bottom:1px solid var(--line)}}
.hd h2{{font-size:28px;line-height:1.2;letter-spacing:-.02em}}
.hd p{{margin-top:6px;max-width:70ch}}
.gs{{columns:2;column-gap:56px;margin-top:8px}}
.g{{padding-top:22px;break-inside:avoid}}
h3{{font-size:17px;padding-bottom:8px;border-bottom:2px solid var(--ink)}}
.g li{{display:grid;grid-template-columns:11px minmax(0,1fr) auto;gap:12px;padding:9px 0;border-bottom:1px solid var(--line);align-items:baseline}}
.g li p{{font-size:14.5px;line-height:1.45}}
.g li>span{{font-size:13px;white-space:nowrap}}
@media(max-width:820px){{.top .in{{grid-template-columns:minmax(0,1fr)}}.gs{{columns:1}}.bars a{{grid-template-columns:10.5em 1.8em minmax(0,1fr)}}}}
@media print{{.f{{display:none}}*{{print-color-adjust:exact;-webkit-print-color-adjust:exact}}}}
</style>
<header class="top band"><div class="in"><div><h1>All {total} pages of the Vintidia platform</h1><p>{N["now"] + N["design"]} already work or are designed. {N["pilot"]} more are needed before the first three shops can start.</p><small>{INTRO}</small></div><ul class="bars">{bars}</ul></div></header>
<nav class="f band" aria-label="Filter by stage"><div class="in">{btn}</div></nav>
<main class="band"><div class="in">{body}</div></main>
<script>{{const b=[...document.querySelectorAll('.f button')];b.forEach(x=>x.onclick=()=>{{b.forEach(y=>y.setAttribute('aria-pressed',y===x));const s=x.dataset.s;document.querySelectorAll('.g li').forEach(l=>l.hidden=!!s&&l.dataset.s!==s);document.querySelectorAll('.g').forEach(g=>g.hidden=!g.querySelector('li:not([hidden])'));document.querySelectorAll('section').forEach(g=>g.hidden=!g.querySelector('li:not([hidden])'))}})}}</script>
''')
print(total, N, {a: cnt(g) for a, _, g in data})
