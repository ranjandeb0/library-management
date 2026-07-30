<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data   = ajax_body();
$bookId = (int)($data['book_id'] ?? 0);
$count  = (int)($data['count'] ?? 1);

if (!$bookId) {
    json_out(['success' => false, 'message' => 'Book ID is required'], 400);
}

try {
    for ($i = 0; $i < max(1, min(20, $count)); $i++) {
        // Trigger trg_copy_pk and trg_copy_autono auto-generate copy_id, copy_no and barcode!
        db_query("INSERT INTO book_copy (book_id) VALUES (:b)", [':b' => $bookId]);
    }

    json_out(['success' => true, 'message' => "$count new copy/copies created!"]);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
