<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data = ajax_body();
$name = trim($data['category_name'] ?? '');
$days = (int)($data['max_loan_days'] ?? 14);
$fine = (float)($data['fine_per_day'] ?? 5.00);

if (!$name) {
    json_out(['success' => false, 'message' => 'Category name is required'], 400);
}

try {
    // Get next ID manually or max+1 if no sequence for category
    $next = fetch_one("SELECT NVL(MAX(category_id),0)+1 AS N FROM category");
    $catId = (int)($next['N'] ?? 1);

    db_query(
        "INSERT INTO category (category_id, category_name, max_loan_days, fine_per_day)
         VALUES (:id, :name, :days, :fine)",
        [':id' => $catId, ':name' => $name, ':days' => $days, ':fine' => $fine]
    );

    json_out(['success' => true, 'message' => 'Category added successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
