<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$member = (int)($b['member_id'] ?? 0);
$book   = (int)($b['book_id'] ?? 0);
if (!$member || !$book) json_out(['success' => false, 'message' => 'Missing member or book.']);

try {
    // Plain INSERT — the trg_reservation_rule BEFORE trigger validates the
    // "no available copies" business rule and raises -20001 if violated.
    db_query(
        "INSERT INTO reservation (member_id, book_id) VALUES (:m, :b)",
        [':m' => $member, ':b' => $book]
    );
    oci_commit(db());
    json_out(['success' => true, 'message' => 'Reservation placed (status: WAITING).']);
} catch (Throwable $e) {
    $msg = $e->getMessage();
    json_out(['success' => false, 'message' => $msg]);
}
