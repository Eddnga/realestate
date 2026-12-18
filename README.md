# RentDesk: Stage 1 (Foundation)

Accounts, roles, multi-tenancy and login for the rental management SaaS.
A complete Laravel 13 app on the same stack as CHED Ops: Livewire 4, Flux 2 and Tailwind 4 (Vite).

## What's in stage 1

- **Full database schema** for V1 (5 migrations): accounts and plans, users with phone login, roles per account,
  properties, units (garbage fee, meter number, QR pay token), tenants, leases, water meter readings,
  invoices, payments, M-Pesa credentials and callbacks, STK requests, maintenance, SMS log, audit log, OTP codes.
- **Multi-tenancy**: every business table has `account_id`. The `BelongsToAccount` trait filters every query to
  the signed-in landlord's account and fills `account_id` on create. A web request with no account sees nothing.
- **Roles per account** (`account_user` table): landlord, caretaker, tenant. One person can hold several
  (e.g. caretaker + tenant) and switch between them. Caretakers only see properties they're assigned to,
  with two switches the landlord controls: *can add tenants*, *can record cash*.
- **Login**: tenants and caretakers by phone + 6-digit SMS code (5 min, 5 tries, rate limited);
  landlords by phone or email + password.
- **Landlord sign-up** with a 14-day trial; read-only mode after expiry (tenants can still pay).
- **Screens**: login, OTP, sign-up, role chooser, landlord overview, caretaker management, caretaker and tenant
  home, platform admin account list.
- **Demo data** matching the clickable prototype, plus feature tests.

## Setup on your PC

Needs PHP 8.3+, Composer and MySQL 8 (or SQLite for a quick try). Laravel 13.

```bash
git clone https://github.com/Eddnga/realestate.git   # or: git pull, if you already have it
cd realestate
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build        # builds the Flux/Tailwind styles (use `npm run dev` while working on screens)
```

