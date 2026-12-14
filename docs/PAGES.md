# Vintidia: all pages

Made by `pages.py`; change the list there, not here. 173 pages. Similar pages are one line: “New or edit product” is one page design, and a course with its lessons is one line. Addresses are proposals unless the page works today.

| Stage | Meaning | Pages |
|---|---|---|
| Working | Works today | 21 |
| Designed | On the website preview, not public yet | 13 |
| First 3 shops | Needed before the first shops start | 36 |
| Version 1 | Completes the shop system for 10 shops | 14 |
| Public launch | Needed before anyone can sign up and pay alone | 30 |
| Growth | Built when customer numbers are reached | 59 |

## Shared business pages

Products, sales, stock, customers, invoices and reports. Shops use them first; other industries use the parts they need.

### Till

| Page | Address | For | Stage |
|---|---|---|---|
| Open shift | `/pos/shift/open` | Choose the till and enter the starting cash | First 3 shops |
| Till sign-in | `/pos/pin` | Cashier enters a PIN; also works without internet | First 3 shops |
| Selling screen | `/pos` | Scan, search, favourites, quantity, discount | First 3 shops |
| Payment | `on the till` | Cash, card, wallet or several together; change to give back | First 3 shops |
| Sales on hold | `on the till` | Keep a sale and bring it back | First 3 shops |
| Return | `/pos/return` | Find the receipt, choose the items, give a reason | First 3 shops |
| Cash in or out | `on the till` | Add or take out cash, with a reason | First 3 shops |
| Close shift | `/pos/shift/close` | Count the cash, then see the difference | First 3 shops |
| Waiting sales | `on the till` | Sales not sent yet and the connection status | First 3 shops |

### Sales

| Page | Address | For | Stage |
|---|---|---|---|
| All sales | `/sales` | Every receipt, with search and filters | First 3 shops |
| One sale | `/sales/…` | Items, payments, returns, print again | First 3 shops |
| Shifts | `/shifts` | All shifts and their cash differences | First 3 shops |
| One shift | `/shifts/…` | Full shift report | First 3 shops |

### Products

| Page | Address | For | Stage |
|---|---|---|---|
| All products | `/products` | List, search, active or inactive | First 3 shops |
| New or edit product | `/products/…` | Names, price, cost, barcodes, photo, VAT | First 3 shops |
| Categories | `/products/categories` | Order and colours for the till | First 3 shops |
| Import products | `/products/import` | Excel file, check errors, save | First 3 shops |
| Print labels | `/products/labels` | Barcode and price labels | First 3 shops |

### Stock

| Page | Address | For | Stage |
|---|---|---|---|
| Stock now | `/stock` | Quantity and value by branch | First 3 shops |
| Product movements | `/stock/…` | Every change of one product | First 3 shops |
| Deliveries | `/stock/receive` | Goods received from suppliers | First 3 shops |
| Receive goods | `/stock/receive/new` | Supplier, quantities and cost | First 3 shops |
| Suppliers | `/stock/suppliers` | List, and one page for each supplier | First 3 shops |
| Stock corrections | `/stock/adjust` | Damaged, lost or corrected items | First 3 shops |
| Stock counts | `/stock/counts` | Start a count and see old counts | First 3 shops |
| One count | `/stock/counts/…` | Enter quantities, check differences, approve | First 3 shops |
| Move between branches | `/stock/transfers` | Send and receive goods | First 3 shops |
| Low stock | `/stock/low` | What to order | First 3 shops |

### Customers

| Page | Address | For | Stage |
|---|---|---|---|
| All customers | `/customers` | List and search by name or mobile | Version 1 |
| One customer | `/customers/…` | Details, purchases, balance and statement | Version 1 |
| Receive a payment | `/customers/…/pay` | Payment for sales on account | Version 1 |
| Late balances | `/customers/late` | Who owes money and since when | Version 1 |

### Invoices

| Page | Address | For | Stage |
|---|---|---|---|
| All invoices | `/invoices` | Paid, part paid, unpaid and late | Version 1 |
| New invoice | `/invoices/new` | From a sale or directly | Version 1 |
| One invoice | `/invoices/…` | PDF, payments, credit note | Version 1 |

### Reports

