# CENTER JUST platform

The Laravel application that will replace the static website in the folder above. Until then the two do not touch each other.

## What works now

Foundation (Phase 1):
- All public pages in English and Arabic, filled from the database.
- Student accounts: registration, email confirmation, sign-in, forgotten password, personal details, language choice.
- A student can ask for a place in a course. The request is saved and emailed to the center. It never opens access by itself.
- The contact form saves each message and emails it to the center.
- Six roles with their permissions, checked on the server, and a permanent record of important changes.

Administration pages at `/admin` (Phase 2), in English and Arabic:
- Dashboard, course requests and messages, students.
- Academic years, subjects with chapters and topics, courses, instructors.
- Staff, roles and permissions, contact details, and the record of who changed what.
- Each role sees only its own pages. New staff and students choose their own password from an email.

Learning portal (Phase 3), in English and Arabic:
- Students, at `/learn`: dashboard, courses, video lectures, study materials and progress. A video goes on where it stopped.
- Instructors, at `/teach`: lectures, videos and materials of their own courses, and the progress of their students.
- Administrators, at `/admin`: the same for every course, instructor photos, the space videos use, and who may open which course until when.
- A course opens for a student only when a member of staff opens it. Every video and file request is checked on the server.

Not built yet: exams (4), payments (5), announcements and reports (6).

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

https://centerjust.com runs on Hostinger web hosting with MySQL.

What it needs, on any PHP hosting:
- PHP 8.3 or newer and an empty MySQL database.
- The domain pointed at the `public` folder, with everything else out of public reach.
- In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, and the `DB_` and `MAIL_` lines.
- `php artisan migrate --seed --force`, now and after each update.
- `php artisan filament:upgrade` after each update, where Composer runs with `--no-scripts`. It copies the styles and scripts of the administration pages into `public`.
- `UPLOADS_PATH` in `.env`: a folder outside the code for videos, study files and photos. Include it in the backups. Nothing in it is public.
- PHP should accept uploads of 50 MB (`upload_max_filesize` and `post_max_size`) for study files. Videos are sent in 5 MB pieces, so they need no higher limit.
- `DB_PERSISTENT=true` on Hostinger, which refuses more than 20 new database connections per second. Without it, visitors get an error page when many come at once.
- A cron job that runs `php artisan schedule:run` every minute, which sends the emails.

A test copy runs on the Hostinger VPS through its Docker Manager, from `test-server/compose.yaml`. Its emails go to a private inbox page instead of real people.

## Where things are
- `app/Enums/Role.php`: who may do what.
- `app/Filament`: the administration pages, one folder for each.
- `app/Filament/Teach`: the instructors' dashboard. Their other pages are shared with the administration.
- `app/Http/Controllers/LearningFileController.php`: the only way out for private files.
- `app/Policies`: who may open and change each kind of record.
- `lang/ar.json`: every Arabic text of the pages. A test fails if one is missing.
- `database/seeders/ContentSeeder.php`: the starting years and courses.
- `resources/views`: the pages.
