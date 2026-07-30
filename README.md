# Library Management System — Setup Guide

> **Stack:** Oracle Database XE + XAMPP (Apache + PHP with OCI8) + Bootstrap 5 + AJAX.
> This guide gets you from zero to a running app on `http://localhost/library-system/`.

---

## Step 1 — Install Oracle Database XE

1. Download **Oracle Database XE 21c** (free) from oracle.com.
2. Install it. Remember the **SYS / SYSTEM password** you set during install
   (e.g. `oracle`).
3. The default pluggable service name is **`XEPDB1`**. Confirm the listener is running:
   - Windows Services → `OracleOraDB21Home1TNSListener` should be *Running*.

<details>
<summary>Don't want XE? Use the online Oracle Apex (free, no install) instead</summary>

Create a free workspace at https://apex.oracle.com → SQL Workshop → SQL Scripts,
and upload the `sql/*.sql` files there. You won't be able to use PHP then — use the
Apex web interface for the demo.
</details>

---

## Step 2 — Install XAMPP

1. Download XAMPP from https://www.apachefriends.org and install to `C:\xampp`.
2. Open `C:\xampp\php\php.ini` in a text editor.
3. Find the extensions section and **uncomment** (remove the leading `;`):
   ```ini
   extension=oci8_19
   ; (on very old XAMPP the line may read: extension=php_oci8_19.dll)
   ```
4. Save and **restart Apache** from the XAMPP Control Panel (Stop → Start).

To verify the driver is loaded, create `C:\xampp\htdocs\phpinfo.php` with
`<?php phpinfo();` and visit `http://localhost/phpinfo.php` — search the page for **oci8**.

---

## Step 3 — Create the database schema

Open **SQL Developer** (or `sqlplus system/<password>@//localhost:1521/XEPDB1`) and run the
scripts **in order**:

```text
sql/01_schema.sql        tables, constraints, sequences
sql/02_views.sql         views
sql/03_triggers.sql      triggers
sql/04_procedures.sql    stored procedures
sql/05_roles.sql         roles & grants   (run as SYSTEM / a DBA user)
sql/06_seed_and_demos.sql sample data + demo queries
```

> In SQL Developer: open each `.sql` file → press **F5** (Run as Script). Run `05_roles.sql`
> while connected as **SYSTEM** so the `CREATE ROLE` statements succeed.

---

## Step 4 — Configure the PHP connection

Edit **`config/db.php`** and set these four constants to match your Oracle:

```php
define('DB_HOST',    'localhost');
define('DB_PORT',    '1521');
define('DB_SERVICE', 'XEPDB1');          // or 'XE' for older installs
define('DB_USER',    'system');          // schema that owns the tables
define('DB_PASS',    'oracle');          // ← your SYSTEM password
```

(If you created a dedicated Oracle user that owns the tables, use that instead of `system`.)

---

## Step 5 — Put the project in htdocs and run

1. Copy the whole `library-system` folder into `C:\xampp\htdocs\`.
2. Make sure Apache is running in the XAMPP Control Panel.
3. Open **http://localhost/library-system/login.php**
4. Login with one of the demo accounts:

| Username   | Password        | Role      |
|------------|-----------------|-----------|
| `admin`    | `admin123`      | ADMIN     |
| `librarian`| `librarian123`  | LIBRARIAN |
| `member`   | `member123`     | MEMBER    |

---

## Step 6 — Try the showcase flow

1. **Dashboard** — KPIs and a Chart.js bar chart (built from joins).
2. **Books → Add Book** — creates a title + N copies (triggers auto-fill PK, copy_no, barcode).
3. **Loans → Issue Book** — calls the `issue_book` procedure; a trigger marks the copy ON_LOAN and
   writes an audit row.
4. **Loans → Return** — calls `return_book`; if late, the trigger auto-creates a fine (check **Fines**).
5. **Audit Log** — see every INSERT/UPDATE/DELETE recorded by the trigger.
6. **DBMS Concepts** — live INNER/LEFT/RIGHT/SELF/CROSS/NATURAL joins + σ/π demos.
7. **Views Demo** — browse the 6 virtual tables.
8. **Roles & Access** (admin only) — see the three roles and their privileges.

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| *OCI8 extension not loaded* | Uncomment `extension=oci8_19` in `php.ini`, restart Apache. |
| *Oracle connection failed* | Check `DB_USER/DB_PASS/DB_SERVICE` in `config/db.php`; confirm the listener service is running. |
| *ORA-12154 / TNS error* | Service name wrong. Try `XE` instead of `XEPDB1`, or check `lsnrctl status`. |
| *ORA-01031 insufficient privileges on CREATE ROLE* | Run `05_roles.sql` connected as SYSTEM. |
| *Login fails* | Re-run `06_seed_and_demos.sql` to refresh the demo users, or check the SHA1 hashes match. |
| *Buttons do nothing* | Open browser DevTools → Network tab; the AJAX call needs Apache running and the project under `htdocs`. |

---

## Project structure

```
library-system/
├─ config/    db.php, config.php
├─ includes/  header.php, footer.php
├─ ajax/      JSON endpoints (issue/return/pay/reserve/add_*)
├─ assets/    css/style.css, js/app.js
├─ sql/       01_schema … 06_seed_and_demos
├─ docs/      REPORT.md (topic→implementation mapping)
├─ *.php      login, dashboard, books, copies, members, loans,
│             fines, reservations, audit, concepts, views_demo, roles
└─ README.md  (this file)
```