| Page | Address | For | Stage |
|---|---|---|---|
| Today | `/reports` | Sales, payments, returns and average receipt | First 3 shops |
| Sales by period | `/reports/sales` | By day, branch, till or cashier | Version 1 |
| Profit | `/reports/profit` | By product and category, for permitted people | Version 1 |
| Best and slow products | `/reports/products` | By quantity and value | Version 1 |
| Stock value | `/reports/stock` | By branch and category | Version 1 |
| VAT | `/reports/vat` | Sales and VAT by rate | Version 1 |

### Shop settings

| Page | Address | For | Stage |
|---|---|---|---|
| Company details | `/settings/company` | Names, logo, tax number, receipt text | First 3 shops |
| Branches | `/settings/branches` | Branches and their staff | First 3 shops |
| Tills and printers | `/settings/tills` | Register a till and print a test receipt | First 3 shops |
| Payment types and VAT | `/settings/sales` | Discount limits, payment types, VAT | First 3 shops |
| E-receipt connection | `/settings/e-receipt` | Link to the tax authority and sending status | Public launch |

## Industry pages

What each kind of business needs on top of the shared pages. The order is decided by real demand.

### Cafés and restaurants

| Page | Address | For | Stage |
|---|---|---|---|
| Menu | `/menu` | Dishes, extras and daily items | Growth |
| Tables | `/tables` | Free, open and paid tables | Growth |
| Kitchen screen | `/kitchen` | Orders to prepare | Growth |

### Bookings (clinics, sports, services)

| Page | Address | For | Stage |
|---|---|---|---|
| Calendar | `/bookings` | Day and week, by person or place | Growth |
| New or edit booking | `/bookings/…` | Customer, service and time | Growth |
| Services and working hours | `/bookings/settings` | Length, price and days off | Growth |
| Online booking page | `/book` | Customers book for themselves | Growth |

### Clinics

| Page | Address | For | Stage |
|---|---|---|---|
| Waiting room | `/clinic/today` | Who is here and who is next | Growth |
| Patient file | `/clinic/patients/…` | Visits, notes and files, for doctors only | Growth |
| Visit | `/clinic/visits/…` | Notes, prescription and bill | Growth |

### Academies and sports

| Page | Address | For | Stage |
|---|---|---|---|
| Courses and groups | `/courses` | Trainer, times and places left | Growth |
| One group | `/courses/…` | Students, lessons and progress | Growth |
| Attendance | `/courses/…/attendance` | Present or absent, for each lesson | Growth |
| Memberships | `/memberships` | Plans, renewals and who has expired | Growth |
| Member check-in | `/memberships/check-in` | Scan a card at the door | Growth |

### Agencies and professional services

| Page | Address | For | Stage |
|---|---|---|---|
| Projects | `/projects` | List, and one page for each project | Working |
| Tasks | `/projects/…/tasks` | Who does what, and by when | Growth |
| Time spent | `/time` | Hours by person and project | Growth |
| Offers | `/offers` | Write, send and follow up | Growth |
| Support tickets | `/tickets` | Requests, owner and status | Growth |

### Real estate and rentals

| Page | Address | For | Stage |
|---|---|---|---|
| Units | `/units` | Free, rented or sold, with photos | Growth |
| One unit | `/units/…` | Owner, contract, payments and repairs | Growth |
| Interested people | `/leads` | Requests and viewings | Growth |
| Rent due | `/rent` | Paid, due and late | Growth |

### Repair centres

| Page | Address | For | Stage |
|---|---|---|---|
| Repairs | `/repairs` | Board by status | Growth |
| New repair | `/repairs/new` | Device, problem, price and receipt | Growth |
| One repair | `/repairs/…` | Parts, work, history and delivery | Growth |
| Repair status | `/repair-status` | The customer checks with a number | Growth |

### Car rental

| Page | Address | For | Stage |
|---|---|---|---|
| Cars | `/cars` | Free, out or in service | Growth |
| Rental | `/cars/rentals/…` | Contract, deposit and dates | Growth |
| Hand over and return | `/cars/rentals/…/check` | Distance, fuel and damage photos | Growth |

### For several industries

