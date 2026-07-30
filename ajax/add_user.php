<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN');

$data     = ajax_body();
$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');
$name     = trim($data['full_name'] ?? '');
$role     = trim($data['role_name'] ?? 'LIBRARIAN');
$email    = trim($data['email'] ?? '');

if (!$username || !$password || !$name) {
    json_out(['success' => false, 'message' => 'Username, password, and full name are required'], 400);
}

try {
    $hash = sha1($password);
    db_query(
        "INSERT INTO library_user (username, password_hash, full_name, role_name, email, is_active)
         VALUES (:u, :p, :n, :r, :e, 'Y')",
        [':u' => $username, ':p' => $hash, ':n' => $name, ':r' => $role, ':e' => $email ?: null]
    );

    json_out(['success' => true, 'message' => 'User account created successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
