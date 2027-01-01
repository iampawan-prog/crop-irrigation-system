# Crop & Irrigation Management System

> **Now with a Farmer Portal.** Farmers register themselves and manage their own private
> crops, irrigation, fertilizer and harvest records; the administrator keeps full control.
> See `CHANGES.md` (what changed) and `docs/TESTING.md` (what was tested).

A web-based farm record-keeping system built with PHP, MySQL, Bootstrap 5, and Chart.js.
Built against the Phase 1 architecture document — see that document for the full
functional/non-functional requirements, ER diagram, and DFDs this implementation follows.

## Stack
HTML5, CSS3, Bootstrap 5, vanilla JavaScript · PHP 8 (PDO) · MySQL/MariaDB · Chart.js · XAMPP

## Upgrading an existing installation (you already have the admin panel running)

1. **Back up** the database (phpMyAdmin -> Export).
2. Copy the new project files over the old folder (keep the folder name `crop-irrigation-system`).
3. In phpMyAdmin select `crop_irrigation_system` -> **Import** -> `database/migrations/001_farmer_portal.sql`. Run it **once**.
4. Log in as admin as before (your password is not changed). The new **Farmers** menu appears.
   Existing crops stay *Unassigned*; open a crop -> Edit to give it to a farmer.
5. Farmers sign up at `http://localhost/crop-irrigation-system/auth/register.php`.

To undo: import `database/migrations/001_farmer_portal_rollback.sql` (deletes farmer accounts, keeps all crop data).

## Sales and Purchases

Sales and Purchases are available to authenticated farmers under `/farmer/sales/` and `/farmer/purchases/`.
To enable them, back up the database and import `database/migrations/002_sales_purchase.sql` after the Farmer Portal schema is present. This migration is not run automatically.

## Setup (XAMPP) - fresh install

1. **Copy the project folder** into your XAMPP `htdocs` directory, so the path is:
   `C:\xampp\htdocs\crop-irrigation-system` (Windows) or `/Applications/XAMPP/htdocs/crop-irrigation-system` (Mac).

2. **Start Apache and MySQL** from the XAMPP control panel.

3. **Create the database.** Open phpMyAdmin (`http://localhost/phpmyadmin`), go to the
   **Import** tab, and import `database/database.sql`. This creates the
   `crop_irrigation_system` database, all five tables, and some sample data.

   (Or via command line: `mysql -u root -p < database/database.sql`)

4. **Check the DB credentials** in `config/database.php` match your MySQL setup.
   The defaults (`root` / empty password) match a stock XAMPP install, so usually
   no changes are needed.

5. **Visit the app**: `http://localhost/crop-irrigation-system`

6. **Log in** with the seeded administrator account (username `admin`, password `admin123`; you can also use the
   email `admin@farm.local`). Change this password immediately from the account menu -> **Change password**.

## Google sign-in and password recovery

1. Back up the database in phpMyAdmin, select `crop_irrigation_system`, then import
   `database/migrations/005_google_auth_password_reset.sql`. It only adds two `users`
   columns and a token table; existing accounts, roles, and password hashes are kept.
   Run this migration once.
2. Set these values in the local Apache configuration file
   `C:\xampp\apache\conf\extra\httpd-xampp.conf`, outside the project:

   ```apache
   SetEnv GOOGLE_CLIENT_ID "your-client-id.apps.googleusercontent.com"
   SetEnv GOOGLE_CLIENT_SECRET "your-client-secret"
   SetEnv GOOGLE_REDIRECT_URI "http://localhost/crop-irrigation-system/auth/google-callback.php"
   SetEnv APP_BASE_URL "http://localhost/crop-irrigation-system"
   ```

   Restart Apache. In Google Cloud Console, configure the OAuth consent screen and
   create an OAuth client ID of type **Web application**. Set authorized JavaScript
   origin to `http://localhost` and add the exact callback above as an authorized
   redirect URI. Use the issued client ID and secret in the local Apache configuration.
   Google sign-in is restricted to farmers; matching an admin email never grants admin
   access.
3. Password reset email uses PHP `mail()`. On XAMPP for Windows, configure the bundled
   `C:\xampp\sendmail\sendmail.ini` with your provider's SMTP host, port, username, and
   app password. Set `SMTP_FROM` in Apache, for example:
   `SetEnv SMTP_FROM "no-reply@example.com"`. In `C:\xampp\php\php.ini`, set
   `sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"` and configure `SMTP` / `smtp_port`
   if required by your Sendmail setup. Restart Apache and test delivery to an inbox you
   control. Keep all SMTP credentials in XAMPP configuration outside this repository.
4. Visit `http://localhost/crop-irrigation-system/auth/login.php`. Password recovery
   sends one-time links that expire after 30 minutes. Google-only accounts are told to
   continue with Google; existing password accounts and admins can still reset passwords.

If the project uses a different local hostname/path, set `APP_BASE_URL` and
`GOOGLE_REDIRECT_URI` accordingly. Google requires the callback to match exactly.
`config/auth.php` reads environment variables only; it does not load secrets from files
inside the repository.

## Project structure

Matches the architecture document's folder plan exactly:

```
/crop-irrigation-system
├── assets/            CSS, JS, images
├── config/            database.php (PDO connection)
├── includes/          header, footer, navbar/sidebar, auth guard, shared functions
├── auth/               login, logout, change-password
├── dashboard/          live counts, charts, recent activity
├── crops/               crop CRUD (the central entity)
├── irrigation/         irrigation CRUD, linked to a crop
├── fertilizers/         fertilizer CRUD, linked to a crop
├── harvest/             harvest CRUD, linked to a crop
├── reports/             filtered report views + PDF export
├── database/            database.sql
└── index.php             entry point/router
```

## Notable implementation decisions

- **Crop-is-central rule (FR-10):** irrigation, fertilizer, and harvest forms only
  let you pick from a dropdown of *existing* crops — there's no free-text crop entry,
  and the server re-validates the submitted `crop_id` against the database on every
  save, not just the dropdown.
- **Delete behavior (NFR-8):** deleting a crop that still has irrigation, fertilizer,
  or harvest records is blocked with a clear message telling you what to remove first
  (RESTRICT, not silent cascade) — enforced both at the database FK level and in the
  app before the DELETE runs.
- **Security (NFR-1–3):** every query uses PDO prepared statements, all output is
  escaped with `htmlspecialchars()`, passwords are hashed with `password_hash()` /
  verified with `password_verify()`, and every protected page runs through
  `includes/auth.php`, which redirects unauthenticated visitors to the login page.
- **PDF export (FR-18):** `reports/export-pdf.php` renders a clean, print-formatted
  report (project name, report title, generation date, filtered table) and opens the
  browser's print dialog, where "Save as PDF" produces the file. This keeps the
  project dependency-free, in line with NFR-9 (must run on plain XAMPP, no external
  services/Composer packages required). If you'd rather generate PDFs server-side
  without the print dialog, you can drop in a library like Dompdf or mPDF via Composer
  and feed it the same filtered query already built in that file.
- **Visual design:** a farm-ledger palette (leaf green / soil brown / irrigation blue
  on a sage-tinted background) rather than default Bootstrap blue, so it reads as a
  purpose-built agricultural tool rather than a generic admin template.

## Known limitations (by design, per the proposal's scope)

- Two roles only (administrator and farmer). No email verification or "forgot password" (needs a mail server).
- No IoT sensor integration or AI features.
- No automated test suite (add one under §14 of the architecture doc's roadmap if
  your course requires it — PHPUnit against a test database is the natural fit).
