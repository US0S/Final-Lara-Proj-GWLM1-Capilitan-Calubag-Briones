# Barangay Records & Issuance System

Week 2 foundation for the Barangay Records & Issuance System: authentication,
Admin/Staff roles, relational migrations, Eloquent models, and demo seed data.

## Project requirements

- PHP 8.3+ (the existing Composer project requires PHP 8.3)
- Composer
- Node.js and npm
- MySQL or MariaDB

## Local setup

```sh
composer install
copy .env.example .env
php artisan key:generate
```

Configure the MySQL connection in `.env`, create the database, then run:

```sh
php artisan migrate:fresh --seed
npm install
npm run dev
```

In another terminal:

```sh
php artisan serve
```

The local project was created with Laravel 13 and Fortify-based authentication.
Its existing authentication handlers render Blade login and registration
forms; do not downgrade the framework or replace its auth package as part of
the Week 2 database work.

## Demo logins

| Role | Email | Password |
| --- | --- | --- |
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
- `certificate_requests` has many `payments`; users can record payments.

`DatabaseSeeder` inserts at least ten demo records for each application
table: ten users, Puroks, households, certificate types, requests, and
payments, plus twenty residents.

## Verify the foundation

```sh
php artisan test
php artisan migrate:fresh --seed
```

Visit `/login`, sign in with the Admin and Staff demo accounts, and verify
that registration creates a Staff account. Use SQLite in the test environment
or your configured local MySQL database.

## Team module handoff

Course branch naming convention: `dev-member1-[Surname]`. Member 2 owns the
household/resident module; Member 3 owns certificate requests. Their migrations
should use the existing foreign keys and models, and all database access
should use Eloquent. This local workspace task does not create branches, push,
or open a pull request.

Before final submission, add the group's section and member list, the final
ERD image, module screenshots, each member's branch/module assignment, and the
course-required documentation.
