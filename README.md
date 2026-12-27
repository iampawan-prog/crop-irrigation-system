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

## Default login (fresh installs only)

| Username | Password |
|---|---|
| `admin` | `admin123` |

Change it after your first login. Upgraded installations keep their existing administrator password.
