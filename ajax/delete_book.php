<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data   = ajax_body();
$bookId = (int)($data['book_id'] ?? 0);

if (!$bookId) {
    json_out(['success' => false, 'message' => 'Book ID is required'], 400);
}

try {
    // Check if copies or active loans exist
    $chkCopies = fetch_one("SELECT COUNT(*) AS C FROM book_copy WHERE book_id = :b", [':b' => $bookId]);
    if (($chkCopies['C'] ?? 0) > 0) {
        json_out(['success' => false, 'message' => 'Cannot delete book: physical copies exist. Delete copies first.'], 400);
    }

    db_query("DELETE FROM book WHERE book_id = :b", [':b' => $bookId]);

    json_out(['success' => true, 'message' => 'Book deleted successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
