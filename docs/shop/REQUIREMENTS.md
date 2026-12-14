# Shop system: requirements for version 1

Version 0.1, 14 December 2026. Draft for the founder's approval; nothing in it is built yet.
Business background: `/srv/vintidia/docs/business-model.html`. Plugin rules: [../PLUGINS.md](../PLUGINS.md).

## 1. Summary

**Goal:** ten shops in Egypt run their daily sales on Vintidia and pay for it.

**Version 1 is five plugins on Vintidia Core:** Products, Stock, Point of sale, Customers and Invoices.

**Three promises decide the design:**

1. The shop can always sell, even when the internet stops.
2. The stock figure can be explained: every change has a date, a reason and a person.
3. The cash is checked at the end of each shift, and the difference is shown.

**Time, one developer:** the first three shops after about 12 weeks; all of version 1 after about 17 weeks (section 10).

## 2. Who uses it

| Role | Main work | Sees profit and cost |
|---|---|---|
| Owner | Everything in all branches | Yes |
| Branch manager | Sales, returns, stock and shifts of their branch | Only if the owner allows it |
| Cashier | Sells, opens and closes their own shift | No |
| Stock keeper | Receives goods, counts, moves stock | No |
| Accountant | Reads sales, invoices and reports; exports | Yes |

The roles are installed ready to use and can be changed, like all Core roles.

**First type of shop:** shops that sell ready items with a barcode, for example household goods, stationery, cosmetics and phone accessories. Section 9 lists what other shops need.

## 3. Products

| # | Requirement | Accepted when |
|---|---|---|
| PR-1 | A product has an Arabic name, an optional English name, category, selling price, cost, VAT setting, unit, photo and active/inactive status | It can be sold with only a name and a price |
| PR-2 | Several barcodes per product; a barcode belongs to one product only | A used barcode is refused and shows which product has it |
| PR-3 | Products without a barcode get an internal one, and labels can be printed | A printed label scans at the till |
| PR-4 | Import from Excel: check first, show errors by row, then save | 2,000 products import in under 2 minutes; a file with errors saves nothing until confirmed |
| PR-5 | Price changes are kept with date and person; old sales keep their old price | Changing a price does not change last month's report |
| PR-6 | Search by part of the name, barcode or category. Arabic search treats أ إ آ ا, ة ه and ى ي as the same | "قهوه" finds "قهوة" |
| PR-7 | A product that was sold cannot be deleted, only made inactive | Old receipts still open correctly |

## 4. Stock

| # | Requirement | Accepted when |
|---|---|---|
| ST-1 | Stock is the sum of movements: opening, received, sold, returned, damaged, corrected, moved | The figure always equals the sum of its movements |
| ST-2 | Movements cannot be edited or deleted. A mistake is corrected with a new movement | No screen or request can change an old movement |
| ST-3 | Receive goods: supplier, supplier's invoice number, quantities and cost | Stock rises and the average cost is updated |
| ST-4 | Count: full shop or one category. Sales during the count are taken into account | The differences and their value are shown before approval |
| ST-5 | Move stock between branches: sent, then received | Goods on the way belong to neither branch's selling stock |
| ST-6 | Low-stock list, using a minimum per product | The list can be exported to Excel |
| ST-7 | Selling is allowed below zero and is reported | An offline till is never blocked; the manager sees a list of negative items |

## 5. Point of sale

### 5.1 Selling

| # | Requirement | Accepted when |
|---|---|---|
| PS-1 | Add items by barcode reader, search or favourite buttons | A scanned item appears in under 0.3 seconds with 10,000 products |
| PS-2 | Change quantity, remove a line, put a sale on hold and bring it back | A complete sale is possible with the keyboard only, and with touch only |
| PS-3 | Discount on a line or on the sale, up to a limit per role | Above the limit, a manager's PIN is needed; the log keeps both names |
| PS-4 | Payment by cash, card, wallet, customer account, or several together | Change is calculated; the payments always equal the total |
| PS-5 | Card and wallet payments are made on the shop's own machine. The till only records them | No card number is ever entered or stored |
| PS-6 | Return with the receipt: whole or part, with a reason | No more can be returned than was sold; stock and cash are corrected |
| PS-7 | Return without a receipt only with a manager's PIN | It appears in the day report |
| PS-8 | A finished sale cannot be edited or deleted, only returned | No screen or request can change it |

### 5.2 Receipt and equipment

| # | Requirement | Accepted when |
|---|---|---|
| PS-9 | 80 mm receipt in Arabic: shop details, number, time, cashier, items, VAT if used, payments, and space for a QR code | Arabic letters are joined and readable on paper |
| PS-10 | Prints without a question from the browser, opens the cash drawer, can print again marked "copy" | Receipt starts within 2 seconds on the test printer |
| PS-11 | Pilot equipment: Windows computer with Chrome, USB 80 mm printer, USB barcode reader, cash drawer connected to the printer | Tested with the real equipment before any shop buys it |

