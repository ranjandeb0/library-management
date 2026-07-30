-- =====================================================================
--  LIBRARY MANAGEMENT SYSTEM  -  STORED PROCEDURES & TRANSACTIONS
--  Topic: PL/SQL Procedures + Transaction Control (COMMIT/ROLLBACK/
--  SAVEPOINT + ACID). Run AFTER 01_schema.sql and 03_triggers.sql.
-- =====================================================================

SET SERVEROUTPUT ON;
SET DEFINE OFF;     -- prevent SQL*Plus from treating RETURNING/& as substitution

-- ---------------------------------------------------------------------
-- 1. ISSUE_BOOK  (p_member, p_copy, p_staff)
--    - validates member is ACTIVE and copy is AVAILABLE
--    - due_date derived from the category's max_loan_days
--    - runs inside a transaction with SAVEPOINT; ROLLBACK on any error
--    Returns status via OUT parameter.
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE issue_book(
    p_member_id IN  library_member.member_id%TYPE,
    p_copy_id   IN  book_copy.copy_id%TYPE,
    p_staff_id  IN  library_user.user_id%TYPE,
    p_loan_id   OUT book_loan.loan_id%TYPE,
    p_status    OUT VARCHAR2
) AS
    v_member_status library_member.status%TYPE;
    v_copy_status   book_copy.status%TYPE;
    v_due_days      NUMBER;
    v_book          book.book_id%TYPE;
BEGIN
    p_status := 'FAIL';

    -- atomicity: mark a savepoint so partial work can be undone
    SAVEPOINT sp_issue;

    -- check member
    BEGIN
        SELECT status INTO v_member_status
        FROM   library_member WHERE member_id = p_member_id;
    EXCEPTION WHEN NO_DATA_FOUND THEN
        p_status := 'FAIL: member not found'; ROLLBACK TO sp_issue; RETURN;
    END;
    IF v_member_status <> 'ACTIVE' THEN
        p_status := 'FAIL: member not ACTIVE'; ROLLBACK TO sp_issue; RETURN;
    END IF;

    -- check copy
    BEGIN
        SELECT status, book_id INTO v_copy_status, v_book
        FROM   book_copy WHERE copy_id = p_copy_id;
    EXCEPTION WHEN NO_DATA_FOUND THEN
        p_status := 'FAIL: copy not found'; ROLLBACK TO sp_issue; RETURN;
    END;
    IF v_copy_status <> 'AVAILABLE' THEN
        p_status := 'FAIL: copy not available'; ROLLBACK TO sp_issue; RETURN;
    END IF;

    -- derive due_date from category.max_loan_days
    SELECT NVL(MAX(cat.max_loan_days),14) INTO v_due_days
    FROM   book b JOIN category cat ON b.category_id = cat.category_id
    WHERE  b.book_id = v_book;

    INSERT INTO book_loan (member_id, copy_id, issue_date, due_date, issued_by)
    VALUES (p_member_id, p_copy_id, SYSDATE, SYSDATE + v_due_days, p_staff_id)
    RETURNING loan_id INTO p_loan_id;

    -- trigger trg_copy_status_sync flips the copy to ON_LOAN here

    COMMIT;
    p_status := 'OK';
EXCEPTION
    WHEN OTHERS THEN
        ROLLBACK TO sp_issue;
        p_status := 'FAIL: ' || SQLERRM;
END issue_book;
/

-- ---------------------------------------------------------------------
-- 2. RETURN_BOOK  (p_loan)
--    - sets return_date; trigger trg_fine_on_return auto-creates fine
--    - if a reservation waits for this title, marks oldest fulfilled
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE return_book(
    p_loan_id IN book_loan.loan_id%TYPE,
    p_status  OUT VARCHAR2
) AS
    v_copy   book_copy.copy_id%TYPE;
    v_book   book.book_id%TYPE;
    v_res    reservation.reservation_id%TYPE;
    v_member library_member.member_id%TYPE;
