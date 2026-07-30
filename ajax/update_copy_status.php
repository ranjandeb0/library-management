<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data   = ajax_body();
$copyId = (int)($data['copy_id'] ?? 0);
$status = trim($data['status'] ?? 'AVAILABLE');

if (!$copyId) {
    json_out(['success' => false, 'message' => 'Copy ID is required'], 400);
}

try {
    db_query("UPDATE book_copy SET status = :s WHERE copy_id = :c", [':s' => $status, ':c' => $copyId]);
    json_out(['success' => true, 'message' => 'Copy status updated!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
