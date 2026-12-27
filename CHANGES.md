# Farmer Portal: change log

This release adds a second kind of user (the **farmer**) to the Crop & Irrigation
Management System. The original administrator panel keeps working unchanged.

## 1. Database changes (all in `database/migrations/001_farmer_portal.sql`)

Nothing is dropped, no row is deleted, and `users.password_hash` is never modified.

| Change | Table | Detail |
|---|---|---|
| Add column `role` | `users` | `ENUM('admin','farmer')`. Existing rows become **admin**. New default is `farmer`. |
| Add column `is_active` | `users` | `TINYINT(1)`, default 1. Admin can deactivate a farmer (they cannot log in). |
| Add columns `last_login_at`, `updated_at` | `users` | Bookkeeping. |
| Add index `idx_users_role` | `users` | |
| **New table** `farmer_profiles` | | 1:1 with `users` (PK = FK `user_id`). Full name, phone, address, municipality, district, province, farm name. `ON DELETE CASCADE`. |
| Add column `user_id` (nullable) | `crops` | **Owner of the crop.** FK to `users(user_id)`, `ON DELETE RESTRICT ON UPDATE CASCADE`, indexed. Existing crops stay `NULL` = "unassigned, admin-managed". |
| **New table** `login_attempts` | | Registration attempts, used for throttling. |

`irrigation`, `fertilizers` and `harvests` have **no** new column. Their owner is
always derived through `crop_id -> crops.user_id`, so ownership cannot drift out of sync.

Rollback: `database/migrations/001_farmer_portal_rollback.sql` (it deletes farmer
accounts and removes crop ownership, but keeps every crop, irrigation, fertilizer
and harvest row). Fresh installs use the updated `database/database.sql`.

## 2. Authorization design

* `includes/auth.php` is **fail-closed**: a page that does not declare a role is
  admin-only. Farmer pages set `$requiredRole = 'farmer';` before including it.
  So every original admin page became safe against farmers without being rewritten.
* The user's role and active flag are read from the database on every request.
  Deactivating a farmer locks them out immediately, even in an open session.
* Farmer pages never trust an id from the browser. Crops are looked up with
  `WHERE crop_id = ? AND user_id = <session farmer>`; irrigation/fertilizer/harvest
  rows are looked up, updated and deleted through a join/subquery on the farmer's
  own crops. A record owned by someone else behaves exactly like one that does not
  exist (same message, nothing revealed).
* The owner of a new crop always comes from the session, never from a form field.

## 3. Security features added

| Area | What was done |
|---|---|
| Passwords | `password_hash()` / `password_verify()`; farmers need 8+ characters with a letter and a number. |
| Session | `includes/session.php`: HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, cookies-only, own cookie name and path, 60 min idle timeout, id regenerated at login and after password change. |
| CSRF | `includes/csrf.php`. Every POST on a protected page is verified centrally in `auth.php`; every form contains `csrfField()`. Login, registration and logout verify it themselves. |
| Logout | POST only, with CSRF token. |
| Throttling | 5 registrations per IP per hour. |
| Open redirect | `safeRedirectPath()` accepts only local paths, and only inside the user's own area. |
| Enumeration | Same message for unknown user / wrong password; the "deactivated" message is shown only after a correct password; dummy hash keeps timing similar. |
| Registration | Role fixed to `farmer` on the server; honeypot field; reserved usernames (admin, root, ...); duplicate-key race handled. |
| Profile | Username/email change needs the current password; role and active flag cannot be changed from any farmer form. |
| Files | `.htaccess` in `includes/`, `config/`, `database/` blocks direct downloads (for example `database.sql`). |

## 4. New files

* `auth/register.php`; `includes/session.php`, `csrf.php`, `throttle.php`, `auth_core.php`, `farmer.php`, `nepal_locations.php`, `sidebar_farmer.php`
* `farmer/dashboard.php`, `farmer/profile.php`
* `farmer/crops|irrigation|fertilizers|harvest/` (`index, add, view, edit, delete` each)
* `farmer/reports/` (`crops, irrigation, fertilizers, harvest, export-pdf, _report_tabs`)
* `admin/farmers/index.php`, `view.php`, `toggle.php`
* `database/migrations/001_farmer_portal.sql` and `..._rollback.sql`

## 5. Modified existing files

* `includes/auth.php`, `header.php`, `sidebar.php`, `functions.php` (role-aware guard and layout, helpers, `mb_*` fallbacks)
* `auth/login.php` (username **or** email, active check, role-aware redirect), `logout.php` (POST + CSRF), `change-password.php` (CSRF, session id refresh), `index.php`
* Every existing form (15 forms in `crops/`, `irrigation/`, `fertilizers/`, `harvest/`): one hidden CSRF field added
* `crops/index|add|edit|view.php`: Owner column / filter / optional owner dropdown
* `irrigation|fertilizers|harvest/index.php`: Owner column
* `dashboard/index.php`: Farmers tile
* `assets/css/style.css`: small additions only (existing look reused)
* `database/database.sql`: final schema for fresh installs; the admin password hash now really matches `admin123`

## 6. Behaviour notes

* A farmer can delete a crop only when it has no irrigation, fertilizer or harvest records (same rule as the admin).
* Farmers are active immediately after registration (no email verification: plain XAMPP has no mail server).
* The sign-up form asks only for name, email, username and password; address and farm details are completed in **My Profile**.
* After registering, the farmer is logged in automatically.