| Page | Address | For | Stage |
|---|---|---|---|
| Contracts | `/contracts` | Templates, signatures and renewal dates | Growth |
| AI assistant | `/assistant` | Prepares work for a person to approve | Growth |

## Core pages

The same in every system, for every industry.

### Account and access

| Page | Address | For | Stage |
|---|---|---|---|
| Sign in | `/login` | E-mail and password | Working |
| My account | `/account` | Name, language and password | Working |
| Two-step sign-in | `/account/security` | Code from an authenticator app | Version 1 |
| Forgotten password | `/password` | Reset link by e-mail | Public launch |

### Daily use

| Page | Address | For | Stage |
|---|---|---|---|
| Dashboard | `/` | Each person’s own cards | Working |
| Search | `/search` | Results from every plugin | Working |
| First steps | `on the dashboard` | Company, products, first sale | First 3 shops |

### Administration

| Page | Address | For | Stage |
|---|---|---|---|
| Users | `/users` | List, and add or edit a person | Working |
| Roles and permissions | `/roles` | List, and edit a role | Working |
| Activity log | `/activity` | Who did what and when | Working |
| Languages | `/languages` | Choose and translate languages | Working |
| Plugins | `/modules` | Install, switch off, update and upload | Working |
| Connections and API keys | `/connections` | Other systems that plugins work with | Working |
| One connection | `/connections/…` | Sign-in details, webhook, test and log | Working |
| New API key | `/api-keys/new` | Access for another system | Working |
| Developer | `/developer` | Test plugins while writing them; only in Developer mode | Working |
| General settings | `/settings` | System name and website | Working |
| Backups | `/settings/backups` | Last backup and its result | First 3 shops |

### Messages to the user

| Page | Address | For | Stage |
|---|---|---|---|
| No permission, not found, error | `–` | Clear text and a way back | First 3 shops |

## Website

Public pages in English and Arabic: vintidia.com.

### Main pages

| Page | Address | For | Stage |
|---|---|---|---|
| Home | `/` | What Vintidia is | Designed |
| Marketplace | `/marketplace/` | All plugins, with filters | Designed |
| Plugin details | `/marketplace/…/` | Screens, price and industries of one plugin | Public launch |
| Industries | `/industries/` | All industries | Designed |
| One page per industry | `/industries/…/` | Its full system, with a demo; shops first | Public launch |
| Membership and prices | `/membership/` | Plans; prices to add after your approval | Designed |
| About Vintidia | `/about/` | The company | Designed |
| Contact | `/contact/` | Message, phone and address | Public launch |
| Help centre | `/help/` | Short guides in Arabic and English | Public launch |

### Sign-up and login

| Page | Address | For | Stage |
|---|---|---|---|
| Sign up | `/signup/` | Steps to create a project | Designed |
| Log in | `/login/` | Customer login | Designed |

### Legal

| Page | Address | For | Stage |
|---|---|---|---|
| Terms of service | `/terms/` | Text from your lawyer | Public launch |
| Privacy | `/privacy/` | Text from your lawyer | Public launch |
| Refunds and cancellation | `/refunds/` | Text from your lawyer | Public launch |

### Academy

| Page | Address | For | Stage |
|---|---|---|---|
| Academy | `/academy/` | Two courses | Designed |
| Academy login and register | `/academy/login/` | Two pages | Designed |
| Customer course | `/academy/use/` | 10 lessons | Designed |
| Developer course | `/academy/build/` | 10 lessons | Designed |
| Shop course | `/academy/shop/` | Lessons for shop staff | Version 1 |
| Certificate check | `/academy/certificate/` | Confirm a certificate number | Growth |

### Developers

| Page | Address | For | Stage |
|---|---|---|---|
| Developers area | `/developers/` | Guide, for registered developers | Designed |
| Developer login and register | `/developers/login/` | Two pages | Designed |

## Customer account

Where a customer manages the subscription, separate from daily shop work.

### Account

