# Barangay Records & Issuance System

Week 2 foundation for the Barangay Records & Issuance System: authentication,
Admin/Staff roles, relational migrations, Eloquent models, and demo seed data.

## Project requirements

- PHP 8.3+ (the existing Composer project requires PHP 8.3)
- Composer
- Node.js and npm
  <<<<<<< HEAD
- MySQL server

## Run locally

Open PowerShell in the project directory and install the dependencies:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
npm install
```

Configure the MySQL connection in `.env` and create the database named in
`DB_DATABASE` (the example uses `barangay_records`). Make sure the MySQL server
is running, then apply the migrations and seed the local demo accounts/data:

```powershell
php artisan migrate --seed
php artisan wayfinder:generate --with-form --no-interaction
```

In one PowerShell window, start the Vite development server and leave it
running:

```powershell
npm run dev
```

In a second PowerShell window, start Laravel:

```powershell
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser. For an existing database, use
`php artisan migrate` to apply pending schema changes without reseeding.
`php artisan migrate:fresh --seed` rebuilds the database from scratch and
**deletes all existing data**.

=======

- pgAdmin

## Local setup

```sh
composer install
copy .env.example .env
php artisan key:generate
```

Configure the MySQL connection in `.env`, create the database, then run:

```sh
php artisan migrate:fresh --seed
php artisan wayfinder:generate --with-form --no-interaction
npm install
npm run dev
```

Make sure the pgAdmin service is running and listening on the host and
port configured in `.env` before migrating. A `Connection refused` error means
Laravel cannot reach the database server; start the service or correct `DB_HOST`
and `DB_PORT` before retrying.

In another terminal:

```sh
php artisan serve
```

## Demo logins

| Role  | Email                  | Password            |
| ----- | ---------------------- | ------------------- |
| Admin | `admin@barangay.local` | `BarangayDemo2026!` |
| Staff | `staff@barangay.local` | `BarangayDemo2026!` |

The seeder makes ten demo accounts total, including the two shown above. The
additional staff accounts are `staff01@barangay.local` through
`staff08@barangay.local`, all with the same local-only demo password. Change
or remove these credentials before any non-local deployment.

Newly registered users always receive the `staff` role. The registration
handler does not accept a submitted role, and `users.role` is excluded from
the model's mass-assignable attributes. The `admin` middleware alias and
`isAdmin` Gate are available for later module routes; deletion routes must
enforce them server-side.

## Database foundation

Tables and relationships:

- `users`: role is `admin` or `staff`.
- `puroks` has many `households`; `households` belongs to a Purok.
- `households` has many `residents`; its optional head resident is a resident.
- `residents` has many `certificate_requests`.
- `certificate_types` has many `certificate_requests`.
- `users` can process certificate requests.
  <<<<<<< HEAD
- `blotter_records` can reference resident complainants/respondents and the staff user who recorded them.

`DatabaseSeeder` creates 930 demo records across the six seeded core tables on

- `blotter_records` can reference resident complainants/respondents and the staff user who recorded them.

`DatabaseSeeder` creates 930 demo records across the six seeded core tables on
a fresh database. Blotter records start empty:

- `certificate_requests` has many `payments`; users can record payments.

`DatabaseSeeder` creates exactly 1,000 demo records across the seven core
tables on a fresh database:

| Table                  | Seeded records |
| ---------------------- | -------------: |
| `users`                |             10 |
| `puroks`               |             10 |
| `households`           |            200 |
| `residents`            |            600 |
| `certificate_types`    |             10 |
| `certificate_requests` |            100 |
| `blotter_records`      |              0 |

Resident names are composed from local name lists and linked to 200 households
across ten Puroks, with three residents per household and varied demographics
and residency statuses. Requests include released, approved, rejected, and
pending examples. The current schema drops the former payments table and
request receipt-number field. The total is the sum of the six seeded core-table
rows, not Laravel's framework tables.

The Admin and Staff Blade shells are available at `/admin/*` and `/staff/*`
after signing in with the corresponding role. Their page content sections are
intentionally blank; each page has its own starter CSS and JavaScript assets.
pending examples; payment records include paid and refunded examples. The total
is the sum of these seven core-table rows, not Laravel's framework tables.

## Verify the foundation

```sh
php artisan test
php artisan migrate:fresh --seed
```

Visit `/login`, sign in with the Admin and Staff demo accounts, and verify
that registration creates a Staff account. Use SQLite in the test environment
or your configured local MySQL database.
