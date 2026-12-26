# CENTER JUST platform

The Laravel application behind https://centerjust.com. The static website in the folder above is the earlier version; the two do not touch each other.

## What works now

Foundation (Phase 1):
- All public pages in English and Arabic, filled from the database.
- Student accounts: registration, email confirmation, sign-in, forgotten password, personal details, language choice.
- Whoever is signed in sees their name at the top of every page, as a link to their account.
- A student can ask for a place in a course. The request is saved and emailed to the center. It never opens access by itself.
- The contact form saves each message and emails it to the center.
- Six roles with their permissions, checked on the server, and a permanent record of important changes.

Administration pages at `/admin` (Phase 2), in English and Arabic:
- Dashboard, course requests and messages, students.
- Academic years, subjects with chapters and topics, courses (each in the first or second term, taught in English or Arabic), instructors.
- Staff, roles and permissions, contact details with the slogan under the logo, and the record of who changed what.
- Each role sees only its own pages. New staff and students choose their own password from an email.

Learning portal (Phase 3), in English and Arabic:
- Students, at `/learn`: dashboard, courses, video lectures, study materials and progress. A video goes on where it stopped.
- Instructors, at `/teach`: lectures, videos, materials and quizzes of their own courses, and the progress of their students.
- Administrators, at `/admin`: the same for every course, instructor photos, the space videos use, and who may open which course until when.
- A course opens for a student only when a member of staff opens it. Every video and file request is checked on the server.

Question bank and exams (Phase 4), in English and Arabic:
- Question bank: six types of questions, in one language or both, with search, filters, copies, archive and Excel import and export.
- Exams: questions chosen by hand or drawn at random by chapter, topic, difficulty and marks, with duration, dates, attempts and passing score. Publishing an exam freezes its questions.
- Quizzes: short exams on the page of their course, made there beside its lectures and materials. Students see the result and the correct answers at once, unless its settings say otherwise.
- Students: a clock kept by the server, saving while they work, going on after a lost connection, and handing in by itself when the time is over.
- Marking: automatic where possible; essays, and short answers that are not on the list, wait for a person. Every mark given is recorded.
- Results and correct answers appear only when the exam's settings allow it. Analysis by exam, subject, chapter, topic, student and month.

Joining and paying (Phase 5), in English and Arabic:
- The owner writes the InstaPay account at `/admin`, under "Payment instructions". Until then, and for a course without a price, students ask for a place as before.
- Students, at `/learn/join/...`: the price, where to send the money, the transaction number and the receipt. Their payments are at `/learn/payments`.
- Financial staff, at `/admin/payments`: compare the receipt with the InstaPay account, then approve or refuse. An approval given by mistake can be taken back.
- Only an approval opens the course. A paid renewal follows after the present last day.
- One transaction number can be approved once; the database itself refuses a second time.

On the phone's home screen, in English and Arabic:
- The website opens from its own icon, full screen like an app: `public/manifest.json`. The steps for students are at `/app`.
- The icon leads to `/open`, which sends each person to their own pages.
- Nothing is kept on the phone for use without internet, on purpose: videos and study files stay protected, and no page can be out of date.

Announcements, messages and reports (Phase 6), in English and Arabic:
- Announcements, at `/admin/announcements`: to all students, a year, a subject, a course, chosen students or the instructors; now or at a later time. Instructors write to the students of their own courses at `/teach`.
- Students see them at `/learn/announcements`, and everything that concerns only them (course, payment, result, answer) at `/learn/notifications`.
- Help & Support, at `/learn/help`: a question about a course goes to its instructor, anything else to the center. Staff answer under "Requests and messages", instructors under "Messages". The answer also goes out by email.
- Emails when a result is out, and a week before access to a course ends.
- Reports, at `/admin/reports` and `/teach/reports`: students, money and results, as Excel or CSV. Each role gets only its own.

Security and daily operation (Phase 7), in English and Arabic:
- Two-step sign-in for staff, at `/account/two-step`: a code from an app on the phone after the password, with recovery codes. It is a choice; the dashboard reminds whoever has not turned it on.
- Someone who lost the phone and the recovery codes: a Super Administrator turns it off for them on their page under "Staff". For the last Super Administrator: `php artisan admin:reset-two-step someone@example.com` on the server.
- A changed password signs out every other device, and a new email address needs the password.
- A copy of the whole database every night at 3:30 Cairo time. Kept for 14 days, and one a month for six months. Only the Super Administrator can download one, at `/admin/backups`. If a copy fails or is late, they get an email or a warning on the dashboard.

Dark mode, everywhere:
- The moon button beside the language (in the menu on phones) turns every page dark, the sun turns it light again. The choice stays in that browser; a new visitor starts with light.
- The colours are variables at the top of `site.css` and `admin.css`. New pages use those, so they work in both.

Protecting the lecture videos, in English and Arabic:
- The name and phone number of whoever watches move over the video, also in full screen. The player is our own, because the browser's full screen would show the video without them.
- A student account works on the device that signed in last; the one before it is signed out at its next click. Only an exam already begun there can still be finished. Staff may use several devices.
- Before the first video each student accepts the rule at `/admin/video-rule`. What they accepted, word for word, and when is kept. Changed words ask everyone again.
- This makes copying harder and shows where a copy came from. It cannot stop a camera, or someone who knows how to take the file out of the browser.