### 5.3 Without internet

| # | Requirement | Accepted when |
|---|---|---|
| PS-12 | The till opens and sells without internet: products, prices and receipt work | Internet off for a full day, computer restarted: selling continues |
| PS-13 | Sales wait on the computer and are sent when the internet returns | 500 waiting sales arrive once each, also if the connection breaks while sending |
| PS-14 | Receipt numbers belong to the till (for example `A1-000123`) | Two tills working offline never give the same number |
| PS-15 | The screen always shows online or offline and how many sales are waiting | Closing a shift with waiting sales shows a warning |
| PS-16 | Offline limits: no sale on customer account above the last known limit, and returns only for receipts stored on that till | The screen explains why something is not available |
| PS-17 | Cashiers sign in with a PIN. Offline sign-in works for people who used that till in the last 7 days | A switched-off person is refused at the next connection |

**Known risk:** if the computer is lost or broken while offline, its waiting sales are lost. The till therefore sends as soon as it can and warns after 24 hours without a connection.

### 5.4 Shift and cash

| # | Requirement | Accepted when |
|---|---|---|
| PS-18 | A cashier opens a shift with a starting amount. One open shift per till | No sale is possible without an open shift |
| PS-19 | Cash put in or taken out needs a reason | It appears in the shift report |
| PS-20 | Closing: the cashier enters the counted cash first, then sees the expected amount and the difference | The expected amount is hidden until the count is saved |
| PS-21 | The manager sees all shifts and their differences | Report by day, till and cashier |

## 6. Customers and invoices

| # | Requirement | Accepted when |
|---|---|---|
| CU-1 | Customer: name and mobile; the rest is optional. The same mobile warns about a duplicate | A customer is added at the till in under 15 seconds |
| CU-2 | Sale on account (البيع الآجل): limit per customer, part payments, balance and statement | The balance always equals sales minus payments and returns |
| CU-3 | Export or delete a customer's personal data on request. Sales stay, without the name | The owner can do it without our help |
| IN-1 | Make an invoice from a sale, or directly, for a company or person | Arabic or English PDF with the shop's legal details |
| IN-2 | Invoice numbers follow each other with no gaps. An issued invoice is corrected with a credit note | Two people issuing at the same moment get different, consecutive numbers |
| IN-3 | Paid, part paid and unpaid, with a list of late invoices | The total equals the open customer balances from invoices |

## 7. Reports

| Report | Shows |
|---|---|
| Today | Sales, receipts, average receipt, payments by type, returns, compared with the same day last week |
| Profit | Sales minus cost, by product and category. Only for people allowed to see cost |
| Best and slow products | By quantity and value, for any period |
| Stock value | By branch and category |
| VAT | Sales and VAT by rate, if the shop uses VAT |

Every report can be filtered by branch and date and exported to Excel. Totals in every report must agree with the sales list; a test checks this.

## 8. Rules for the whole system

| Subject | Rule |
|---|---|
| Money | Exact decimals, never floating point. EGP for the pilot. Rounding happens once, per line |
| VAT | Each shop switches it on or off. Prices at the till include VAT. Rates are entered as settings after the shop's accountant confirms them |
| Languages | Arabic first, English, and Italian, because the current Core rule asks for all three. Each person chooses |
| Screens | Till: from 1024 px wide, buttons of 44 px or more. Owner's reports also on a phone |
| Speed | Pages under 1 second with 10,000 products and 200,000 sales |
| Safety | Every page and action checks its permission. Prices, discounts and totals are checked again on the server. A sale made offline keeps its printed price; if it differs from the server's price, the sale is accepted and marked for the manager |
| Backup | Every night, encrypted, outside the server. One restore is tested before the first shop starts |
| Personal data | As little as possible. Before the first real customer is stored, the lawyer confirms the licence and the country of the server |

### Tax authority e-receipt

Version 1 prepares for it, but does not send receipts. The connection is built before launch, or earlier if a pilot shop is already obliged to use it.

From the authority's documentation, the till must keep: a fixed number for each till, a unique code calculated from the receipt, the code of the receipt before it, the item codes and the exact time. The printed receipt carries a QR code. The authority's FAQ currently allows sending within 24 hours, which makes offline selling possible. The exact fields must be checked again when the connection is built. If we call it "ready" to shops, we mean prepared, not connected.

## 9. Not in version 1

| Later | Needed by |
|---|---|
| Sizes and colours | Clothes and shoes |
| Weighed items and scales | Grocers, butchers |
| Expiry dates and batches | Food, pharmacies (pharmacies also have their own legal rules) |
| Serial numbers and warranty | Phones and electronics |
| Menu, tables, kitchen | Cafés and restaurants, the next industry |
| Online shop, loyalty points, instalments, full accounting, salaries | To decide from what pilot shops ask for |

**Rule:** something is added to version 1 only if at least 3 of the 10 pilot shops cannot work without it.

