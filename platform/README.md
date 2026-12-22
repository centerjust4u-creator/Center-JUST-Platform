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
Needs PHP 8.3 or newer, Composer and PostgreSQL (MySQL 8 also works).
1. Copy `.env.example` to `.env` and fill in the `DB_` lines.
2. `composer install`
3. `php artisan key:generate`
4. `php artisan migrate --seed` creates the tables, the roles, the four years and the eight courses. It is safe to run again.
5. `php artisan admin:create` creates the owner's account.
6. `php artisan serve`, and in a second window `php artisan schedule:work`, which sends the emails.
   With `MAIL_MAILER=log` they are written to `storage/logs/laravel.log` instead of being sent.

## Test it
Create an empty database named `center_just_test`, then run `composer test`.
GitHub runs the same tests on PostgreSQL and MySQL after every change.

## Put it online

### Vercel with Neon
`Dockerfile` and `vercel.json` are ready. In the Vercel project, set the Root Directory to `platform` and add these settings:
`APP_KEY`, `APP_URL`, `DB_CONNECTION=pgsql`, `DB_URL` (from Neon), `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=*`,
`CRON_SECRET`, and the `MAIL_` lines. Run step 4 above against Neon before the first visit and after each update that adds a migration.
Uploaded files will need separate storage, which Phase 3 adds.

### Ordinary PHP hosting
Point the domain at the `public` folder, set `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`,
leave `TRUSTED_PROXIES` empty, and run `php artisan schedule:run` every minute with a cron job.

## Where things are
- `app/Enums/Role.php`: who may do what.
- `lang/ar.json`: every Arabic text of the pages. A test fails if one is missing.
- `database/seeders/ContentSeeder.php`: the starting years and courses.
- `resources/views`: the pages.
