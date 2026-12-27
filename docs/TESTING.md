# Testing record

## Automated checks run during development (PHP 8.3 + MariaDB 10.11)

133 scripted HTTP checks, run six times (with and without PHP `mbstring`), on:
* an **upgraded** database (original schema + `001_farmer_portal.sql`), and
* a **fresh install** from `database/database.sql`.

All passed, with PHP `display_errors` on and **zero** warnings/notices in the server log.
`php -l` was run on every PHP file. A link crawler followed every link reachable from
the farmer dashboard (25 URLs) and the admin dashboard (80 URLs): none were broken.

Covered: admin login and all original admin pages; farmer registration (duplicates, weak
password, reserved name, role injection, honeypot, missing CSRF, registration throttling);
farmer CRUD for crops, irrigation, fertilizer and harvest; **IDOR attempts** (view, edit, delete, move a record onto
another farmer's crop, manipulated ids, SQL text in ids and filters) on crops and records and
reports and PDF export; farmer opening admin pages and admin endpoints; admin opening farmer
pages; CSRF (missing and wrong token, logout by link); deactivated accounts
(including an already open session); session-cookie flags; session fixation; profile and password
changes; the crop delete rule; admin owner assignment; admin password hash unchanged after the migration.

Migration and rollback were also tested: crops, irrigation rows and the admin hash survive the
rollback, and the migration can be applied again afterwards.

## NOT verified in this environment

* Page layout in a real browser (phone / tablet / desktop). The farmer pages reuse the existing
  Bootstrap classes and structure, but nobody has looked at them on a screen yet.
* Windows XAMPP itself (Apache + `.htaccess`). Everything above ran on the PHP built-in server.

## Manual checklist for your XAMPP

1. Back up the database, import `database/migrations/001_farmer_portal.sql`, log in as admin.
2. Register a farmer at `/crop-irrigation-system/auth/register.php`; check the dashboard on a phone-width window.
3. Add a crop, irrigation, fertilizer and harvest record; open Reports and Export PDF.
4. Register a second farmer in a private window; confirm neither sees the other's data, and that
   `.../farmer/crops/view.php?id=<other farmer's id>` says "Crop not found".
5. As admin: Farmers list, deactivate a farmer, confirm that farmer can no longer log in.
