# Comprehensive Oracle DBMS Showcase & Multi-Language Integration Guide

## 1. Project Overview & Architecture

This project is a full-featured **Library Management System** engineered specifically to demonstrate **Oracle Database Management System (DBMS)** concepts and **PL/SQL** features. The database engine handles all data integrity, triggers, transactional routines, and business rules, while a **3-tier web architecture** provides an intuitive user interface.

```
┌────────────────────────────────────────────────────────────────────────┐
│                        PRESENTATION LAYER                              │
│         Bootstrap 5 UI + Vanilla JavaScript (Fetch API / JSON)         │
└──────────────────────────────────┬─────────────────────────────────────┘
                                   │ HTTP POST (JSON Payload)
                                   ▼
┌────────────────────────────────────────────────────────────────────────┐
│                        APPLICATION LAYER                               │
│        PHP 8 Web Server (XAMPP Apache) + OCI8 Oracle Extension         │
│     - Parameter Binding (`oci_bind_by_name`)                           │
│     - Session Auth & Role Security Guards                              │
└──────────────────────────────────┬─────────────────────────────────────┘
                                   │ OCI8 Native Protocol (TCP/IP:1521)
                                   ▼
┌────────────────────────────────────────────────────────────────────────┐
│                          DATABASE LAYER                                │
│                   Oracle Database 19c / XE Engine                      │
│     - Relational Schema (BCNF, Integrity Constraints)                  │
│     - PL/SQL Triggers & Sequences (Auto-PKs, Audit Logs, Auto-Fines)   │
│     - PL/SQL Stored Procedures (Transactions, SAVEPOINT, ROLLBACK)     │
│     - Oracle Views & Data Control (DCL Roles & Grants)                 │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 2. Oracle DBMS Features & Code Mapping

Every core concept taught in advanced database systems is implemented directly within Oracle SQL/PL/SQL and mapped to frontend features:

### A. Schema Normalization & ER Modeling (BCNF)
- **Concept**: Entities are normalized up to **Boyce-Codd Normal Form (BCNF)** to eliminate insert, update, and delete anomalies.
- **Implementation**:
  - `category`: Extracted from books to prevent category-name redundancy and duplicate fine policies.
  - `book` vs. `book_copy`: Decouples title metadata (author, publisher, price) from physical items (barcode, availability status).
  - `book_loan`: M:N resolution table connecting `library_member` and `book_copy`.
  - `fine`: 1:1 optional extension table linked directly to returned loans.
  - `library_user` vs. `library_member`: 1:1 optional link allowing members to optionally have staff/login accounts.

### B. Integrity Constraints & Validation Rules
- **Concept**: Enforces domain integrity, entity integrity, and referential integrity directly inside the database engine.
- **Code Reference**: [sql/01_schema.sql](file:///c:/xampp/htdocs/library-system/sql/01_schema.sql)
- **Examples**:
  - `CHECK (fine_per_day >= 0)` & `CHECK (max_loan_days BETWEEN 1 AND 90)` on `category`.
  - `CHECK (gender IN ('Male','Female','Other'))` on `library_member`.
  - `CHECK (status IN ('AVAILABLE','ON_LOAN','LOST','RETIRED'))` on `book_copy`.
  - `UNIQUE (book_id, copy_no)` constraint on `book_copy` preventing duplicate copy numbers under the same title.
  - `FOREIGN KEY (...) REFERENCES ...` enforcing cascading constraints across all relationships.

### C. Sequences & Auto-Primary Key Generation
- **Concept**: Oracle sequence generators supply unique, cacheable numeric primary keys independently of table operations.
- **Code Reference**: [sql/01_schema.sql](file:///c:/xampp/htdocs/library-system/sql/01_schema.sql#L161-L168)
- **Sequences**: `seq_user_id`, `seq_member_id`, `seq_book_id`, `seq_copy_id`, `seq_loan_id`, `seq_fine_id`, `seq_res_id`, `seq_audit_id`.

### D. PL/SQL Triggers (BEFORE & AFTER Execution Hooks)
- **Concept**: Event-driven PL/SQL routines executed automatically by Oracle in response to `INSERT`, `UPDATE`, or `DELETE` events.
- **Code Reference**: [sql/03_triggers.sql](file:///c:/xampp/htdocs/library-system/sql/03_triggers.sql)
- **Trigger Highlights**:
  1. `trg_user_pk`, `trg_member_pk`, `trg_book_pk`, `trg_copy_pk`, `trg_loan_pk`, `trg_fine_pk`: **BEFORE INSERT** triggers auto-populating `:NEW.id` from Oracle sequences.
  2. `trg_copy_autono`: **BEFORE INSERT** trigger on `book_copy`. Calculates `copy_no = MAX(copy_no) + 1` and formats a barcode string (`BK<book_id>-<copy_no>`).
  3. `trg_loan_audit`: **AFTER INSERT OR UPDATE OR DELETE** trigger on `book_loan`. Automatically records all transactional changes into `loan_audit` with system timestamp (`SYSDATE`) and db user (`USER`).
  4. `trg_copy_status_sync`: **AFTER INSERT/UPDATE/DELETE** trigger on `book_loan`. Automatically transitions copy status between `'AVAILABLE'` and `'ON_LOAN'`.
  5. `trg_fine_on_return`: **AFTER UPDATE OF return_date** trigger on `book_loan`. Automatically checks if `return_date > due_date`, looks up category fine rate, and inserts a `fine` record.
  6. `trg_reservation_rule`: **BEFORE INSERT** trigger on `reservation`. Checks if any copy is available and raises a user-defined application exception (`RAISE_APPLICATION_ERROR(-20001, ...)`) to reject illegal reservations.

### E. PL/SQL Stored Procedures & ACID Transactions
- **Concept**: Server-side PL/SQL procedures encapsulating complex multi-step workflows with strict transaction control (`SAVEPOINT`, `ROLLBACK`, `COMMIT`).
- **Code Reference**: [sql/04_procedures.sql](file:///c:/xampp/htdocs/library-system/sql/04_procedures.sql)
- **Procedures**:
  - `p_issue_loan(p_member_id, p_copy_id, p_staff_id, OUT p_loan_id, OUT p_status)`: Validates member status, sets `SAVEPOINT sp_issue`, calculates category loan duration, inserts loan, and issues `COMMIT`.
  - `p_return_loan(p_loan_id, OUT p_status)`: Sets return timestamp, allowing triggers to process status sync, audit logging, and fine calculation atomically.
  - `p_pay_fine(p_fine_id, OUT p_status)`: Marks fine paid (`paid='Y'`, `paid_date=SYSDATE`).
  - `p_cancel_reservation(p_res_id, OUT p_status)`: Updates reservation status to `CANCELLED`.

### F. Data Abstraction & Oracle Views
- **Concept**: Virtual tables defined by stored queries that hide underlying join complexity and enforce column-level security.
- **Code Reference**: [sql/02_views.sql](file:///c:/xampp/htdocs/library-system/sql/02_views.sql) & [views_demo.php](file:///c:/xampp/htdocs/library-system/views_demo.php)
- **Views Implemented**:
  - `v_available_books`: Shows only copies with status `'AVAILABLE'`.
  - `v_book_stock`: Aggregates total, available, and on-loan copies per title.
  - `v_overdue_loans`: Filters active loans past `due_date` and calculates `days_overdue`.
  - `v_member_loan_history`: Combines member loan records and derives status flags.
  - `v_outstanding_fines`: Shows unpaid fines alongside member and book details.
  - `v_catalogue`: Security view created `WITH READ ONLY` hiding cost and staff information.

### G. Relational Algebra & Live Join Showcase
- **Concept**: Live interactive page demonstrating foundational relational database operations.
- **Code Reference**: [concepts.php](file:///c:/xampp/htdocs/library-system/concepts.php)
- **Operators Showcased**:
  - **Selection ($\sigma$)**: `SELECT * FROM book WHERE price > 50`
  - **Projection ($\pi$)**: `SELECT title, author FROM book`
  - **Cartesian Product ($\times$)**: `SELECT c.category_name, b.title FROM category c CROSS JOIN book b`
  - **Theta Join ($\theta$)**: `SELECT ... FROM book b JOIN category cat ON b.price > cat.fine_per_day`
  - **Inner Join ($\bowtie$)**: `library_member JOIN book_loan JOIN book_copy JOIN book`
  - **Left / Right / Self / Natural Joins**: Interactive tabs running live against Oracle.

### H. Data Control Language (DCL) & Security Roles
- **Concept**: Database-level security and access control via Oracle roles and table grants.
- **Code Reference**: [sql/05_roles.sql](file:///c:/xampp/htdocs/library-system/sql/05_roles.sql) & [roles.php](file:///c:/xampp/htdocs/library-system/roles.php)
- **Roles**:
  - `LIB_ADMIN_ROLE`: Full `SELECT`, `INSERT`, `UPDATE`, `DELETE` privileges + procedure execution.
  - `LIB_LIBRARIAN_ROLE`: Data entry and operational privileges on books, loans, fines, reservations.
  - `LIB_MEMBER_ROLE`: Read-only access (`SELECT` on `v_catalogue` and `v_available_books`).

---

## 3. Multi-Language Integration Flow

Understanding how **JavaScript**, **PHP**, and **Oracle PL/SQL** work together is crucial for explaining this application during presentations.

### Complete Life-Cycle of an Operation (e.g., "Issue a Book Loan")

```
┌────────────────────────────────────────────────────────────────────────┐
│ STEP 1: FRONTEND INTERACTION (JavaScript / HTML5)                     │
│ User fills out the modal form on `loans.php` and clicks "Issue Loan".  │
│ JavaScript intercepts `submit` event, reads inputs into JSON:         │
│ { member_id: 1, copy_id: 4 }                                          │
│ Sends HTTP POST via Fetch API to `ajax/issue_loan.php`.                │
└──────────────────────────────────┬─────────────────────────────────────┘
                                   │ HTTP POST (application/json)
                                   ▼
