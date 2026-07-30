<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN');

$data   = ajax_body();
$userId = (int)($data['user_id'] ?? 0);
$role   = trim($data['role_name'] ?? '');
$active = trim($data['is_active'] ?? 'Y');
$pass   = trim($data['password'] ?? '');

if (!$userId) {
    json_out(['success' => false, 'message' => 'User ID is required'], 400);
}

try {
    if ($pass) {
        $hash = sha1($pass);
        db_query(
            "UPDATE library_user SET role_name = :r, is_active = :a, password_hash = :p WHERE user_id = :id",
            [':r' => $role, ':a' => $active, ':p' => $hash, ':id' => $userId]
        );
    } else {
        db_query(
            "UPDATE library_user SET role_name = :r, is_active = :a WHERE user_id = :id",
            [':r' => $role, ':a' => $active, ':id' => $userId]
        );
    }

    json_out(['success' => true, 'message' => 'User account updated successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
