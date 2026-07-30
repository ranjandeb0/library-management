<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$res = (int)($b['reservation_id'] ?? 0);
if (!$res) json_out(['success' => false, 'message' => 'Missing reservation_id.']);

try {
    db_query("UPDATE reservation SET status='CANCELLED' WHERE reservation_id = :r",
             [':r' => $res]);
    oci_commit(db());
    json_out(['success' => true, 'message' => 'Reservation cancelled.']);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => $e->getMessage()]);
}
