-- =====================================================================
--  LIBRARY MANAGEMENT SYSTEM  -  ROLES & PRIVILEGES (DCL)
--  Topic: CREATE ROLE / GRANT / REVOKE. Run AFTER 01_schema.sql.
--  NOTE: Connect as a DBA / privileged user (e.g. SYSTEM or your schema
--  owner with admin option) to run this.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Create three roles matching library_user.role_name values.
-- ---------------------------------------------------------------------
CREATE ROLE lib_admin_role;
CREATE ROLE lib_librarian_role;
CREATE ROLE lib_member_role;

-- ---------------------------------------------------------------------
-- ADMIN: full control over every table + procedures.
-- ---------------------------------------------------------------------
GRANT ALL PRIVILEGES ON library_user    TO lib_admin_role;
GRANT ALL PRIVILEGES ON library_member  TO lib_admin_role;
GRANT ALL PRIVILEGES ON category        TO lib_admin_role;
GRANT ALL PRIVILEGES ON book            TO lib_admin_role;
GRANT ALL PRIVILEGES ON book_copy       TO lib_admin_role;
GRANT ALL PRIVILEGES ON book_loan       TO lib_admin_role;
GRANT ALL PRIVILEGES ON fine            TO lib_admin_role;
GRANT ALL PRIVILEGES ON reservation     TO lib_admin_role;
GRANT ALL PRIVILEGES ON loan_audit      TO lib_admin_role;
GRANT EXECUTE ON issue_book   TO lib_admin_role;
GRANT EXECUTE ON return_book  TO lib_admin_role;
GRANT EXECUTE ON pay_fine     TO lib_admin_role;
GRANT EXECUTE ON add_member   TO lib_admin_role;

-- ---------------------------------------------------------------------
-- LIBRARIAN: manage books/copies/loans/fines but NOT users/roles.
-- ---------------------------------------------------------------------
GRANT SELECT, INSERT, UPDATE ON library_member TO lib_librarian_role;
GRANT SELECT, INSERT, UPDATE, DELETE ON category   TO lib_librarian_role;
GRANT SELECT, INSERT, UPDATE, DELETE ON book       TO lib_librarian_role;
GRANT SELECT, INSERT, UPDATE, DELETE ON book_copy  TO lib_librarian_role;
GRANT SELECT, INSERT, UPDATE, DELETE ON book_loan  TO lib_librarian_role;
GRANT SELECT, INSERT, UPDATE, DELETE ON fine       TO lib_librarian_role;
GRANT SELECT, INSERT, UPDATE, DELETE ON reservation TO lib_librarian_role;
GRANT SELECT ON loan_audit TO lib_librarian_role;
GRANT EXECUTE ON issue_book  TO lib_librarian_role;
GRANT EXECUTE ON return_book TO lib_librarian_role;
GRANT EXECUTE ON pay_fine    TO lib_librarian_role;
GRANT EXECUTE ON add_member  TO lib_librarian_role;

-- ---------------------------------------------------------------------
-- MEMBER: read-only catalogue + own loans/reservations + selected views.
-- ---------------------------------------------------------------------
GRANT SELECT ON v_catalogue           TO lib_member_role;
GRANT SELECT ON v_book_stock          TO lib_member_role;
GRANT SELECT ON v_member_loan_history TO lib_member_role;
GRANT SELECT ON book                  TO lib_member_role;
GRANT SELECT ON category              TO lib_member_role;

-- ---------------------------------------------------------------------
-- Example: grant a role to an Oracle user (for real DB-level security).
-- The PHP app can also enforce the same rules at the application layer
-- (see includes/auth.php), so the demo works even without DB users.
-- ---------------------------------------------------------------------
-- CREATE USER libuser1 IDENTIFIED BY oracle123;
-- GRANT CREATE SESSION TO libuser1;
-- GRANT lib_librarian_role TO libuser1;
--
-- REVOKE lib_librarian_role FROM libuser1;  -- take access back

PROMPT Roles and privileges created successfully.