Database in `.env`. Quickest is SQLite: leave `DB_CONNECTION=sqlite` and create the file with
`touch database/database.sqlite` (Windows: `type nul > database\database.sqlite`). For MySQL:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=rentdesk
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate --seed     # demo data loads when APP_ENV=local
php artisan storage:link       # so property photos show
php artisan test
php artisan serve              # open http://localhost:8000
```

## Deploying to a server

Same steps on the server, with these differences:

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, MySQL details. Run `key:generate` once only.
- `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`, then `php artisan migrate --force`,
  `php artisan db:seed --force` (plans + admin only; demo data is skipped outside local), `php artisan optimize`.
- Point the web server at the `public/` folder, with HTTPS (Safaricom callbacks require it).
- From stage 3 on: a queue worker (`php artisan queue:work`) and a cron entry every minute for
  `php artisan schedule:run`. Laravel Forge or Ploi set both up for you.
- Each update: `git pull && composer install --no-dev -o && npm ci && npm run build && php artisan migrate --force && php artisan optimize`.

Every push to `main` runs the tests on GitHub (Actions tab).

## Demo logins (APP_ENV=local)

| Who | Phone | How |
| --- | --- | --- |
| Landlord, Jane Muthoni | 0711 000 001 | Password `password` |
| Caretaker, Peter Otieno | 0711 000 002 | SMS code* |
| Tenant, Mary Wanjiku (SUN-A4) | 0722 553 908 | SMS code* |
| Platform admin | 0700 000 000 | Password `change-me-now` (change it!) |

\*No SMS provider yet: codes are written to `storage/logs/laravel.log` and the `message_logs` table.
Africa's Talking gets plugged in at stage 4 by binding a new `SmsSender` in `AppServiceProvider`.

## Where things live

| Path | What |
| --- | --- |
| `app/Models/Concerns/BelongsToAccount.php` | The tenancy scope. Read this first. |
| `app/Support/CurrentAccount.php` | Which account/role this request is acting as; `runAs()` for jobs and callbacks |
| `app/Http/Middleware/SetCurrentAccount.php` | Reads the chosen membership from the session and checks it |
| `app/Http/Middleware/EnsureRole.php` | `->middleware('role:landlord')` |
| `app/Services/OtpService.php` | SMS login codes |
| `app/Support/Phone.php`, `Money.php` | 2547XXXXXXXX phone format; money as integer cents |

## Rules to keep as the code grows

1. Every new business table gets `account_id` and its model uses `BelongsToAccount`.
2. Code with no signed-in user (queued jobs, M-Pesa callbacks, public QR pages) wraps its work in
   `app(CurrentAccount::class)->runAs($account, fn () => ...)`.
3. Platform admin screens that need all accounts use `->withoutGlobalScope('account')` deliberately.
4. Never change `APP_KEY` in production: M-Pesa credentials are encrypted with it.

## Changes from the spec

- Roles use our own `account_user` table instead of spatie/laravel-permission: roles here are per landlord
  account, which that package only handles through its "teams" mode. Fewer moving parts.
- The UI uses Livewire + Flux with the same sidebar layout, colours and dashboard pattern as CHED Ops.
  Menu items for modules not built yet open a "coming in stage N" page (`config/navigation.php`).

## Stage 2 (done): properties, units, tenants

- **Properties**: add/edit with photo, water rate, minimum water charge and the missing-reading rule.
  The short code (e.g. SUN) is fixed once set, because it is part of every Paybill account number.
- **Units**: add one, or many at once with ranges like `A1-A6, B1-B6` or `101-120`; garbage fee and deposit per unit;
  plan unit limits enforced; units with tenant history can't be deleted.
- **Tenants**: move in (creates their phone login, lease, documents, welcome SMS), searchable tenant list,
  tenant page with lease, invoices, payments and documents, move out (final reading, deposit refund, new QR link).
- **Caretakers** see tenants on their properties and can move tenants in only if the landlord allows it.

## Stage 3 (done, without M-Pesa automation): water, invoices, payments

- **Water readings**: one screen per month for caretakers and landlords. Last reading, usage and charge show as you
  type; optional meter photo. Usage more than double the recent average is flagged for the landlord to confirm.
- **Invoices**: created automatically every morning (`rentdesk:invoices`, 06:00) on each tenant's billing day, or with
  "Generate now". Rent + garbage fee + water + recurring charges, deposit on a new tenant's first invoice.
  Missing water reading: the property's rule either holds the invoice until it's recorded, or bills an estimate.
  Add one-off charges, penalties or adjustments; void; send a held invoice without water. Tenants get an SMS.
- **Payments**: landlords record M-Pesa (code typed in, each code once), cash or bank. Money goes to the oldest
  unpaid invoice; anything extra is credit for next month. Caretakers with "Can record cash" record cash that
  waits for landlord approval. Tenants get an SMS receipt.
- **Settings**: business name, Paybill/Till shown to tenants, repair approval limit.

Server cron (needed for the daily invoices): `* * * * * cd /path/to/realestate && php artisan schedule:run >> /dev/null 2>&1`

## Stage 4 (done): maintenance

- Tenants report a problem (type, urgency, details, up to 5 photos) for their own house; caretakers and landlords
  can report for any house they look after. The property's caretaker is assigned and gets an SMS; urgent ones
  also go to the landlord.
- Steps: start work → updates with photos → mark fixed with cost and who pays → tenant confirms or reopens.
  A caretaker's cost above the landlord's limit waits for approval. Damage charged to the tenant goes on their
  invoice (this month's if still open, otherwise next month's). Unanswered fixes close after 3 days
  (`rentdesk:close-repairs`, 07:00). Landlords can reassign. Every step is on a timeline.

## Unit types

Each property has unit types (Bedsitter, 1 Bedroom, 2 Bedroom, Shop...) with rent, garbage fee and deposit.
Rooms are added under a type with labels (A1-A6) and take its prices. Changing a type's prices can apply to
empty rooms, all rooms (current tenants from their next invoice) or only new rooms.

## Stage 5 (done): notices, SMS, reminders, late fees

- **SMS** go through Africa's Talking when `AT_USERNAME` and `AT_API_KEY` are set in `.env` (`AT_ENV=sandbox|live`,
  optional `AT_SENDER_ID`); otherwise they're written to the log. Each landlord account has **SMS credits**
  (1 per 160 characters); with none left, messages are skipped and shown as "Skipped". Login codes don't use credits.
- **Notices**: send to all tenants, one property, or those who owe; `{name}` and `{unit}` fill in per tenant;
  live count of tenants and credits before sending. **All SMS sent** page with status and errors.
- **Reminders** (`rentdesk:reminders`, 08:00): X days before the due date and on chosen days after it, once each.
- **Late fee**: fixed amount or % of the invoice, added once after N days late. Set in Settings.
- Caretakers have an **Unpaid rent** page with a "Send reminder" button.

## Stage 6 (done): reports, statements, receipts, plans, profile

- **Reports**: rent billed vs collected (12 months), arrears by how late, by property (occupancy, owing, repair
  spend), rent roll. **CSV exports** (open in Excel): rent roll, arrears, payments by month.
- **Statements and receipts**: printable pages (Print or save as PDF) for landlords, caretakers and the tenant themselves.
  Tenants have a **Payments & receipts** page.
- **Plan page** for landlords: plan, units used, trial or renewal date, SMS credits.
  `rentdesk:subscriptions` (00:30): ended trial/plan → 7 days grace → read-only (tenants can still pay).
- **Platform admin**: search accounts; record a renewal (plan + months), extend a trial, add SMS credits, change status.
- **Profile**: name, email, set or change password (everyone can still log in by SMS code).

## Scheduled jobs

| Time | Command | What |
| --- | --- | --- |
| 00:30 | `rentdesk:subscriptions` | Trials/plans → grace → read-only |
| 06:00 | `rentdesk:invoices` | Monthly invoices on each billing day |
| 07:00 | `rentdesk:close-repairs` | Close fixed repairs the tenant didn't answer |
| 08:00 | `rentdesk:reminders` | Rent reminders and late fees |

## All add/create actions open in modals

Add property, add units, move in tenant, record payment, add caretaker, report a problem, add an invoice line,
move out. Each form lives once in `resources/views/forms` and is used by both its modal and a fallback page.
`openModal('move-in', {unit_id: 5})` opens a modal pre-filled; a form that fails validation reopens with the errors.

## QR pay codes (done, works without Daraja)

- **Landlord > QR pay codes**: one QR per property (for the gate; asks the house number) and one per house
  (inside the door or on the lease). Print a sticker sheet per property. "New code" retires a sticker that was misused;
  moving a tenant out makes a new house code automatically.
- **Public pay page** (`/pay/u/{token}`, `/pay/p/{token}`, no login, rate limited): house code, amount due with the
  breakdown, and the Paybill steps with copy buttons. Never shows the tenant's name, phone or history.
  Vacant houses and wrong numbers say "couldn't find". Set the Paybill/Till in Settings so it shows.
- QR images are drawn in the browser (qrcode-generator from cdnjs), so no PHP package is needed.

## Logins without SMS, audit log, referrals, analytics (done)

- **Caretaker passwords**: the landlord sets a temporary password when adding a caretaker ("Make one for me" gives an
  easy-to-read one), and can set a new one later. At first login the caretaker must choose their own
  (`must_change_password`). A landlord can only set passwords for logins that belong to their account alone, never for
  someone who also works for or rents from another landlord, or for a platform admin. The login page shows phone/email +
  password first; the SMS code option appears once Africa's Talking keys are set (or locally).
- **Audit log** (Landlord > Audit log, Platform > Audit log): logins and failed logins, password changes, and every add,
  change or removal of properties, units, unit types, tenants, leases, charges, invoices (status), payments, water
  readings, repairs, notices, caretakers and settings, plus platform admin actions. Shows who, when, IP and old → new
  values. Passwords and tokens are never stored, only "(changed)". `App\Support\Audit::record()` for custom events;
  add the `Auditable` trait to log a model.
- **Referral partners** (Platform > Referral partners): add people who sell RentDesk with a rev share % and optional
  earning window (e.g. 20% for 12 months). Each gets a code and a link (`/register?ref=CODE`, remembered for 60 days).
  Recording a subscription payment for a referred landlord creates a pending commission at the rate of that day.
  Pay out (with M-Pesa reference), cancel a commission, pause a partner, or link/unlink an account from its Manage
  modal. Referral details never appear in landlords' logs.
- **Analytics** (Landlord > Analytics): billed vs collected, share of each month's bills paid, what's still unpaid,
  occupancy, move-ins/outs, water use, repair costs; turnover, average stay, days to fix, rent lost to empty units;
  breakdown by property and unit type, top debtors, payment methods, repairs by type; plain-language "what stands out"
  notes. 6/12/24 months, per property, and a table view of every number.
  **Platform analytics** for the admin: MRR, revenue, partner commissions, signups (and through partners), paying
  accounts, trial → paid conversion, churn, units on RentDesk. Charts use Chart.js from cdnjs.
- The seeded admin (`admin@rentdesk.test` / `change-me-now`) must change that password at first login.

## Listings: RentDesk Houses (done)

Empty houses are listed automatically from live data and disappear the moment a tenant moves in.

- **Public** (`/houses`, no login): search by area, type and max rent, sort by newest, cheapest or "near me". The house
  page has a photo gallery, rent, deposit and garbage fee, amenities, a map (OpenStreetMap via Leaflet, no API key),
  a Google Maps "Get directions" button and landmark directions, "Book a viewing" and "Something wrong with this
  listing?". Tenants on notice show "Available from [date]". No tenant details are ever shown. In "approximate"
  mode the exact pin is never sent to the browser.
- **What's public** (`ListingService::publicQuery()`): no active lease, the landlord's switches on for the property
  and unit, not hidden by the admin, approved (if approval is on), area open, account paid or on trial, and someone
  in the account active within the stale window (default 30 days).
- **Landlord > Listings**: status per property, a checklist of what's missing, location and details (area or a new
  estate, map pin with "Use my location", directions, exact/approximate, description, amenities), photos per unit
  type plus property photos, a per-unit switch, and "ask the RentDesk team for a setup visit".
  **Viewing requests** (landlords and caretakers): call or WhatsApp buttons and status; new requests are sent by SMS.
- **Admin > Listings control**: KPIs; every empty house with filters (live, not public and why, not approved,
  quality flags, hidden); hide or unhide a house or a whole property with a reason the landlord sees; approve;
  feature until a date; areas (open or close, add, edit); reports from house hunters (hide listing, resolve,
  dismiss); setup visits (date, who, set-up/shoot/pin done); rules (approval on or off, stale days); and a warning
  for landlords not answering house hunters.
- Photos are stored privately and served by `/house-photos/{id}`, so no `storage:link` is needed.
- **Sample listings**: `php artisan db:seed --class=ListingDemoSeeder` adds 3 demo landlords (logins 0711 000 101/102/103,
  password "password") with 5 properties in Kilimani, Parklands, Rongai, Kahawa Sukari and Syokimau: 14 empty houses,
  3 on notice, photos, pins and a few viewing requests. It also runs with `db:seed` locally. Sample data only.

## Landing page and countries (done)

- `/` is the public home page: hero, live empty houses (with area search and chips), features, how listings work,
  the setup visit, pricing from the plans table, FAQ. Signed-in users get a "Dashboard" button.
- **One codebase, one install per country.** Set `RENTDESK_MARKET=ke` (Kenya) or `zm` (Zambia) in each host's `.env`,
  e.g. `ke.rentdesk…` and `zm.rentdesk…` with their own databases. `config/market.php` holds the currency
  (KES / K), mobile money names and examples; `Money::format()` and the public pages read it.
  Still Kenya-only, to do before a Zambian launch: phone numbers (`Phone` assumes 254…), M-Pesa/Daraja payments,
  Africa's Talking settings and plan prices in kwacha. A combined cross-country admin view is planned.

## Next

Automatic M-Pesa (Daraja STK push on the pay page, Paybill confirmations) and online renewal, when you're ready.
