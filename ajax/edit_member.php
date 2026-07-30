<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN', 'LIBRARIAN');

$data = ajax_body();
$memberId = (int)($data['member_id'] ?? 0);
$name     = trim($data['full_name'] ?? '');
$email    = trim($data['email'] ?? '');
$phone    = trim($data['phone'] ?? '');
$gender   = trim($data['gender'] ?? 'Male');
$status   = trim($data['status'] ?? 'ACTIVE');

if (!$memberId || !$name) {
    json_out(['success' => false, 'message' => 'Member ID and name are required'], 400);
}

try {
    db_query(
        "UPDATE library_member
         SET    full_name = :name, email = :email, phone = :phone, gender = :gender, status = :status
         WHERE  member_id = :id",
        [
            ':name' => $name, ':email' => $email ?: null, ':phone' => $phone ?: null,
            ':gender' => $gender, ':status' => $status, ':id' => $memberId
        ]
    );

    json_out(['success' => true, 'message' => 'Member details updated successfully!']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
