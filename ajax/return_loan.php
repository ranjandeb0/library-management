<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$loan = (int)($b['loan_id'] ?? 0);
if (!$loan) json_out(['success' => false, 'message' => 'Missing loan_id.']);

try {
    $res = call_proc('return_book',
        [':p_loan_id' => $loan],
        [':p_status' => 120]
    );
    $status = $res[':p_status'] ?? '';
    if (str_starts_with($status, 'OK')) {
        json_out(['success' => true, 'message' => 'Book returned (fine auto-created if late).']);
    }
    json_out(['success' => false, 'message' => $status]);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => $e->getMessage()]);
}
