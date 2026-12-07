# Editions (industries)

An edition is a file that says which plugins an industry gets, with its default roles and wording. The code is the same for every edition.

## File

`src/editions/clinic.json`

```json
{
  "name": "clinic",
  "title": "Clinic",
  "modules": ["crm", "booking", "invoices", "files"],
  "roles": {
    "Doctor": ["crm.view", "booking.view", "booking.edit"],
    "Reception": ["crm.view", "crm.create", "booking.view", "booking.create", "invoices.create"],
    "Accountant": ["invoices.view", "invoices.edit"]
  },
  "wording": { "Customers": "Patients", "Customer": "Patient" },
  "dashboard": ["booking.today", "crm.new", "invoices.unpaid"]
}
```

| Field | Effect |
|---|---|
| `modules` | Installed in order of their `requires` |
| `roles` | Created at install; editable afterwards like any role |
| `wording` | Replaces words in the interface for this installation (all languages need their own entries) |
| `dashboard` | Which tiles appear first |

Install: `new-project.sh … --edition clinic`, or `php artisan edition:install clinic` on an empty installation. After install, plugins can still be added or removed from System → Plugins.

In the self-service SaaS, the customer picks the industry at sign-up; the edition decides the **recommended** plugins and default roles, while the plan decides which are **included** and which are **paid add-ons** (SAAS.md §2–4).

## First editions (proposed)

Plugin names in *italics* do not exist yet.

| Edition | Plugins | Notes |
|---|---|---|
| **Vintidia Center** | Projects, *Countries & Tax* | Today's os.vintidia.com, rebuilt as core + plugins |
| **Agency** (development, marketing) | *CRM*, Projects, *Invoices*, *Tickets*, *Time tracking* | vintidia.com, vintidia.digital |
| **Academy** | *CRM* (students), *Courses*, *Memberships*, *Invoices*, *Certificates* | vintidia.academy |
| **Clinic** | *CRM* (patients), *Booking*, *Invoices* | |
| **Restaurant / café** | *POS*, *Menu*, *Inventory*, *Invoices* | |
| **Retail / store** | *POS*, *Products*, *Inventory*, *Invoices*, *CRM* | |
| **Real estate** | *CRM*, *Properties*, *Contracts*, *Invoices* | |
| **School** | *Students*, *Classes*, *Attendance*, *Invoices* | |

## Shared plugins

Some plugins serve many editions. They are built once and carefully:

| Plugin | Used by |
|---|---|
| CRM | Almost every edition |
| Invoices (with numbering, tax, payments) | Every edition that sells |
| Files | Every edition |
| Tickets | Agency, SaaS |
| Booking | Clinic, salon, academy (live classes) |

Build order follows real demand: a plugin is built when a project needs it, not in advance.
