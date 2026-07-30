-- =====================================================================
--  LIBRARY MANAGEMENT SYSTEM  -  VIEWS
--  Topic: Views (virtual tables, security, hiding columns, simplifying
--  complex joins). Run AFTER 01_schema.sql.
-- =====================================================================

-- 1. Available copies only (hides ON_LOAN / LOST / RETIRED rows)
CREATE OR REPLACE VIEW v_available_books AS
SELECT b.book_id, b.title, b.author, c.copy_id, c.copy_no, c.barcode,
       cat.category_name
FROM   book b
       JOIN book_copy c  ON b.book_id = c.book_id
       JOIN category cat ON b.category_id = cat.category_id
WHERE  c.status = 'AVAILABLE'
WITH READ ONLY;

-- 2. Title stock summary (aggregation through a view)
CREATE OR REPLACE VIEW v_book_stock AS
SELECT b.book_id, b.title, b.author, cat.category_name,
       COUNT(c.copy_id)                                   AS total_copies,
       SUM(CASE WHEN c.status='AVAILABLE' THEN 1 ELSE 0 END) AS available_copies,
       SUM(CASE WHEN c.status='ON_LOAN'   THEN 1 ELSE 0 END) AS on_loan_copies
FROM   book b
       JOIN category cat ON b.category_id = cat.category_id
       LEFT JOIN book_copy c ON b.book_id = c.book_id
GROUP  BY b.book_id, b.title, b.author, cat.category_name;

-- 3. Overdue loans (members who passed due_date without returning)
CREATE OR REPLACE VIEW v_overdue_loans AS
SELECT l.loan_id, m.full_name AS member_name, m.email,
       b.title, l.issue_date, l.due_date,
       (SYSDATE - l.due_date) AS days_overdue
FROM   book_loan l
       JOIN library_member m ON l.member_id = m.member_id
       JOIN book_copy c      ON l.copy_id   = c.copy_id
       JOIN book b           ON c.book_id   = b.book_id
WHERE  l.return_date IS NULL
  AND  l.due_date   < SYSDATE;

-- 4. Member loan history (simple, hides staff/internal columns)
CREATE OR REPLACE VIEW v_member_loan_history AS
SELECT l.loan_id, m.member_id, m.full_name, b.title, l.issue_date, l.due_date, l.return_date,
       CASE WHEN l.return_date IS NULL AND l.due_date < SYSDATE THEN 'OVERDUE'
            WHEN l.return_date IS NULL THEN 'ON_LOAN'
            ELSE 'RETURNED' END AS status
FROM   book_loan l
       JOIN library_member m ON l.member_id = m.member_id
       JOIN book_copy c      ON l.copy_id   = c.copy_id
       JOIN book b           ON c.book_id   = b.book_id;

-- 5. Outstanding fines (only unpaid, positive amount)
CREATE OR REPLACE VIEW v_outstanding_fines AS
SELECT f.fine_id, m.full_name AS member_name, m.email,
       b.title, f.amount, f.fine_date, l.due_date, l.return_date
FROM   fine f
       JOIN book_loan l       ON f.loan_id = l.loan_id
       JOIN library_member m  ON l.member_id = m.member_id
       JOIN book_copy c       ON l.copy_id = c.copy_id
       JOIN book b            ON c.book_id = b.book_id
WHERE  f.paid = 'N';

-- 6. Public book catalogue (security view: hides price & staff columns)
CREATE OR REPLACE VIEW v_catalogue AS
SELECT b.title, b.author, b.publisher, b.isbn, cat.category_name
FROM   book b JOIN category cat ON b.category_id = cat.category_id
WITH READ ONLY;

-- 7. Aggregated Category Summary Report
CREATE OR REPLACE VIEW v_category_report AS
SELECT c.category_id,
       c.category_name,
       c.max_loan_days,
       c.fine_per_day,
       COUNT(DISTINCT b.book_id) AS total_titles,
       COUNT(DISTINCT bc.copy_id) AS total_copies,
       SUM(CASE WHEN bc.status = 'AVAILABLE' THEN 1 ELSE 0 END) AS available_copies,
       SUM(CASE WHEN bc.status = 'ON_LOAN' THEN 1 ELSE 0 END) AS active_loans
FROM category c
LEFT JOIN book b ON c.category_id = b.category_id
LEFT JOIN book_copy bc ON b.book_id = bc.book_id
GROUP BY c.category_id, c.category_name, c.max_loan_days, c.fine_per_day;

-- 8. Aggregated Member Activity Report
CREATE OR REPLACE VIEW v_member_activity_report AS
SELECT m.member_id,
       m.full_name,
       m.email,
       m.status AS account_status,
       COUNT(DISTINCT l.loan_id) AS total_loans,
       SUM(CASE WHEN l.return_date IS NULL THEN 1 ELSE 0 END) AS active_loans,
       COUNT(DISTINCT f.fine_id) AS total_fines,
       NVL(SUM(f.amount), 0) AS total_fine_amount,
       NVL(SUM(CASE WHEN f.paid = 'Y' THEN f.amount ELSE 0 END), 0) AS paid_fine_amount,
       NVL(SUM(CASE WHEN f.paid = 'N' THEN f.amount ELSE 0 END), 0) AS unpaid_fine_amount
FROM library_member m
LEFT JOIN book_loan l ON m.member_id = l.member_id
LEFT JOIN fine f ON l.loan_id = f.loan_id
GROUP BY m.member_id, m.full_name, m.email, m.status;

-- 9. Aggregated Financial Summary View
CREATE OR REPLACE VIEW v_financial_summary AS
SELECT COUNT(f.fine_id) AS total_fine_records,
       NVL(SUM(f.amount), 0) AS gross_fines,
       NVL(SUM(CASE WHEN f.paid = 'Y' THEN f.amount ELSE 0 END), 0) AS collected_fines,
       NVL(SUM(CASE WHEN f.paid = 'N' THEN f.amount ELSE 0 END), 0) AS outstanding_fines
FROM fine f;

PROMPT Views created successfully.
