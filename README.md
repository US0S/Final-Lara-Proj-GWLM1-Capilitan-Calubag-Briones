# Barangay Records & Issuance System

Barangay Records & Issuance System for managing resident records, certificate
requests, staff activity, and account settings.

## Team members and module assignment

- **Group:** Barangay Records project team
- **Group members:** CJ Capilitan, Niño Calubag, and Nicholas Daniel Briones
- **Section:** GWLM1
- **System:** Barangay Records System

| Member                                | Branch                  | Module assignment                                                                                                                                                         |
| ------------------------------------- | ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| CJ Capilitan — Member 1, Group Leader | `dev-Member1-Capilitan` | Authentication and Laravel Breeze login/registration, Admin and Staff roles, shared layout and navigation, Dashboard with summary cards and Chart.js, and Resident Module |
| Niño Calubag — Member 2               | `dev-Member2-Calubag`   | Household Module, Certificate Types and Requests Module, and Blotter Records Module                                                                                       |
| Nicholas Daniel Briones — Member 3    | `dev-Member3-Briones`   | Reports Module with date/status filters and printable CSS, Staff Logs Module, and Account Settings                                                                        |

Each member is responsible for the migration, model, controller, Blade views,
seeder, validation, relationship, and JavaScript features for their assigned
module.

### ERD overview

Reports use `certificate_requests` as transaction records, related to
`residents`, `certificate_types`, and the processing `users` account. Activity
logs reference their user and actor accounts. Users retain the existing
`admin`/`staff` role values.

## Project requirements

- PHP 8.3+ (the existing Composer project requires PHP 8.3)
- Composer
- Node.js 22+ and npm
- PostgreSQL 16+ (pgAdmin is recommended for database management)

## Technical requirements

- Every member owns migrations, models, controllers, and Blade views for their
  assigned module.
- Use Eloquent relationships instead of raw SQL for database operations.
- Use server-side form validation and display field errors with flash success
  messages after create, update, and delete operations.
- Use the shared layout and protect every application page with authentication.
- Admin and Staff roles must be enforced by server-side middleware or policies.
- Only Admin may delete records.
- Each module must include at least one JavaScript feature, such as delete
  confirmation dialogs, live search, or automatic totals.
- Each seeder must provide at least 10 records, and the system must be demo-ready
  after `php artisan migrate --seed`.

## Run locally

Open PowerShell in the project directory and install the dependencies:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
npm ci
npm run build
php artisan wayfinder:generate --with-form --no-interaction
```

Configure the PostgreSQL connection in `.env` and create the database named in
`DB_DATABASE` (the example uses `barangay_records_db`). Make sure PostgreSQL
is running, then apply the migrations and seed the local demo accounts and
sample barangay records:

```powershell
php artisan migrate --seed
php artisan storage:link
```

For development, start Vite in one PowerShell window and leave it running:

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

When dependencies or environment configuration change, clear cached Laravel
configuration:

```powershell
php artisan config:clear
php artisan optimize:clear
```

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

The role-aware Blade shell is available at `/dashboard`. Admin and Staff can
view filtered certificate request reports at `/reports`, browse and maintain
activity logs at `/logs`, and update their own profile/password at `/settings`.
Only Admin can delete activity logs. Reports can be printed from the report
page, and report print actions are recorded in the activity log.

## Verify the foundation

```sh
php artisan test
php artisan migrate:fresh --seed
npm run check
npm run types:check
npm run build
composer lint:check
composer types:check
```

Visit `/login`, sign in with the Admin and Staff demo accounts, and verify
that registration creates a Staff account. Local tests can use the configured
PostgreSQL test database or an isolated SQLite override. Never run
`migrate:fresh` against the production database.

## Branch and review

Each member must work only in their assigned branch:

- `dev-Member1-Capilitan`
- `dev-Member2-Calubag`
- `dev-Member3-Briones`

Submit changes through a Pull Request for review by the Group Leader before
merging into `main`. Do not push directly to `main` or commit `.env`,
`vendor/`, or `node_modules/`.
