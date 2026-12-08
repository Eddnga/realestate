# RentDesk: Stage 1 (Foundation)

Accounts, roles, multi-tenancy and login for the rental management SaaS.
These files go on top of a fresh Laravel project. No extra Composer packages are needed for stage 1.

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

## Setup

Needs PHP 8.2+, Composer, MySQL 8 (or SQLite for a quick try). Built for Laravel 12 or newer.

```bash
composer create-project laravel/laravel rentdesk
cd rentdesk
# copy these folders over the new project, replacing files when asked:
#   app/  bootstrap/  database/  resources/  routes/  tests/
```

In `.env`:

```
APP_NAME=RentDesk
APP_TIMEZONE=Africa/Nairobi
DB_CONNECTION=mysql
DB_DATABASE=rentdesk
DB_USERNAME=...
DB_PASSWORD=...
```

Then:

```bash
php artisan migrate --seed     # demo data loads when APP_ENV=local
php artisan test
php artisan serve
```

Delete Laravel's default `resources/views/welcome.blade.php` if you like; `/` now goes to the login page.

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
- Stage 1 uses plain Blade + the Tailwind CDN so it runs with no build step. Move to Vite (and Livewire if wanted)
  before launch.

## Next: stage 2

Properties and units (bulk add, garbage fee per unit), tenants and leases (move-in/out, deposits, documents),
caretaker "can add tenants" switch in action.
