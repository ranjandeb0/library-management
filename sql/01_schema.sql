-- =====================================================================
--  LIBRARY MANAGEMENT SYSTEM  -  ORACLE SCHEMA (DDL + CONSTRAINTS)
--  Normalised to BCNF. Run this FIRST in Oracle (SQL Developer / sqlplus).
--  Topic shown: Integrity Constraints, Normalisation, ER model mapping.
-- =====================================================================

-- Clean slate (run once; ignore "does not exist" errors the first time)
DROP TABLE loan_audit CASCADE CONSTRAINTS;
DROP TABLE reservation CASCADE CONSTRAINTS;
DROP TABLE fine CASCADE CONSTRAINTS;
DROP TABLE book_loan CASCADE CONSTRAINTS;
DROP TABLE book_copy CASCADE CONSTRAINTS;
DROP TABLE book CASCADE CONSTRAINTS;
DROP TABLE category CASCADE CONSTRAINTS;
DROP TABLE library_member CASCADE CONSTRAINTS;
DROP TABLE library_user CASCADE CONSTRAINTS;
DROP SEQUENCE seq_user_id;
DROP SEQUENCE seq_member_id;
DROP SEQUENCE seq_book_id;
DROP SEQUENCE seq_copy_id;
DROP SEQUENCE seq_loan_id;
DROP SEQUENCE seq_fine_id;
DROP SEQUENCE seq_res_id;
DROP SEQUENCE seq_audit_id;

-- ---------------------------------------------------------------------
-- 1. CATEGORY  (lookup table - removes category-name redundancy from BOOK)
--    Why: 3NF/BCNF. Book -> CategoryName would otherwise repeat per copy.
-- ---------------------------------------------------------------------
CREATE TABLE category (
    category_id     NUMBER          PRIMARY KEY,
    category_name   VARCHAR2(50)    NOT NULL UNIQUE,
    max_loan_days   NUMBER          DEFAULT 14 CHECK (max_loan_days BETWEEN 1 AND 90),
    fine_per_day    NUMBER(8,2)     DEFAULT 5.00 CHECK (fine_per_day >= 0)
);

-- ---------------------------------------------------------------------
-- 2. LIBRARY_USER  (staff login accounts - drives Roles & GRANT demo)
-- ---------------------------------------------------------------------
CREATE TABLE library_user (
    user_id         NUMBER          PRIMARY KEY,
    username        VARCHAR2(30)    NOT NULL UNIQUE,
    password_hash   VARCHAR2(100)   NOT NULL,
    full_name       VARCHAR2(100)   NOT NULL,
    role_name       VARCHAR2(20)    DEFAULT 'LIBRARIAN'
                    CHECK (role_name IN ('ADMIN','LIBRARIAN','MEMBER')),
    email           VARCHAR2(100)   UNIQUE,
    is_active       CHAR(1)         DEFAULT 'Y' CHECK (is_active IN ('Y','N'))
);

-- ---------------------------------------------------------------------
-- 3. LIBRARY_MEMBER  (borrowers - 1:1 optional with a MEMBER login user)
-- ---------------------------------------------------------------------
CREATE TABLE library_member (
    member_id       NUMBER          PRIMARY KEY,
    full_name       VARCHAR2(100)   NOT NULL,
    email           VARCHAR2(100)   UNIQUE,
    phone           VARCHAR2(20),
    gender          VARCHAR2(10)    CHECK (gender IN ('Male','Female','Other')),
    join_date       DATE            DEFAULT SYSDATE,
    status          VARCHAR2(15)    DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE','SUSPENDED','CLOSED')),
    user_id         NUMBER          UNIQUE,                 -- optional login link
    CONSTRAINT fk_member_user FOREIGN KEY (user_id) REFERENCES library_user(user_id)
);

-- ---------------------------------------------------------------------
-- 4. BOOK  (title-level record)
-- ---------------------------------------------------------------------
CREATE TABLE book (
    book_id         NUMBER          PRIMARY KEY,
    title           VARCHAR2(200)   NOT NULL,
    author          VARCHAR2(100)   NOT NULL,
    isbn            VARCHAR2(20)    UNIQUE,
    publisher       VARCHAR2(100),
    edition         VARCHAR2(30),
    price           NUMBER(8,2)     CHECK (price >= 0),
    category_id     NUMBER          NOT NULL,
    CONSTRAINT fk_book_category FOREIGN KEY (category_id) REFERENCES category(category_id)
);

