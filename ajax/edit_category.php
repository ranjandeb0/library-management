<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data = ajax_body();
$id   = (int)($data['category_id'] ?? 0);
$name = trim($data['category_name'] ?? '');
$days = (int)($data['max_loan_days'] ?? 14);
$fine = (float)($data['fine_per_day'] ?? 5.00);

if (!$id || !$name) {
    json_out(['success' => false, 'message' => 'Category ID and name are required'], 400);
}

try {
    db_query(
        "UPDATE category
         SET    category_name = :name, max_loan_days = :days, fine_per_day = :fine
         WHERE  category_id = :id",
        [':name' => $name, ':days' => $days, ':fine' => $fine, ':id' => $id]
    );

    json_out(['success' => true, 'message' => 'Category updated successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
