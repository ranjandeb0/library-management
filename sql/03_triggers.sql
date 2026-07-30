-- =====================================================================
--  LIBRARY MANAGEMENT SYSTEM  -  TRIGGERS
--  Topic: PL/SQL Triggers (BEFORE/AFTER x INSERT/UPDATE/DELETE,
--  :NEW / :OLD, audit logging, validation). Run AFTER 01_schema.sql.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. AUTO-FILL PKs from sequences (BEFORE INSERT)
--    Demonstrates BEFORE INSERT + :NEW assignment.
-- ---------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_user_pk
BEFORE INSERT ON library_user FOR EACH ROW
BEGIN
    IF :NEW.user_id IS NULL THEN
        SELECT seq_user_id.NEXTVAL INTO :NEW.user_id FROM dual;
    END IF;
END;
/

CREATE OR REPLACE TRIGGER trg_member_pk
BEFORE INSERT ON library_member FOR EACH ROW
BEGIN
    IF :NEW.member_id IS NULL THEN
        SELECT seq_member_id.NEXTVAL INTO :NEW.member_id FROM dual;
    END IF;
END;
/

CREATE OR REPLACE TRIGGER trg_book_pk
BEFORE INSERT ON book FOR EACH ROW
BEGIN
    IF :NEW.book_id IS NULL THEN
        SELECT seq_book_id.NEXTVAL INTO :NEW.book_id FROM dual;
    END IF;
END;
/

CREATE OR REPLACE TRIGGER trg_copy_pk
BEFORE INSERT ON book_copy FOR EACH ROW
BEGIN
    IF :NEW.copy_id IS NULL THEN
        SELECT seq_copy_id.NEXTVAL INTO :NEW.copy_id FROM dual;
    END IF;
END;
/

CREATE OR REPLACE TRIGGER trg_loan_pk
BEFORE INSERT ON book_loan FOR EACH ROW
BEGIN
    IF :NEW.loan_id IS NULL THEN
        SELECT seq_loan_id.NEXTVAL INTO :NEW.loan_id FROM dual;
    END IF;
END;
/

CREATE OR REPLACE TRIGGER trg_fine_pk
BEFORE INSERT ON fine FOR EACH ROW
BEGIN
    IF :NEW.fine_id IS NULL THEN
        SELECT seq_fine_id.NEXTVAL INTO :NEW.fine_id FROM dual;
    END IF;
END;
/

CREATE OR REPLACE TRIGGER trg_res_pk
BEFORE INSERT ON reservation FOR EACH ROW
BEGIN
    IF :NEW.reservation_id IS NULL THEN
        SELECT seq_res_id.NEXTVAL INTO :NEW.reservation_id FROM dual;
    END IF;
END;
/

-- ---------------------------------------------------------------------
-- 2. AUTO-GENERATE COPY_NO + BARCODE (BEFORE INSERT on BOOK_COPY)
--    copy_no = next number for the parent book; barcode = BK<book_id>-<copy_no>
-- ---------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_copy_autono
BEFORE INSERT ON book_copy FOR EACH ROW
WHEN (NEW.copy_no IS NULL)
DECLARE
    v_max NUMBER;
BEGIN
    SELECT NVL(MAX(copy_no),0) INTO v_max
    FROM   book_copy WHERE book_id = :NEW.book_id;
    :NEW.copy_no := v_max + 1;
    IF :NEW.barcode IS NULL THEN
        :NEW.barcode := 'BK' || :NEW.book_id || '-' || (:NEW.copy_no);
    END IF;
END;
/

-- ---------------------------------------------------------------------
-- 3. LOAN AUDIT TRIGGER (AFTER INSERT/UPDATE/DELETE)
--    Classic audit-history pattern from the course notes.
-- ---------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_loan_audit
AFTER INSERT OR UPDATE OR DELETE ON book_loan
FOR EACH ROW
DECLARE
    v_act VARCHAR2(20);
    v_det VARCHAR2(400);