## 10. Build order and time

Working days for one developer, including tests and translations. These are estimates and are checked again after part 1.

| Part | Work | Days |
|---|---|---|
| 1. Foundations in Core | PostgreSQL 3 · company details, currency and time zone 3 · exact money and number series 2 · photos 2 · background jobs and Excel import/export 4 · branches and access by branch 3 · automatic backup 3 | 20 |
| 2. Products | Section 3 | 8 |
| 3. Stock | Section 4 | 8 |
| 4. Point of sale | Selling 5 · offline 6 · receipt and equipment 3 · shifts 3 · returns 2 · PIN and limits 1 | 20 |
| **First three shops** | Roles, installation of a shop with one command, trial day with real equipment | 5 |
| 5. Customers and invoices | Section 6, with sale on account and PDF | 13 |
| 6. Reports and the remaining shops | Section 7, two-step sign-in, short Arabic guide, fixes from the first shops | 12 |
| **Total** | | **86** |

61 days (about 12 weeks) to the first three shops, 86 days (about 17 weeks) in total. The business model assumed 11 to 16 weeks for the pilot build, so the full version is slightly longer, but the first shops start inside that time.

**Two trials in the first week,** because they carry the most risk: print an Arabic receipt and open the drawer from Chrome with a real printer; sell, restart and send sales with the internet off. If a trial fails, we change the design before building on it.

Each part ends with passing tests, your check on dev.vintidia.com and your approval.

## 11. For the developer

### Plugins

| Plugin (`name`) | Requires | Own tables | Tells others |
|---|---|---|---|
| Products (`products`) | – | products, barcodes, categories, prices | `products.product.saved` |
| Stock (`stock`) | products | movements, balances, suppliers, receipts, counts, transfers | `stock.level.low` |
| Point of sale (`pos`) | products | tills, shifts, sales, lines, payments, returns, cash movements | `pos.sale.completed`, `pos.sale.returned`, `pos.shift.closed` |
| Customers (`crm`) | – | customers, account entries | `crm.customer.created` |
| Invoices (`invoices`) | crm | invoices, lines, payments, credit notes, series | `invoices.issued`, `invoices.payment.received` |

- Table names get the plugin name in front (`pos_sales`). No plugin reads another plugin's tables.
- Stock and Customers listen to the sale events. Point of sale works when Stock, Customers or Invoices is off.
- Questions between plugins go through published contracts: `ProductCatalogue`, `StockLevels`, `CustomerAccounts`.
- Branches belong to Core, because every industry needs them.

### Main technical choices

| Choice | Reason |
|---|---|
| PostgreSQL 16, one database per shop | SQLite stores decimals as floating point. The Core documents already ask for PostgreSQL before any money table, and one database per customer also fits the later SaaS |
| The till is a separate page that stays on the computer (service worker + IndexedDB) | The only way for a web page to open and sell offline |
| Each sale gets its UUID on the till; the server stores it as unique | Sending twice can never create two sales |
| Sale, lines and payments are saved in one transaction; events are sent after it, through the queue, and each listener handles an event once | A fault in Stock never loses a sale or counts it twice |
| Balances are kept in a table, updated with the movement, and compared with the movements every night | Fast screens, and errors are found |
| Printing through the Windows printer driver with Chrome's kiosk printing mode | Arabic is drawn by the browser; no extra program in the shop. If the trial fails: a small local print program |
| PINs stored as slow hashes, tied to one registered till, locked after 5 wrong tries | A short PIN is weak alone |

### Tests that must exist

Every requirement above has at least one test with its number in the name. In addition: 500 offline sales with a broken connection; two tills selling the last item; return after a price change; shift totals with mixed payments; invoice numbers under parallel use; totals of every report against the sales list; each role against every page; install, switch off, switch on and uninstall for each plugin.

## 12. Decisions needed before building

| # | Question | Recommendation |
|---|---|---|
| S1 | First type of shop? | Shops with barcoded ready items (section 2) |
| S2 | Pilot equipment? | Windows computer, Chrome, 80 mm USB printer. Tablets later |
| S3 | Sale on account in version 1? | Yes, but after the first three shops start |
| S4 | Is PostgreSQL approved? | Founder, 14 December 2026: yes, later. It must still come before the first money table |
| S5 | Italian in the shop plugins? | Not for the pilot. This needs a change to the Core rule and the upload check; it saves translation work |
| S6 | Who lends or buys the test printer, reader and drawer? | One set for development, needed in the first week |

S1, S3 and section 9 may change after the shop visits ([VISITS.md](VISITS.md)).

## Sources

Tax authority: [receipt FAQ](https://sdk.invoicing.eta.gov.eg/receiptissuancefaq/), [receipt fields v1.2](https://sdk.invoicing.eta.gov.eg/documents/receipt-v1-2/). Read through search results on 14 December 2026, not checked field by field.
