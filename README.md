# KejaPad

KejaPad is a property and rental management platform with integrated **M-Pesa** rent collection. Landlords manage properties and units, onboard tenants, generate and track rent, assign maintenance to caretakers, publish announcements, and review reports. Tenants pay rent via M-Pesa STK Push and raise maintenance requests.

It also covers security deposits and settlements, notices to vacate, move-out inspections, unit turnovers, arrears reminders, early-warning alerts, payment reversals and a condition history (passport) for each unit.

The interface has light and dark themes and in-app notifications. Removing a property
archives it, so its tenant, rent and payment records are kept.

## Tech Stack

- **Laravel 13** on **PHP 8.3** or newer
- **MySQL** in production and Docker; **SQLite** for the example env and tests
- Blade + Bootstrap 5 UI
- `barryvdh/laravel-dompdf` (PDF reports) and `maatwebsite/excel` (Excel exports)
- `simplesoftwareio/simple-qrcode`
- M-Pesa (Safaricom Daraja) STK Push + callback

## Roles

| Role | Capabilities |
| --- | --- |
| `super_admin` | Manage users, review landlord applications, approve payment reversals, configure payments, SMS and system settings, view system reports |
| `landlord` | Properties, units, tenants, rent, optional utility charges, moving tenants between units, arrears, deposits, move-outs, turnovers, maintenance, caretakers, announcements, reports, M-Pesa payments |
| `caretaker` | Handle maintenance for their properties, enter meter readings, carry out move-out inspections and turnover tasks, update property passports, view announcements |
| `tenant` | Pay rent (M-Pesa), view utility charges, payment history and deposit, submit maintenance requests and notices to vacate, view announcements and their unit's passport |

Public registration is limited to `landlord`, `caretaker`, and `tenant`. A super admin
must approve a new landlord before they can use the app. A tenant sees rent and
tenancy pages only once their login is linked to a unit; landlords create that login
when they add the tenant, or invite an account the tenant already has.
After a tenancy ends, the login keeps working and shows that tenancy's records only.

## Getting Started

### With Docker (recommended)

