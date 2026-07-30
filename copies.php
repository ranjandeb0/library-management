<?php
require_once __DIR__ . '/config/config.php';
require_login();
$title = 'Book Copies';

$bookId = (int)($_GET['book_id'] ?? 0);
$allBooks = fetch_all("SELECT book_id, title FROM book ORDER BY title");

if ($bookId) {
    $book = fetch_one("SELECT book_id, title, author FROM book WHERE book_id = :b", [':b' => $bookId]);
    $rows = fetch_all(
        "SELECT c.copy_id, c.copy_no, c.barcode, c.status, b.book_id, b.title, b.author
         FROM   book_copy c JOIN book b ON c.book_id = b.book_id
         WHERE  c.book_id = :b ORDER BY c.copy_no", [':b' => $bookId]);
} else {
    $book = null;
    $rows = fetch_all(
        "SELECT c.copy_id, c.copy_no, c.barcode, c.status, b.book_id, b.title, b.author
         FROM   book_copy c JOIN book b ON c.book_id = b.book_id
         ORDER  BY b.title, c.copy_no");
}

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">
            Physical Book Copies
            <?php if ($book): ?> <small class="text-muted">— <?= e($book['TITLE']) ?></small><?php endif; ?>
        </h4>
        <small class="text-muted">Demonstrates <strong>Triggers</strong>: Auto-generated Copy No. &amp; Barcode (<code>BK&lt;book_id&gt;-&lt;copy_no&gt;</code>)</small>
    </div>
    <div>
        <a href="books.php" class="btn btn-sm btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i> All books</a>
        <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCopyModal">
            <i class="bi bi-plus-lg"></i> Add New Copy
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Barcode</th><th>Book Title</th><th>Author</th><th>Copy #</th><th>Status</th>
                    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): $st = $r['STATUS']; ?>
                <tr>
                    <td><code><?= e($r['BARCODE']) ?></code></td>
                    <td><strong><?= e($r['TITLE']) ?></strong></td>
                    <td><?= e($r['AUTHOR']) ?></td>
                    <td><?= (int)$r['COPY_NO'] ?></td>
                    <td>
                        <?php
                            $badge = ['AVAILABLE'=>'success','ON_LOAN'=>'warning text-dark','LOST'=>'danger','RETIRED'=>'secondary'][$st] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?= $badge ?>"><?= e($st) ?></span>
                    </td>
                    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                    <td>
                        <button class="btn btn-sm btn-outline-secondary me-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editCopy<?= (int)$r['COPY_ID'] ?>">
                            <i class="bi bi-gear"></i> Status
                        </button>
                        <button class="btn btn-sm btn-outline-danger"
                                data-action="delete_copy"
                                data-copy_id="<?= (int)$r['COPY_ID'] ?>"
                                data-confirm="Are you sure you want to delete copy '<?= e($r['BARCODE']) ?>'?">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                    <?php endif; ?>
                </tr>

                <!-- Status Update Modal -->
                <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                <div class="modal fade" id="editCopy<?= (int)$r['COPY_ID'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form data-ajax="ajax/update_copy_status.php">
                        <input type="hidden" name="copy_id" value="<?= (int)$r['COPY_ID'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Update Copy Status</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Copy: <code><?= e($r['BARCODE']) ?></code> (<?= e($r['TITLE']) ?>)</p>
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="AVAILABLE" <?= $st==='AVAILABLE'?'selected':'' ?>>AVAILABLE</option>
                                    <option value="ON_LOAN" <?= $st==='ON_LOAN'?'selected':'' ?>>ON_LOAN</option>
                                    <option value="LOST" <?= $st==='LOST'?'selected':'' ?>>LOST</option>
                                    <option value="RETIRED" <?= $st==='RETIRED'?'selected':'' ?>>RETIRED</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div></div>

<!-- Add Copy Modal -->
<div class="modal fade" id="addCopyModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/add_copy.php">
        <div class="modal-header"><h5 class="modal-title">Add Physical Copy</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Book Title</label>
                <select class="form-select" name="book_id" required>
                    <?php foreach ($allBooks as $bk): ?>
                        <option value="<?= (int)$bk['BOOK_ID'] ?>" <?= $bookId === (int)$bk['BOOK_ID'] ? 'selected' : '' ?>>
                            <?= e($bk['TITLE']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Number of Copies to Create</label>
                <input class="form-control" name="count" type="number" value="1" min="1" max="20" required></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Create Copy</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
