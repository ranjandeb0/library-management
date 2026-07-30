<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data = ajax_body();
$bookId   = (int)($data['book_id'] ?? 0);
$title    = trim($data['title'] ?? '');
$author   = trim($data['author'] ?? '');
$isbn     = trim($data['isbn'] ?? '');
$pub      = trim($data['publisher'] ?? '');
$ed       = trim($data['edition'] ?? '');
$price    = (float)($data['price'] ?? 0);
$catId    = (int)($data['category_id'] ?? 0);

if (!$bookId || !$title || !$author || !$catId) {
    json_out(['success' => false, 'message' => 'Book ID, title, author, and category are required'], 400);
}

try {
    db_query(
        "UPDATE book
         SET    title = :t, author = :a, isbn = :i, publisher = :p,
                edition = :e, price = :pr, category_id = :c
         WHERE  book_id = :b",
        [
            ':t' => $title, ':a' => $author, ':i' => $isbn ?: null,
            ':p' => $pub ?: null, ':e' => $ed ?: null, ':pr' => $price,
            ':c' => $catId, ':b' => $bookId
        ]
    );

    json_out(['success' => true, 'message' => 'Book details updated successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
