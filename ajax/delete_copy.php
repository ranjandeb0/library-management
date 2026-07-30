<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data   = ajax_body();
$copyId = (int)($data['copy_id'] ?? 0);

if (!$copyId) {
    json_out(['success' => false, 'message' => 'Copy ID is required'], 400);
}

try {
    // Check if on loan
    $copy = fetch_one("SELECT status FROM book_copy WHERE copy_id = :c", [':c' => $copyId]);
    if (($copy['STATUS'] ?? '') === 'ON_LOAN') {
        json_out(['success' => false, 'message' => 'Cannot delete copy currently ON_LOAN.'], 400);
    }

    db_query("DELETE FROM book_copy WHERE copy_id = :c", [':c' => $copyId]);
    json_out(['success' => true, 'message' => 'Book copy deleted successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
