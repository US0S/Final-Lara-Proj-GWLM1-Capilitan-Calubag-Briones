# Barangay Records & Issuance System

Barangay Records & Issuance System with authentication, Admin/Staff roles,
resident registry, relational migrations, and local demo accounts.

## Project requirements

- PHP 8.3+ (the existing Composer project requires PHP 8.3)
- Composer
- Node.js and npm
- MySQL server (pgAdmin is Recommended for database management)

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
is running, then apply the migrations and seed the local demo accounts and
sample barangay records:

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan wayfinder:generate --with-form --no-interaction
```

In one PowerShell window, start the Vite development server and leave it
running:

```powershell
npm run dev
or
npm run dev -- --host 127.0.0.1 --force
```

In a second PowerShell window, start Laravel:

```powershell
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser. For an existing database, use
`php artisan migrate` to apply pending schema changes without reseeding.
`php artisan migrate:fresh --seed` rebuilds the database from scratch and
**deletes all existing data**.

## Demo logins

| Role  | Email                  | Password            |
| ----- | ---------------------- | ------------------- |
| Admin | `admin@barangay.local` | `BarangayDemo2026!` |
| Staff | `staff@barangay.local` | `BarangayDemo2026!` |

The seeder creates the two demo accounts shown above and sample barangay
records for dashboard charts and module demonstrations. Both accounts use a
local-only demo password; change or remove these credentials before any
non-local deployment.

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
- `blotter_records` can reference resident complainants/respondents and the staff user who recorded them.

`DatabaseSeeder` creates the demo login accounts and calls the repeatable
`SampleBarangayDataSeeder` on a fresh database.

| Table                  | Seeded records |
| ---------------------- | -------------: |
| `users`                |              2 |
| `puroks`               |             10 |
| `households`           |            200 |
| `residents`            |            600 |
| `certificate_types`    |             10 |
| `certificate_requests` |            100 |

The resident registry is available at `/residents` for Admin and Staff users.
It supports resident profiles, household assignment, local photo uploads,
search and demographic filters, and Admin-only deletion. Run
`php artisan storage:link` to serve resident photos from local storage.

The role-aware Blade shell is available at `/dashboard`, with deferred module
pages at `/staff`, `/households`, `/certificate-requests`, `/blotter`,
`/reports`, `/logs`, and `/settings`. Those pages remain intentionally blank
until their modules are implemented.

## Verify the foundation

```sh
php artisan test
php artisan migrate:fresh --seed
```

Visit `/login`, sign in with the Admin and Staff demo accounts, and verify
that registration creates a Staff account. Use SQLite in the test environment
or your configured local MySQL database.
