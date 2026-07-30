<?php
require_once __DIR__ . '/_guard.php';
ajax_require_role('ADMIN','LIBRARIAN');
$b = ajax_body();

$title  = trim($b['title'] ?? '');
$author = trim($b['author'] ?? '');
if ($title === '' || $author === '') json_out(['success' => false, 'message' => 'Title and author are required.']);

$cat   = (int)($b['category_id'] ?? 0);
$copies = max(1, min(50, (int)($b['copies'] ?? 1)));
$isbn  = trim($b['isbn'] ?? '') ?: null;
$pub   = trim($b['publisher'] ?? '') ?: null;
$ed    = trim($b['edition'] ?? '') ?: null;
$price = isset($b['price']) && $b['price'] !== '' ? (float)$b['price'] : null;

try {
    $conn = db();
    // 1) insert the title (PK auto-filled by trigger)
    $stid = oci_parse($conn,
        "INSERT INTO book (title, author, isbn, publisher, edition, price, category_id)
         VALUES (:t,:a,:i,:p,:e,:pr,:c)
         RETURNING book_id INTO :id");
    oci_bind_by_name($stid, ':t', $title);
    oci_bind_by_name($stid, ':a', $author);
    oci_bind_by_name($stid, ':i', $isbn);
    oci_bind_by_name($stid, ':p', $pub);
    oci_bind_by_name($stid, ':e', $ed);
    oci_bind_by_name($stid, ':pr', $price);
    oci_bind_by_name($stid, ':c', $cat);
    $newId = 0;
    oci_bind_by_name($stid, ':id', $newId);
    if (!oci_execute($stid, OCI_NO_AUTO_COMMIT)) {
        $err = oci_error($stid);
        throw new RuntimeException($err['message']);
    }
    // 2) create N copies (copy_no/barcode auto-filled by trigger)
    for ($k = 0; $k < $copies; $k++) {
        $cstid = oci_parse($conn, "INSERT INTO book_copy (book_id) VALUES (:b)");
        oci_bind_by_name($cstid, ':b', $newId);
        if (!oci_execute($cstid, OCI_NO_AUTO_COMMIT)) {
            $err = oci_error($cstid);
            throw new RuntimeException($err['message']);
        }
    }
    oci_commit($conn);
    json_out(['success' => true,
              'message' => "Added “{$title}” with {$copies} copy(ies)."]);
} catch (Throwable $e) {
    oci_rollback(db());
    json_out(['success' => false, 'message' => $e->getMessage()]);
}