Games and activities, in English and Arabic:
- Beside the lectures, materials and quizzes of a course: one HTML file for each game, which students play inside the course.
- A game is a stranger's code. It runs in a closed frame without access to accounts, cookies, our pages or the internet, also when its address is opened by itself.
- Best scores stay in the student's own browser. They are not in the reports.

Number of visitors, in English and Arabic:
- The Super Administrator sees it at `/admin/visitors`: today, 7 days, 30 days and since the beginning, with a chart by day or month. Today's number is also on the dashboard.
- Each browser counts once, known only by a random text in a cookie. No name, address or page is kept. Staff and robots are left out.

## Run it on a computer
Needs PHP 8.3 or newer, Composer and MySQL 8 or MariaDB (PostgreSQL also works).
1. Copy `.env.example` to `.env` and fill in the `DB_` lines.
2. `composer install`
3. `php artisan key:generate`
4. `php artisan migrate --seed` creates the tables, the roles, the four years and the fifty-three courses. It is safe to run again.
5. `php artisan admin:create` creates the owner's account.
6. `php artisan serve`, and in a second window `php artisan schedule:work`, which sends emails and planned announcements, and hands in exams whose time is over.
   With `MAIL_MAILER=log` they are written to `storage/logs/laravel.log` instead of being sent.

## Test it
Create an empty database named `center_just_test`, then run `composer test`.
GitHub runs the same tests on MySQL, MariaDB and PostgreSQL after every change.

## Bring back a copy of the database
The copies hold the database only. Videos, study files and receipts are in the `UPLOADS_PATH` folder and need their own copy: Hostinger's backups cover the whole account.

- Try a copy without touching the site: create an empty database, then `php artisan backup:restore the-copy.sql.gz --into=name_of_the_empty_database`.
- Put the site back to the copy: `php artisan backup:restore the-copy.sql.gz`. Everything entered after that copy is lost, so it asks first and makes a copy of the present state. The site shows a maintenance page meanwhile.

## Put it online

https://centerjust.com runs on Hostinger web hosting with MySQL.

What it needs, on any PHP hosting:
- PHP 8.3 or newer and an empty MySQL database.
- The domain pointed at the `public` folder, with everything else out of public reach.
- In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, and the `DB_` and `MAIL_` lines.
- `php artisan migrate --seed --force`, now and after each update.
- `php artisan filament:upgrade` after each update, where Composer runs with `--no-scripts`. It copies the styles and scripts of the administration pages into `public`.
- `UPLOADS_PATH` in `.env`: a folder outside the code for videos, study files, photos and payment receipts. Include it in the backups. Nothing in it is public.
- `BACKUPS_PATH` in `.env`: a folder outside the code, and outside public reach, for the nightly copies of the database.
- PHP should accept uploads of 50 MB (`upload_max_filesize` and `post_max_size`) for study files. Videos are sent in 5 MB pieces, so they need no higher limit.
- A cron job that runs `php artisan schedule:run` every minute, which sends emails and planned announcements, hands in exams whose time is over, and copies the database at night.
- `MAIL_BULK_PER_DAY`: how many emails that can wait (announcements, results, reminders) may leave in 24 hours. It is 60, because Hostinger's free mailbox sends 100 a day in all. A paid mailbox may send more.
- `DB_PERSISTENT=true` on Hostinger, which refuses more than 20 new database connections per second. Without it, visitors get an error page when many come at once.

A test copy runs on the Hostinger VPS through its Docker Manager, from `test-server/compose.yaml`. Its emails go to a private inbox page instead of real people.

## Where things are
- `app/Enums/Role.php`: who may do what.
- `app/Filament`: the administration pages, one folder for each.
- `app/Filament/Teach`: the instructors' dashboard. Their other pages are shared with the administration.
- `app/Exams`: the Excel files of the question bank, and the results analysis.
- `app/Models/Payment.php`: sending, approving, refusing and taking back one payment.
- `app/Payments/Instapay.php`: where students send the money.
- `app/Models/Announcement.php`: who receives an announcement, and sending it.
- `app/Models/Notice.php`: what a student is told in the portal, and the emails that can wait.
- `app/Models/Inquiry.php`: a request or message and the conversation after it.
- `app/Reports`: the reports and their files.
- `app/Models/ExamAttempt.php`: starting, saving, handing in and marking one paper.
- `public/js/exam.js`: the exam page in the browser. The server keeps the time and has the last word.
- `app/Http/Controllers/LearningFileController.php`: the only way out for private files.
- `public/js/learn.js`: the video player and the name moving over it.
- `app/Http/Middleware/OneDeviceForStudents.php`: one device at a time.
- `app/Models/VideoAgreement.php`: the rule for videos and who accepted it.
- `app/Backups/DatabaseCopy.php`: writing and reading a copy of the database, without any program outside PHP.
- `app/Http/Controllers/GameController.php`: what a game may and may not do.
- `app/Models/Visit.php`: who counts as a visitor of the website.
- `app/Policies`: who may open and change each kind of record.
- `lang/ar.json`: every Arabic text of the pages. A test fails if one is missing.
- `database/seeders/ContentSeeder.php`: the starting years and courses.
- `resources/views`: the pages.

## Photos on the home page
The banner blends three public domain (CC0) photos from goodfreephotos.com, with colours adjusted: Cairo University (Citadelite), the Houses of Parliament (Samuel Zeller) and the United States Constitution (wynpnt). `banner.webp` is for computers, `banner-phone.webp` for phones and tablets.
The other photos are listed in the README of the folder above.
