<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$member = (int)($b['member_id'] ?? 0);
$copy   = (int)($b['copy_id'] ?? 0);
$staff  = (int)($b['staff_id'] ?? 0);
if (!$member || !$copy || !$staff) {
    json_out(['success' => false, 'message' => 'Missing member, copy, or staff id.']);
}

try {
    // Call issue_book(p_member,p_copy,p_staff, p_loan OUT, p_status OUT)
    $res = call_proc('issue_book',
        [':p_member_id' => $member, ':p_copy_id' => $copy, ':p_staff_id' => $staff],
        [':p_loan_id' => 20, ':p_status' => 120]
    );
    $status = $res[':p_status'] ?? '';
    if (str_starts_with($status, 'OK')) {
        json_out(['success' => true,
                  'message' => "Book issued. Loan #{$res[':p_loan_id']}."]);
    }
    json_out(['success' => false, 'message' => $status ?: 'Procedure returned no status.']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => $e->getMessage()]);
}