Install [Docker](https://docs.docker.com/get-docker/), start it, then run one command from
the project folder:

| System | Command |
| --- | --- |
| Linux, macOS | `./setup.sh` |
| Windows | `.\setup.bat` |

This builds the app, starts MySQL and the scheduler, creates the tables and adds the demo
accounts below. Open http://localhost:8000 when it finishes. The first run takes a few
minutes; it is safe to run again.

```sh
docker compose down                              # stop, keeping your data
docker compose logs -f app                       # follow the app's output
docker compose exec app php artisan test         # run the tests
docker compose down --volumes                    # stop and delete the database and uploads
```

- Changes to PHP, Blade, `public/css` and `public/js` files show on refresh. Run setup again
  after changing Composer or pnpm packages, `bootstrap/`, or anything in `resources/css` or
  `resources/js`.
- Run `make:*` and Pint outside Docker: the source folders are read-only in the container.
- Port 8000 taken? Set `APP_PORT=8001` in `.env` and run setup again.
- Docker reads only `APP_PORT`, `PAYMENTS_STK_ENABLED` and the `MPESA_*` values from your `.env`. Its other settings
  are in `docker/app.env`; changing them needs another setup run.
- To pick up security fixes, run `docker compose build --pull --no-cache`, then setup again.
  Check the packages with `composer audit` and `pnpm audit`.
- This is for local development. It uses known passwords and debug mode, so do not deploy it.

### Without Docker

Install PHP 8.3 or newer, Composer, Node.js and [pnpm](https://pnpm.io/installation). PHP
needs the `curl`, `dom`, `gd`, `mbstring`, `sqlite3` and `zip` extensions. On Ubuntu or
Debian, change 8.4 to match your version (`php -v`):

```sh
sudo apt install php8.4-curl php8.4-gd php8.4-mbstring php8.4-sqlite3 php8.4-xml php8.4-zip
```

Then, on any system:

```sh
composer setup
php artisan serve
```

`composer setup` installs the packages, creates `.env` and the app key, prepares the SQLite
database with the demo accounts, and builds the assets. Running it again keeps your key and
data. To use MySQL instead, install `php8.4-mysql` and set `DB_CONNECTION=mysql` and the
`DB_*` values in `.env`.

### Free Demo on Vercel

`Dockerfile.vercel` runs the app on Vercel's container runtime (beta, available on the free Hobby
plan) with a free [TiDB Cloud Starter](https://tidbcloud.com) database, which is MySQL-compatible.

1. Create a TiDB Cloud Starter instance and a database named `kejapad`. Choose the AWS N. Virginia
   region if offered, because Vercel's default region is there.
2. Create `.env.vercel` (ignored by git and by Vercel uploads):

   ```env
   APP_KEY=             # php artisan key:generate --show
   APP_URL=https://your-project.vercel.app
   DB_CONNECTION=mysql
   DB_HOST=
   DB_PORT=4000
   DB_DATABASE=kejapad
   DB_USERNAME=
   DB_PASSWORD=
   MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt
   DEMO_PASSWORD=       # password for the four demo accounts; choose a strong one
   ```

3. Create the tables and demo accounts from your computer:

   ```bash
   php artisan migrate --env=vercel --force
   php artisan db:seed --env=vercel
   ```

4. Run `vercel link`, add `APP_KEY`, `APP_URL` and the five `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
   `DB_USERNAME` and `DB_PASSWORD` values under **Settings > Environment Variables**, then run
   `vercel deploy --prod`.

Run the migrations again after deploying new ones. This is a demo only: uploaded files are lost when
Vercel replaces the container, uploads are limited to about 4.5 MB, scheduled jobs do not run, and
emails are only written to the logs.

### Rent Payments

Tenants pay landlords directly. A landlord adds one or more of: M-Pesa number, Pochi la
Biashara, till, paybill or bank account, under **How You Get Paid**. Each one applies to all
their properties or to a single property. The tenant pays, enters the payment code, and the
landlord confirms or rejects it under **Payments to Confirm**. Rent is credited only on
confirmation. KejaPad cannot check the code with M-Pesa or the bank, so landlords must check
their own account first.

### M-Pesa

M-Pesa prompts (STK Push) are on in the sandbox, next to direct payment. With `MPESA_ENV=live`
they are off unless you set `PAYMENTS_STK_ENABLED=true`, because every prompt pays into one
shared shortcode.
Configure the M-Pesa (Daraja) credentials in `.env` — see `.env.example` for the full
`MPESA_*` list. With Docker, run setup again after changing them.

### Development Users

Both setups create one pre-approved account per role (all use `password` as the password).
To add them yourself, run `php artisan db:seed`.

| Role | Email |
| --- | --- |
| `super_admin` | admin@kejapad.test |
| `landlord` | landlord@kejapad.test |
| `caretaker` | caretaker@kejapad.test |
| `tenant` | tenant@kejapad.test |

This also creates a demo property, with the tenant linked to unit A1, rent due for the
current month, and water and garbage charges set up for that unit. Running it again changes nothing. It creates no accounts when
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

## Current Limits

- **M-Pesa prompts** run in sandbox mode until live credentials are set, and are then off
  unless enabled. Rent paid this way goes to one shared shortcode; there are no payouts to individual landlords.
- **Email and SMS** are not delivered until providers are configured. By default, email is
  only written to the log.
- **Utility charges** can be set up, billed and shown to tenants, but payments for them
  cannot be recorded yet. They are kept out of rent balances, arrears and reports.

## Search Engines

Only the landing page can appear in search results. Every other page, including login and
registration, sends a `noindex` header but stays open to people who have the link. The
super admin area returns "not found" to anyone who is not signed in as a super admin, so
admins sign in at `/login` first.

When deploying:

- Set `APP_URL` to the public `https://` address. The canonical link, sitemap, `robots.txt`
  and share image all use it.
- Set `CONTACT_EMAIL` to show a contact address on the landing page.
- Optionally set `GOOGLE_SITE_VERIFICATION` to the code from Google Search Console, then
  submit `/sitemap.xml` there.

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
