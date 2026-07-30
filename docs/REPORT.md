# Library Management System — DBMS Course Project Report

A complete **Library Management System** built with **Oracle SQL + PL/SQL** on the database side and **PHP (XAMPP) + Bootstrap 5 + AJAX** on the front end. Every major topic from the DBMS course is implemented in a real, working feature — not just a slide.

---

## 1. Technology Stack

| Layer | Technology | Why |
|-------|-----------|-----|
| Database | **Oracle Database XE / 19c** | Matches the course's PL/SQL syntax (triggers `:NEW/:OLD`, procedures, `CREATE ROLE`, `SAVEPOINT`). |
| Web server / language | **XAMPP (Apache) + PHP 8** | Localhost dev, ships with the native `oci8_19` Oracle driver. |
| DB driver | **PHP OCI8** (`php_oci8_19.dll`) | Connects PHP to Oracle SQL and executes PL/SQL stored procedures with parameter binding (`oci_bind_by_name`). |
| Frontend | **Bootstrap 5 & Bootstrap Icons** | Responsive UI, AJAX interactions, modals, toasts. |
| AJAX | Vanilla JS (`fetch`) → JSON endpoints | Asynchronous CRUD interactions without full page reloads. |

---

## 2. Topic → Implementation Map (viva presentation checklist)

| # | Course Topic | Lecture Reference | Implementation in Project |
|---|--------------|-------------------|---------------------------|
| 1 | **ER model & relationships** (1:1, 1:N, M:N) | ER_Model | `sql/01_schema.sql` — 9 normalized tables. 1:N: `category→book`, `book→book_copy`. M:N: `member↔book_copy` via `book_loan`. |
| 2 | **Relational Algebra** ($\sigma$, $\pi$, $\times$, $\theta$/equi/natural) | Relational_Algebra | `concepts.php` — live demos: $\sigma = \text{WHERE price>50}$, $\pi = \text{SELECT title,author}$, $\times = \text{CROSS JOIN}$. |
| 3 | **Normalization (1NF→BCNF)** | Normalisation | Splitting `book` and `book_copy` removes title redundancy. `category` normalizes loan rules and fine rates. |
| 4 | **Integrity Constraints** (PK, FK, NOT NULL, UNIQUE, CHECK, DEFAULT) | Roles,integrity | `CHECK (fine_per_day >= 0)`, `CHECK (max_loan_days BETWEEN 1 AND 90)`, `UNIQUE (book_id, copy_no)`. |
| 5 | **DML & Full CRUD Operations** (INSERT, SELECT, UPDATE, DELETE) | DML lecture | Full CRUD across Categories (`categories.php`), Books (`books.php`), Members (`members.php`), Copies (`copies.php`), Users (`roles.php`). |
| 6 | **Joins** (INNER, LEFT/RIGHT/FULL OUTER, CROSS, SELF, NATURAL, USING, ON) | Joins lecture | `concepts.php` runs every join live. Reports & dashboards combine aggregates via `LEFT JOIN` + `GROUP BY`. |
| 7 | **Views** | View in DBMS | `sql/02_views.sql` (6 views) + `views_demo.php`. Includes `v_catalogue` defined `WITH READ ONLY` for security. |
| 8 | **Roles & Privileges** (CREATE ROLE, GRANT, REVOKE) | Roles,integrity | `sql/05_roles.sql` defines `lib_admin_role`, `lib_librarian_role`, `lib_member_role`. Mirrored in PHP via `require_role()`. |
| 9 | **Transactions & ACID** (COMMIT/ROLLBACK/SAVEPOINT) | Roles,integrity | `sql/04_procedures.sql` — `p_issue_loan()` and `p_return_loan()` use `SAVEPOINT` + `ROLLBACK` on error, `COMMIT` on success. |
| 10 | **Triggers** (BEFORE/AFTER × INSERT/UPDATE/DELETE, :NEW/:OLD) | Trigger & Procedure | `sql/03_triggers.sql` — 6 triggers: PK auto-filling, barcode generator (`trg_copy_autono`), **audit log** (`trg_loan_audit`), copy-status sync, **auto-fine on late return**, reservation validation (`RAISE_APPLICATION_ERROR`). |
| 11 | **Stored Procedures** (CREATE/EXEC, reusable logic) | Trigger & Procedure | `sql/04_procedures.sql` — `p_issue_loan`, `p_return_loan`, `p_pay_fine`, `p_cancel_reservation`. Called via PHP OCI8. |

