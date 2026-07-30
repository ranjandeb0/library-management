<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data = ajax_body();
$id   = (int)($data['category_id'] ?? 0);

if (!$id) {
    json_out(['success' => false, 'message' => 'Category ID is required'], 400);
}

try {
    // Check if books exist in category
    $chk = fetch_one("SELECT COUNT(*) AS C FROM book WHERE category_id = :id", [':id' => $id]);
    if (($chk['C'] ?? 0) > 0) {
        json_out(['success' => false, 'message' => 'Cannot delete: books exist in this category.'], 400);
    }

    db_query("DELETE FROM category WHERE category_id = :id", [':id' => $id]);

    json_out(['success' => true, 'message' => 'Category deleted successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
