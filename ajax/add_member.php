<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$name = trim($b['full_name'] ?? '');
if ($name === '') json_out(['success' => false, 'message' => 'Full name is required.']);
$email  = trim($b['email'] ?? '') ?: null;
$phone  = trim($b['phone'] ?? '') ?: null;
$gender = ($b['gender'] ?? 'Male') ?: 'Male';

try {
    $res = call_proc('add_member',
        [':p_full_name' => $name, ':p_email' => $email ?: ' ',
         ':p_phone' => $phone ?: ' ', ':p_gender' => $gender],
        [':p_member_id' => 20]
    );
    json_out(['success' => true, 'message' => "Member “{$name}” added (ID {$res[':p_member_id']})."]);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => $e->getMessage()]);
}
