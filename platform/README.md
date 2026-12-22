# CENTER JUST platform

The Laravel application that will replace the static website in the folder above. Until then the two do not touch each other.

## What works now (Phase 1, foundation)
- All public pages in English and Arabic, filled from the database.
- Student accounts: registration, email confirmation, sign-in, forgotten password, personal details, language choice.
- A student can ask for a place in a course. The request is saved and emailed to the center. It never opens access by itself.
- The contact form saves each message and emails it to the center.
- Six roles with their permissions, checked on the server, and a permanent record of important changes.

Not built yet: administration screens (Phase 2), lectures and materials (3), exams (4), payments (5), announcements and reports (6).

## Run it on a computer
Needs PHP 8.3 or newer, Composer and MySQL 8 or MariaDB (PostgreSQL also works).
1. Copy `.env.example` to `.env` and fill in the `DB_` lines.
2. `composer install`
3. `php artisan key:generate`
4. `php artisan migrate --seed` creates the tables, the roles, the four years and the eight courses. It is safe to run again.
5. `php artisan admin:create` creates the owner's account.
6. `php artisan serve`, and in a second window `php artisan schedule:work`, which sends the emails.
   With `MAIL_MAILER=log` they are written to `storage/logs/laravel.log` instead of being sent.

## Test it
Create an empty database named `center_just_test`, then run `composer test`.
GitHub runs the same tests on MySQL, MariaDB and PostgreSQL after every change.

## Put it online

Hostinger web hosting with MySQL is the chosen home. It has not been done yet; the exact steps depend on the plan.

What it needs, on any PHP hosting:
- PHP 8.3 or newer and an empty MySQL database.
- The domain pointed at the `public` folder, with everything else out of public reach.
- In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, and the `DB_` and `MAIL_` lines.
- `php artisan migrate --seed --force`, now and after each update.
- A cron job that runs `php artisan schedule:run` every minute, which sends the emails.

A test copy for the existing Hostinger VPS is described in `test-server/compose.yaml`. It runs beside whatever else Coolify runs there, and its emails go to a private inbox page instead of real people.

## Where things are
- `app/Enums/Role.php`: who may do what.
- `lang/ar.json`: every Arabic text of the pages. A test fails if one is missing.
- `database/seeders/ContentSeeder.php`: the starting years and courses.
- `resources/views`: the pages.