┌────────────────────────────────────────────────────────────────────────┐
│ STEP 2: BACKEND CONTROLLER & GUARD (PHP 8 + OCI8)                      │
│ `ajax/issue_loan.php` calls `ajax_require_role('ADMIN','LIBRARIAN')`. │
│ PHP opens an OCI connection via `db()` using `oci_connect()`.         │
│ Calls helper `call_proc('p_issue_loan', $in, $outs)`.                 │
│ `oci_bind_by_name()` binds IN and OUT parameters by reference to       │
│ prevent SQL injection and enable stored procedure output retrieval.    │
└──────────────────────────────────┬─────────────────────────────────────┘
                                   │ OCI Stored Procedure Execution
                                   ▼
┌────────────────────────────────────────────────────────────────────────┐
│ STEP 3: ORACLE ENGINE EXECUTION (PL/SQL + Triggers)                   │
│ 1. Procedure `p_issue_loan` executes inside Oracle.                   │
│ 2. `SAVEPOINT sp_issue` is established.                                │
│ 3. Executes `INSERT INTO book_loan (...)`.                            │
│ 4. Oracle fires `trg_loan_pk` (BEFORE INSERT) → fetches `seq_loan_id`.│
│ 5. Oracle fires `trg_copy_status_sync` (AFTER INSERT) → updates copy  │
│    status in `book_copy` to `'ON_LOAN'`.                               │
│ 6. Oracle fires `trg_loan_audit` (AFTER INSERT) → writes audit log     │
│    into `loan_audit`.                                                 │
│ 7. Procedure executes `COMMIT`.                                       │
└──────────────────────────────────┬─────────────────────────────────────┘
                                   │ Procedure returns OUT status: "OK"
                                   ▼