---

## 3. Detailed Oracle Showcase & Architecture Document

For a thorough, step-by-step breakdown of how Oracle features integrate with PHP and JavaScript, refer to:
👉 **[docs/DBMS_ORACLE_SHOWCASE.md](file:///c:/xampp/htdocs/library-system/docs/DBMS_ORACLE_SHOWCASE.md)**

---

## 4. Summary of Application Pages & Endpoints

| Page | Purpose | Main Operations / Features Shown |
|------|---------|----------------------------------|
| `login.php` | Authentication & Roles | SHA1 login, session guards |
| `dashboard.php` | KPI Overview | Real-time aggregation joins |
| `books.php` | Title Management | **INSERT / SELECT / UPDATE / DELETE** Books |
| `categories.php` | Category Policy Management | **INSERT / SELECT / UPDATE / DELETE** Categories & CHECK constraints |
| `copies.php` | Physical Copy Management | **INSERT / SELECT / UPDATE / DELETE** Copies + Barcode Triggers |
| `members.php` | Member Records | **INSERT / SELECT / UPDATE / DELETE** Members |
| `loans.php` | Active & Returned Loans | PL/SQL Stored Procedures & Triggers |
| `fines.php` | Outstanding & Paid Fines | Trigger-driven fine auto-generation (`trg_fine_on_return`) |
| `reservations.php` | Unavailable Book Holds | Trigger validation (`trg_reservation_rule` exception) |
| `audit.php` | Transaction History Log | Trigger audit trail (`trg_loan_audit`) |
| `concepts.php` | Relational Algebra Demos | Live execution of Joins, Projection, Selection |
| `views_demo.php` | Oracle Virtual Tables | Browse virtual view datasets |
| `roles.php` | DCL Security & User Accounts | **INSERT / SELECT / UPDATE / DELETE** User Accounts & Oracle Roles |

---

## 5. How to Demo to Your Examiner

1. **Login as `admin` / `admin123`**.
2. **Categories (`categories.php`)**: Click **Add Category**, fill in policy settings, then click **Edit** or **Delete** to demonstrate DML + Integrity Constraints.
3. **Books & Copies (`books.php` & `copies.php`)**: Click **Add Book**, specify initial copy count → verify that Oracle triggers auto-generate copy numbers and barcodes (`BK<id>-<no>`). Test **Edit Book** and **Delete Copy**.
4. **Loans (`loans.php`)**: Issue a loan for a member → show how PL/SQL procedure `p_issue_loan` establishes a `SAVEPOINT`, checks availability, inserts loan, syncs copy status to `ON_LOAN`, and writes an entry into **Audit Log** (`audit.php`).
5. **DBMS Concepts (`concepts.php`)**: Click join tabs to execute live Oracle SQL queries demonstrating INNER, LEFT, RIGHT, SELF, CROSS, and NATURAL joins.
6. **Role Access (`roles.php` & login as `member`)**: Show how ADMIN can manage user accounts (`ajax/add_user.php`, `ajax/edit_user.php`), then log out and log in as `member` / `member123` to show read-only interface controls.

---

## 6. File Map

```
library-system/
├─ config/        db.php (OCI8 connection & query binding), config.php (session/auth/helpers)
├─ includes/      header.php, footer.php
├─ pages & root/  dashboard, books, categories, copies, members, loans, fines,
│                 reservations, audit, concepts, views_demo, roles, login
├─ ajax/          add_category, edit_category, delete_category,
│                 add_book, edit_book, delete_book,
│                 add_member, edit_member, delete_member,
│                 add_copy, update_copy_status, delete_copy,
│                 add_user, edit_user, delete_user,
│                 issue_loan, return_loan, pay_fine, reserve, cancel_reservation
├─ assets/        css/style.css, js/app.js
├─ sql/           01_schema → 06_seed_and_demos
└─ docs/          DBMS_ORACLE_SHOWCASE.md, REPORT.md
```

— End of report —
