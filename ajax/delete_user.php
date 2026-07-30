<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN');

$data   = ajax_body();
$userId = (int)($data['user_id'] ?? 0);

if (!$userId) {
    json_out(['success' => false, 'message' => 'User ID is required'], 400);
}

// Prevent self-deletion
if ((int)current_user()['USER_ID'] === $userId) {
    json_out(['success' => false, 'message' => 'Cannot delete your own active session account.'], 400);
}

try {
    db_query("DELETE FROM library_user WHERE user_id = :id", [':id' => $userId]);
    json_out(['success' => true, 'message' => 'User account deleted successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
