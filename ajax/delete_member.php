<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data     = ajax_body();
$memberId = (int)($data['member_id'] ?? 0);

if (!$memberId) {
    json_out(['success' => false, 'message' => 'Member ID is required'], 400);
}

try {
    // Check if active loans exist for this member
    $chk = fetch_one("SELECT COUNT(*) AS C FROM book_loan WHERE member_id = :id AND return_date IS NULL", [':id' => $memberId]);
    if (($chk['C'] ?? 0) > 0) {
        json_out(['success' => false, 'message' => 'Cannot delete member: active unreturned loans exist.'], 400);
    }

    db_query("DELETE FROM library_member WHERE member_id = :id", [':id' => $memberId]);

    json_out(['success' => true, 'message' => 'Member record deleted successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