-- ---------------------------------------------------------------------
-- 5. BOOK_COPY  (physical copies - 1:N from BOOK)
--    Separating title (BOOK) from copy (BOOK_COPY) is the classic
--    normalisation step that lets many copies share one title row.
-- ---------------------------------------------------------------------
CREATE TABLE book_copy (
    copy_id         NUMBER          PRIMARY KEY,
    book_id         NUMBER          NOT NULL,
    copy_no         NUMBER          NOT NULL,            -- 1,2,3 within a title
    barcode         VARCHAR2(30)    UNIQUE,
    status          VARCHAR2(15)    DEFAULT 'AVAILABLE'
                    CHECK (status IN ('AVAILABLE','ON_LOAN','LOST','RETIRED')),
    CONSTRAINT fk_copy_book FOREIGN KEY (book_id) REFERENCES book(book_id),
    CONSTRAINT uq_book_copy UNIQUE (book_id, copy_no)
);

-- ---------------------------------------------------------------------
-- 6. BOOK_LOAN  (the M:N resolution table: MEMBER <-> BOOK_COPY)
--    This is the central transactional table.
-- ---------------------------------------------------------------------
CREATE TABLE book_loan (
    loan_id         NUMBER          PRIMARY KEY,
    member_id       NUMBER          NOT NULL,
    copy_id         NUMBER          NOT NULL,
    issue_date      DATE            DEFAULT SYSDATE,
    due_date        DATE            NOT NULL,
    return_date     DATE,                                  -- NULL until returned
    issued_by       NUMBER          NOT NULL,              -- staff user_id
    CONSTRAINT fk_loan_member FOREIGN KEY (member_id) REFERENCES library_member(member_id),
    CONSTRAINT fk_loan_copy   FOREIGN KEY (copy_id)   REFERENCES book_copy(copy_id),
    CONSTRAINT fk_loan_staff  FOREIGN KEY (issued_by) REFERENCES library_user(user_id),
    CONSTRAINT chk_dates CHECK (due_date >= issue_date),
    CONSTRAINT chk_return CHECK (return_date IS NULL OR return_date >= issue_date)
);

-- ---------------------------------------------------------------------
-- 7. FINE  (1:1 optional with a returned loan)
-- ---------------------------------------------------------------------
CREATE TABLE fine (
    fine_id         NUMBER          PRIMARY KEY,
    loan_id         NUMBER          NOT NULL UNIQUE,
    amount          NUMBER(8,2)     NOT NULL CHECK (amount >= 0),
    fine_date       DATE            DEFAULT SYSDATE,
    paid            CHAR(1)         DEFAULT 'N' CHECK (paid IN ('Y','N')),
    paid_date       DATE,
    CONSTRAINT fk_fine_loan FOREIGN KEY (loan_id) REFERENCES book_loan(loan_id),
    CONSTRAINT chk_paid_date CHECK (paid = 'N' OR paid_date IS NOT NULL)
);

-- ---------------------------------------------------------------------
-- 8. RESERVATION  (member reserves a title that is fully on loan)
-- ---------------------------------------------------------------------
CREATE TABLE reservation (
    reservation_id  NUMBER          PRIMARY KEY,
    member_id       NUMBER          NOT NULL,
    book_id         NUMBER          NOT NULL,
    reserve_date    DATE            DEFAULT SYSDATE,
    status          VARCHAR2(15)    DEFAULT 'WAITING'
                    CHECK (status IN ('WAITING','FULFILLED','CANCELLED')),
    fulfilled_by_loan NUMBER,
    CONSTRAINT fk_res_member FOREIGN KEY (member_id) REFERENCES library_member(member_id),
    CONSTRAINT fk_res_book   FOREIGN KEY (book_id)   REFERENCES book(book_id)
);

-- ---------------------------------------------------------------------
-- 9. LOAN_AUDIT  (populated by AFTER triggers - audit history)
-- ---------------------------------------------------------------------
CREATE TABLE loan_audit (
    audit_id        NUMBER          PRIMARY KEY,
    loan_id         NUMBER,
    action          VARCHAR2(20),                          -- INSERT/UPDATE/DELETE
    action_by       VARCHAR2(100),
    action_time     DATE            DEFAULT SYSDATE,
    details         VARCHAR2(400)
);

-- ---------------------------------------------------------------------
-- SEQUENCES  (Oracle 12c+ supports IDENTITY columns, but explicit
-- sequences are clearer to explain in a DBMS report.)
-- ---------------------------------------------------------------------
CREATE SEQUENCE seq_user_id   START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_member_id START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_book_id   START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_copy_id   START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_loan_id   START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_fine_id   START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_res_id    START WITH 1 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_audit_id  START WITH 1 INCREMENT BY 1 NOCACHE;

COMMIT;
PROMPT Schema created successfully.
