# LibraTrack XAMPP operations

## Database setup

In phpMyAdmin, select the `library_system` database and import `database/setup_functionalities.sql`.
It creates the in-app notification and email-queue tables without adding sample rows.

## Reminder, reservation-hold and email jobs

The web app queues account-recovery and library-notification emails in `email_queue`. Configure PHP's `mail()` transport in `C:\xampp\php\php.ini` (or the XAMPP sendmail configuration), and set the Windows environment variable `LIBRARY_MAIL_FROM` to the sender address.

The password-recovery URL defaults to `http://localhost/Library_system`. For a different local or deployed URL, set `LIBRARY_BASE_URL` to the public application base URL (no trailing slash).

Run `run_library_jobs.bat` once manually to verify it. The output is appended to `database\library-jobs.log`. Then use Windows Task Scheduler:

1. Create a task that runs whether or not the user is logged in.
2. Add a trigger to repeat daily.
3. Set the action to start `C:\xampp\htdocs\Library_system\run_library_jobs.bat`.
4. Confirm the PHP path inside the batch file matches the XAMPP installation.

Each run updates overdue loan statuses and fines, generates due/overdue in-app reminders, expires missed reservation pickup holds and advances the queue, then attempts queued email delivery. Standard loans last 7 days, with one possible 7-day renewal. A fine of Shs 5,000 accrues for each overdue day after the due date if no renewal is pending. Members with a loan more than 30 days overdue are blocked from new borrows and reservations, but can still log in, return books, and pay fines. Issuing a fine starts a six-month borrowing restriction; paying or waiving the fine does not shorten that period. Email delivery retries up to five times; check the email queue and log if your configured PHP mail transport rejects a message.

## Member pages

Members can edit contact details and change their password at `profile.php`, cancel pending requests and active pickup holds at `my_requests.php`, and view terms, privacy and borrowing rules through the footer links.

Borrow, reserve, return and renew requests are submitted with POST and session CSRF tokens. Staff can record a pickup from the reservation-hold list on `transactions.php`.