┌────────────────────────────────────────────────────────────────────────┐
│ STEP 4: RESPONSE & UI UPDATE (PHP → JS Toast & Reload)                 │
│ PHP receives OUT status, formats JSON:                                │
│ { success: true, message: "Loan issued successfully!" }                │
│ JavaScript receives JSON response, triggers Toast notification, and     │
│ reloads page table to reflect updated database state dynamically.      │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 4. Full CRUD Operations Summary Matrix

| Entity | CREATE (INSERT) | READ (SELECT / VIEW) | UPDATE | DELETE | Key DBMS Highlights |
|--------|----------------|----------------------|--------|--------|---------------------|
| **Categories** | `ajax/add_category.php` | `categories.php` | `ajax/edit_category.php` | `ajax/delete_category.php` | Enforces `CHECK` constraints & `UNIQUE` category names. |
| **Book Titles** | `ajax/add_book.php` | `books.php` & `v_book_stock` | `ajax/edit_book.php` | `ajax/delete_book.php` | 1:N relationship with copies; `FOREIGN KEY` protection. |
| **Book Copies** | `ajax/add_copy.php` | `copies.php` | `ajax/update_copy_status.php` | `ajax/delete_copy.php` | Triggers `trg_copy_pk` & `trg_copy_autono` generate barcode `BK<b_id>-<c_no>`. |
| **Members** | `ajax/add_member.php` | `members.php` | `ajax/edit_member.php` | `ajax/delete_member.php` | Aggregation queries with `LEFT JOIN` & `GROUP BY`. |
| **Loans** | `ajax/issue_loan.php` | `loans.php` & `v_overdue_loans` | `ajax/return_loan.php` | Automatic cleanup | PL/SQL procedure `p_issue_loan` with `SAVEPOINT` + `COMMIT`. |
| **Fines** | Auto via trigger | `fines.php` & `v_outstanding_fines` | `ajax/pay_fine.php` | N/A | Calculated by trigger `trg_fine_on_return` upon late loan return. |
| **Reservations**| `ajax/reserve.php` | `reservations.php` | `ajax/cancel_reservation.php` | N/A | Validated by trigger `trg_reservation_rule` via `RAISE_APPLICATION_ERROR`. |
| **Audit Logs** | Auto via trigger | `audit.php` | Read-only | N/A | Captured by trigger `trg_loan_audit` on all `book_loan` DML events. |
| **User Accounts**| `ajax/add_user.php` | `roles.php` | `ajax/edit_user.php` | `ajax/delete_user.php` | Demonstrates Oracle DCL roles (`ADMIN`, `LIBRARIAN`, `MEMBER`). |

---

## 5. Summary & Educational Takeaway

This project demonstrates how Oracle SQL and PL/SQL serve as a self-contained, highly secure, and business-logic-enforcing database system. By offloading primary key generation, audit logging, status synchronization, and transaction rollback to Oracle triggers and stored procedures, the application layer remains clean, modular, and secure against race conditions or inconsistent data states.
