<?php
require_once __DIR__ . '/config/config.php';
require_login();
$title = 'Books';

// Fetch book stock details along with title metadata for full CRUD operations
$rows = fetch_all(
    "SELECT b.book_id, b.title, b.author, b.isbn, b.publisher, b.edition, b.price, b.category_id,
            cat.category_name,
            COUNT(c.copy_id) AS total_copies,
            SUM(CASE WHEN c.status='AVAILABLE' THEN 1 ELSE 0 END) AS available_copies,
            SUM(CASE WHEN c.status='ON_LOAN' THEN 1 ELSE 0 END) AS on_loan_copies
     FROM   book b
            JOIN category cat ON b.category_id = cat.category_id
            LEFT JOIN book_copy c ON b.book_id = c.book_id
     GROUP  BY b.book_id, b.title, b.author, b.isbn, b.publisher, b.edition, b.price, b.category_id, cat.category_name
     ORDER  BY b.title"
);
$cats = fetch_all("SELECT category_id, category_name FROM category ORDER BY category_name");

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Book Titles</h4>
    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBook">
        <i class="bi bi-plus-lg"></i> Add Book
    </button>
    <?php endif; ?>
</div>

<div class="card"><div class="card-body">
    <p class="text-muted small mb-3">
        <i class="bi bi-info-circle"></i>
        This table combines <code>book</code> title records, <code>category</code> metadata, and aggregates physical <code>book_copy</code> status.
    </p>
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Title</th><th>Author</th><th>Category</th>
                    <th class="text-center">Total</th><th class="text-center">Available</th>
                    <th class="text-center">On Loan</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>
                        <strong><?= e($r['TITLE']) ?></strong>
                        <?php if (!empty($r['ISBN'])): ?>
                            <br><small class="text-muted">ISBN: <?= e($r['ISBN']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= e($r['AUTHOR']) ?></td>
                    <td><span class="badge bg-secondary"><?= e($r['CATEGORY_NAME']) ?></span></td>
                    <td class="text-center"><?= (int)$r['TOTAL_COPIES'] ?></td>
                    <td class="text-center"><span class="badge bg-success"><?= (int)$r['AVAILABLE_COPIES'] ?></span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?= (int)$r['ON_LOAN_COPIES'] ?></span></td>
                    <td>
                        <a href="copies.php?book_id=<?= (int)$r['BOOK_ID'] ?>" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-layers"></i> Copies
                        </a>
                        <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                        <button class="btn btn-sm btn-outline-secondary me-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editBook<?= (int)$r['BOOK_ID'] ?>">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-outline-danger"
                                data-action="delete_book"
                                data-book_id="<?= (int)$r['BOOK_ID'] ?>"
                                data-confirm="Are you sure you want to delete '<?= e($r['TITLE']) ?>'?">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- Edit Book Modal -->
                <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                <div class="modal fade" id="editBook<?= (int)$r['BOOK_ID'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form data-ajax="ajax/edit_book.php">
                        <input type="hidden" name="book_id" value="<?= (int)$r['BOOK_ID'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Book</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-2"><label class="form-label">Title</label>
                                <input class="form-control" name="title" value="<?= e($r['TITLE']) ?>" required></div>
                            <div class="mb-2"><label class="form-label">Author</label>
                                <input class="form-control" name="author" value="<?= e($r['AUTHOR']) ?>" required></div>
                            <div class="row g-2">
                                <div class="col-6"><label class="form-label">ISBN</label>
                                    <input class="form-control" name="isbn" value="<?= e($r['ISBN']) ?>"></div>
                                <div class="col-6"><label class="form-label">Publisher</label>
                                    <input class="form-control" name="publisher" value="<?= e($r['PUBLISHER']) ?>"></div>
                            </div>
                            <div class="row g-2 mt-1">
                                <div class="col-6"><label class="form-label">Edition</label>
                                    <input class="form-control" name="edition" value="<?= e($r['EDITION']) ?>"></div>
                                <div class="col-6"><label class="form-label">Price ($)</label>
                                    <input class="form-control" name="price" type="number" step="0.01" value="<?= (float)$r['PRICE'] ?>"></div>
                            </div>
                            <div class="mt-2"><label class="form-label">Category</label>
                                <select class="form-select" name="category_id" required>
                                    <?php foreach ($cats as $c): ?>
                                        <option value="<?= (int)$c['CATEGORY_ID'] ?>" <?= (int)$c['CATEGORY_ID'] === (int)$r['CATEGORY_ID'] ? 'selected' : '' ?>>
                                            <?= e($c['CATEGORY_NAME']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Book</button>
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

<!-- Add Book modal -->
<div class="modal fade" id="addBook" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/add_book.php">
        <div class="modal-header"><h5 class="modal-title">Add Book Title</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label">Title</label>
                <input class="form-control" name="title" required></div>
            <div class="mb-2"><label class="form-label">Author</label>
                <input class="form-control" name="author" required></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">ISBN</label>
                    <input class="form-control" name="isbn"></div>
                <div class="col-6"><label class="form-label">Publisher</label>
                    <input class="form-control" name="publisher"></div>
            </div>
            <div class="row g-2 mt-1">
                <div class="col-6"><label class="form-label">Edition</label>
                    <input class="form-control" name="edition"></div>
                <div class="col-6"><label class="form-label">Price ($)</label>
                    <input class="form-control" name="price" type="number" step="0.01"></div>
            </div>
            <div class="mt-2"><label class="form-label">Category</label>
                <select class="form-select" name="category_id" required>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= (int)$c['CATEGORY_ID'] ?>"><?= e($c['CATEGORY_NAME']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mt-2"><label class="form-label">No. of copies to create</label>
                <input class="form-control" name="copies" type="number" value="1" min="1" max="50"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Book</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