BEGIN
    IF INSERTING THEN
        v_act := 'INSERT';
        v_det := 'Loan created for member ' || :NEW.member_id ||
                 ' copy ' || :NEW.copy_id || ' due ' || TO_CHAR(:NEW.due_date,'DD-MON-YYYY');
    ELSIF UPDATING THEN
        v_act := 'UPDATE';
        v_det := 'Loan ' || :OLD.loan_id || ' updated. Return date: ' ||
                 TO_CHAR(:NEW.return_date,'DD-MON-YYYY');
    ELSIF DELETING THEN
        v_act := 'DELETE';
        v_det := 'Loan ' || :OLD.loan_id || ' deleted (member '||:OLD.member_id||')';
    END IF;

    INSERT INTO loan_audit (audit_id, loan_id, action, action_by, action_time, details)
    VALUES (seq_audit_id.NEXTVAL,
            COALESCE(:NEW.loan_id, :OLD.loan_id),
            v_act, USER, SYSDATE, v_det);
END;
/

-- ---------------------------------------------------------------------
-- 4. COPY STATUS SYNC (AFTER INSERT/UPDATE/DELETE on BOOK_LOAN)
--    Keeps book_copy.status in sync automatically:
--      loan created -> ON_LOAN ; loan returned/deleted -> AVAILABLE
-- ---------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_copy_status_sync
AFTER INSERT OR UPDATE OR DELETE ON book_loan
FOR EACH ROW
BEGIN
    IF INSERTING THEN
        UPDATE book_copy SET status = 'ON_LOAN' WHERE copy_id = :NEW.copy_id;
    ELSIF UPDATING AND :OLD.return_date IS NULL AND :NEW.return_date IS NOT NULL THEN
        -- book returned
        UPDATE book_copy SET status = 'AVAILABLE' WHERE copy_id = :NEW.copy_id;
    ELSIF DELETING THEN
        UPDATE book_copy SET status = 'AVAILABLE' WHERE copy_id = :OLD.copy_id;
    END IF;
END;
/

-- ---------------------------------------------------------------------
-- 5. AUTO-CREATE FINE ON LATE RETURN (AFTER UPDATE on BOOK_LOAN)
--    When a loan is returned late, create a fine row automatically.
-- ---------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_fine_on_return
AFTER UPDATE OF return_date ON book_loan
FOR EACH ROW
WHEN (NEW.return_date IS NOT NULL AND OLD.return_date IS NULL)
DECLARE
    v_days_late NUMBER;
    v_rate      NUMBER;
BEGIN
    v_days_late := :NEW.return_date - :NEW.due_date;
    IF v_days_late > 0 THEN
        SELECT NVL(MAX(c.fine_per_day),5.00) INTO v_rate
        FROM   book_copy bc
               JOIN book b       ON bc.book_id = b.book_id
               JOIN category c   ON b.category_id = c.category_id
        WHERE  bc.copy_id = :NEW.copy_id;

        INSERT INTO fine (fine_id, loan_id, amount, fine_date, paid)
        VALUES (seq_fine_id.NEXTVAL, :NEW.loan_id,
                v_days_late * v_rate, SYSDATE, 'N');
    END IF;
END;
/

-- ---------------------------------------------------------------------
-- 6. VALIDATION: block reservation of an available book (BEFORE INSERT)
--    Business rule: only reserve titles that have NO available copy.
--    Uses RAISE_APPLICATION_ERROR (-20000..-20999 user-defined range).
-- ---------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_reservation_rule
BEFORE INSERT ON reservation FOR EACH ROW
DECLARE
    v_avail NUMBER;
BEGIN
    SELECT COUNT(*) INTO v_avail
    FROM   book_copy
    WHERE  book_id = :NEW.book_id AND status = 'AVAILABLE';
    IF v_avail > 0 THEN
        RAISE_APPLICATION_ERROR(-20001,
            'Cannot reserve: copies of this book are currently AVAILABLE.');
    END IF;
END;
/

PROMPT Triggers created successfully.