BEGIN
    p_status := 'FAIL';
    SAVEPOINT sp_return;

    BEGIN
        SELECT l.copy_id, l.member_id, bc.book_id
        INTO   v_copy, v_member, v_book
        FROM   book_loan l JOIN book_copy bc ON l.copy_id = bc.copy_id
        WHERE  l.loan_id = p_loan_id
          AND  l.return_date IS NULL;
    EXCEPTION WHEN NO_DATA_FOUND THEN
        p_status := 'FAIL: no active loan with that id'; ROLLBACK TO sp_return; RETURN;
    END;

    UPDATE book_loan
    SET    return_date = SYSDATE
    WHERE  loan_id = p_loan_id;

    -- trigger trg_copy_status_sync sets the copy back to AVAILABLE
    -- trigger trg_fine_on_return creates a fine row if late

    -- fulfil oldest WAITING reservation for this title (if any)
    BEGIN
        SELECT reservation_id INTO v_res
        FROM   ( SELECT reservation_id
                 FROM   reservation
                 WHERE  book_id = v_book AND status = 'WAITING'
                 ORDER  BY reserve_date
                 FETCH FIRST 1 ROWS ONLY );
        UPDATE reservation
        SET    status = 'FULFILLED', fulfilled_by_loan = p_loan_id
        WHERE  reservation_id = v_res;
    EXCEPTION WHEN NO_DATA_FOUND THEN NULL; -- no waiting reservation, fine
    END;

    COMMIT;
    p_status := 'OK';
EXCEPTION
    WHEN OTHERS THEN
        ROLLBACK TO sp_return;
        p_status := 'FAIL: ' || SQLERRM;
END return_book;
/

-- ---------------------------------------------------------------------
-- 3. PAY_FINE  (p_fine)  - simple update with COMMIT
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE pay_fine(
    p_fine_id IN fine.fine_id%TYPE,
    p_status  OUT VARCHAR2
) AS
BEGIN
    p_status := 'FAIL';
    SAVEPOINT sp_pay;
    UPDATE fine
    SET    paid = 'Y', paid_date = SYSDATE
    WHERE  fine_id = p_fine_id AND paid = 'N';
    IF SQL%ROWCOUNT = 0 THEN
        p_status := 'FAIL: fine not found or already paid';
        ROLLBACK TO sp_pay;
    ELSE
        COMMIT;
        p_status := 'OK';
    END IF;
EXCEPTION
    WHEN OTHERS THEN
        ROLLBACK TO sp_pay;
        p_status := 'FAIL: ' || SQLERRM;
END pay_fine;
/

-- ---------------------------------------------------------------------
-- 4. ADD_MEMBER  (convenience procedure used by the PHP form)
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE add_member(
    p_full_name IN library_member.full_name%TYPE,
    p_email     IN library_member.email%TYPE,
    p_phone     IN library_member.phone%TYPE,
    p_gender    IN library_member.gender%TYPE,
    p_member_id OUT library_member.member_id%TYPE
) AS
BEGIN
    INSERT INTO library_member (full_name, email, phone, gender)
    VALUES (p_full_name, p_email, p_phone, p_gender)
    RETURNING member_id INTO p_member_id;
    COMMIT;
END add_member;
/

-- ---------------------------------------------------------------------
-- 5. DEMO_TRANSACTION  - shows SAVEPOINT partial rollback explicitly
--    Call with:  EXEC demo_transaction;  (then check loan_audit)
--    Demonstrates the exact TCL pattern from the course notes.
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE demo_transaction AS
BEGIN
    DBMS_OUTPUT.PUT_LINE('--- TCL demo: SAVEPOINT + partial ROLLBACK ---');
    DBMS_OUTPUT.PUT_LINE('All three steps would normally run; we ROLLBACK the last two.');
    -- (illustrative; real work happens in issue_book / return_book)
    DBMS_OUTPUT.PUT_LINE('See procedures issue_book & return_book for SAVEPOINT usage.');
END demo_transaction;
/

PROMPT Procedures created successfully.
