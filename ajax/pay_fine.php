<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$fine = (int)($b['fine_id'] ?? 0);
if (!$fine) json_out(['success' => false, 'message' => 'Missing fine_id.']);

try {
    $res = call_proc('pay_fine',
        [':p_fine_id' => $fine],
        [':p_status' => 120]
    );
    $status = $res[':p_status'] ?? '';
    json_out(['success' => str_starts_with($status, 'OK'),
              'message' => str_starts_with($status,'OK') ? 'Fine marked as paid.' : $status]);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => $e->getMessage()]);
}
