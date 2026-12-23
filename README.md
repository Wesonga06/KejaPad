# KejaPad

KejaPad is a property and rental management platform with integrated **M-Pesa** rent collection. Landlords manage properties and units, onboard tenants, generate and track rent, assign maintenance to caretakers, publish announcements, and review reports. Tenants pay rent via M-Pesa STK Push and raise maintenance requests.

It also covers security deposits and settlements, notices to vacate, move-out inspections, unit turnovers, arrears reminders, early-warning alerts, payment reversals and a condition history (passport) for each unit.

The interface has light and dark themes and in-app notifications. Removing a property
archives it, so its tenant, rent and payment records are kept.

## Tech Stack

- **Laravel 13** on **PHP 8.3** or newer
- **MySQL** in production; **SQLite** for the example env / tests
- Blade + Bootstrap 5 UI
- `barryvdh/laravel-dompdf` (PDF reports) and `maatwebsite/excel` (Excel exports)
- `simplesoftwareio/simple-qrcode`
- M-Pesa (Safaricom Daraja) STK Push + callback

## Roles

| Role | Capabilities |
| --- | --- |
| `super_admin` | Manage users, review landlord applications, approve payment reversals, configure payments, SMS and system settings, view system reports |
| `landlord` | Properties, units, tenants, rent, arrears, deposits, move-outs, turnovers, maintenance, caretakers, announcements, reports, M-Pesa payments |
| `caretaker` | Handle maintenance for their properties, carry out move-out inspections and turnover tasks, update property passports, view announcements |
| `tenant` | Pay rent (M-Pesa), view payment history and deposit, submit maintenance requests and notices to vacate, view announcements and their unit's passport |

Public registration is limited to `landlord`, `caretaker`, and `tenant`. A super admin
must approve a new landlord before they can use the app. A tenant sees rent and
tenancy pages only once their login is linked to a unit; landlords create that login
when they add the tenant.

## Prerequisites

Install PHP 8.3 or newer, Composer and Node.js, plus the PHP extensions below. The
package names use PHP 8.4; change the number to match your version (`php -v`).

**SQLite** (used by default in development/tests):

```sh
# Ubuntu/Debian
sudo apt install php8.4-sqlite3
```

**MySQL** (production): set `DB_CONNECTION=mysql` and the `DB_*` credentials in `.env`, then ensure `php8.4-mysql` is installed:

```sh
sudo apt install php8.4-mysql
```

## Getting Started

```sh
composer install
copy .env.example .env        # Windows; use `cp` on Unix
php artisan key:generate
php artisan migrate
php artisan storage:link       # makes uploaded photos visible
npm install
npm run build
php artisan serve
```

Configure the M-Pesa (Daraja) credentials in `.env` — see `.env.example` for the full
`MPESA_*` list.

### Development Users

Seed the database with one pre-approved account per role (all use `password` as the password):

```sh
php artisan db:seed
```

| Role | Email |
| --- | --- |
| `super_admin` | admin@kejapad.test |
| `landlord` | landlord@kejapad.test |
| `caretaker` | caretaker@kejapad.test |
| `tenant` | tenant@kejapad.test |

This also creates a demo property, with the tenant linked to unit A1 and rent due for the
current month. Running it again changes nothing. It creates no accounts when
`APP_ENV=production`, because the password is public.

To promote an existing account to `super_admin` instead:

```sh
php artisan tinker
>>> User::where('email', 'you@example.com')->update(['role' => 'super_admin', 'status' => 'approved', 'is_active' => true]);
```

## M-Pesa Callback Security

The `/api/mpesa/callback` route is public and hardened:

- **IP allowlist** — `MPESA_CALLBACK_ALLOWED_IPS` (comma-separated). If it is present but
  blank, **every callback is rejected** and payments are never confirmed. Remove the line
  to use the default list in `config/mpesa.php`, and check that list against Safaricom's
  current addresses before going live.
- **Turning the check off** — set `MPESA_CALLBACK_ENFORCE_IP=false` for local development
  only. In production it would let anyone send payment callbacks. Behind a proxy or load
  balancer, configure Laravel's trusted proxies so the app sees the real caller's address.
- **Idempotency** — duplicate callbacks never double-credit a rent record.
- **Amount reconciliation** — the paid amount in the callback is parsed and compared
  against the initiated amount.
- All rent crediting happens inside a database transaction with row locking.

## Scheduled Tasks

Register `php artisan schedule:run` to run once per minute with the operating
system scheduler (for example, a cron entry or Windows Task Scheduler job).
On Linux, the crontab entry is:

```cron
* * * * * cd /path/to/kejapad && php artisan schedule:run >> /dev/null 2>&1
```

The Laravel scheduler uses the application timezone (`UTC` in the current
configuration). Its rent generation, overdue marking, rent reminders, alerts
and maintenance escalation tasks have overlap and single-server locks. In a
multi-server deployment, all scheduler hosts must use the same shared cache
store (such as the production database or Redis) for those locks to coordinate.
Ensure the cache tables are migrated if the database cache store is used, and
monitor the scheduler's application logs for command failures.

The rent schedule generates monthly records at 00:30 UTC on day 1; the other
workflows run daily at their configured times in `routes/console.php`.

## Useful Commands

```sh
php artisan test                       # run the test suite
vendor/bin/pint                        # format code (Laravel Pint)
php artisan migrate                    # run migrations
php artisan rent:generate              # create this month's rent records
php artisan rent:mark-overdue          # mark overdue rent records
php artisan rent:send-reminders        # send overdue rent reminders
php artisan alerts:generate            # refresh early-warning alerts
php artisan maintenance:escalate-overdue  # flag overdue caretaker tasks
php artisan dev                        # convenience dev runner (composer run dev)
```

## License

MIT.