| Page | Address | For | Stage |
|---|---|---|---|
| Overview | `/account/` | Shops, plan and next payment | Public launch |
| My projects | `/account/projects/` | All projects of the customer, each with its own membership | Public launch |
| New project | `/account/projects/new/` | Name, industry, address and plan | Public launch |
| One project | `/account/projects/…/` | Its membership, add-ons, payments and open button | Public launch |
| Choose a plan | `/account/plan/` | Compare, upgrade or downgrade | Public launch |
| Add-ons | `/account/add-ons/` | Buy or cancel a plugin | Public launch |
| Pay | `provider’s page` | Card or other method; no card data on our server | Public launch |
| Payment result | `/account/payment/` | Paid, waiting or failed | Public launch |
| Payments and invoices | `/account/invoices/` | History and PDF | Public launch |
| Company and contact details | `/account/company/` | Used on your invoices | Public launch |
| Support | `/account/support/` | Requests and replies | Public launch |
| Cancel and export | `/account/cancel/` | Download data, then close | Public launch |

## Vintidia Center

For your own team: os.vintidia.com.

### Working today

| Page | Address | For | Stage |
|---|---|---|---|
| Dashboard | `/` | Overview of projects and activity | Working |
| Projects | `/projects` | Your sites and products | Working |
| Countries | `/countries` | Currency, tax and payment methods | Working |
| Users and roles | `/users, /roles` | Your team and its access | Working |
| Activity log | `/activity` | Who did what | Working |
| Settings | `/settings` | System name and website | Working |

### To run the subscriptions

| Page | Address | For | Stage |
|---|---|---|---|
| Customers | `/customers` | All customers, and one page for each | Public launch |
| Customer systems | `/systems` | Status, version and last activity | Public launch |
| Subscriptions | `/subscriptions` | Trials, active, late and cancelled | Public launch |
| Plans and prices | `/plans` | Prices, limits and included plugins | Public launch |
| Plugin catalogue | `/catalogue` | Texts, pictures and prices | Public launch |
| Invoices | `/invoices` | Your invoices to customers | Public launch |
| Payments and refunds | `/payments` | Received, failed and returned | Public launch |
| Support requests | `/tickets` | List, and one page for each | Public launch |
| Monthly numbers | `/reports` | The seven numbers of the business model | Public launch |

### To grow

| Page | Address | For | Stage |
|---|---|---|---|
| Partners | `/partners` | Applications, approval and results | Growth |
| Commissions and payouts | `/commissions` | Amounts owed and paid | Growth |
| Developers | `/developers` | Applications and accounts | Growth |
| Plugin review | `/reviews` | Check, approve or stop a plugin | Growth |
| Developer payouts | `/payouts` | Amounts owed and paid | Growth |
| Service projects | `/service-projects` | Custom work, milestones and payments | Growth |
| Finance | `/finance` | Income, costs, debts and tax | Growth |

## Partner portal

For affiliates, resellers and agencies: partners.vintidia.com. Opens at 100 paying customers.

### Partner

| Page | Address | For | Stage |
|---|---|---|---|
| About the programme | `/` | How it works and what it pays | Growth |
| Apply | `/apply` | Request and agreement | Growth |
| Log in | `/login` | Partner login | Growth |
| Dashboard | `/dashboard` | Visits, customers and income | Growth |
| My links | `/links` | Personal links and codes | Growth |
| My customers | `/customers` | Referred customers, with private details hidden | Growth |
| Commissions | `/commissions` | Waiting, approved and paid | Growth |
| Payout requests | `/payouts` | Ask for payment and see history | Growth |
| Sales material | `/material` | Pictures and texts to use | Growth |
| Reseller orders | `/orders` | Create and manage customers as a reseller | Growth |
| Profile and bank details | `/profile` | Contact, tax and payment details | Growth |

## Developer portal

For outside developers. Opens at 300 paying customers.

### Developer

| Page | Address | For | Stage |
|---|---|---|---|
| Dashboard | `/developers/dashboard/` | Plugins, sales and messages | Growth |
| My plugins | `/developers/plugins/` | List, and one page for each | Growth |
| Send a plugin or update | `/developers/submit/` | Upload and automatic checks | Growth |
| Review status | `/developers/reviews/` | Comments from your team | Growth |
| Sales and payouts | `/developers/sales/` | The developer’s share | Growth |
| Test system | `/developers/sandbox/` | Try a plugin safely | Growth |
| API keys | `/developers/keys/` | Limited access for outside plugins | Growth |
| Profile and agreement | `/developers/profile/` | Details and signed terms | Growth |
