<?php
require_once __DIR__ . '/config/config.php';
require_login();
$title = 'Categories';

// Fetch categories with book count aggregate (demonstrates LEFT JOIN & GROUP BY)
$rows = fetch_all(
    "SELECT c.category_id, c.category_name, c.max_loan_days, c.fine_per_day,
            COUNT(b.book_id) AS total_books
     FROM   category c
            LEFT JOIN book b ON c.category_id = b.category_id
     GROUP  BY c.category_id, c.category_name, c.max_loan_days, c.fine_per_day
     ORDER  BY c.category_id"
);

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Book Categories</h4>
        <small class="text-muted">Demonstrates <strong>Integrity Constraints</strong> (CHECK rules, DEFAULTs, UNIQUE)</small>
    </div>
    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategory">
        <i class="bi bi-plus-lg"></i> Add Category
    </button>
    <?php endif; ?>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th><th>Category Name</th><th>Max Loan Days</th><th>Fine / Day ($)</th>
                    <th class="text-center">Books</th>
                    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><code><?= (int)$r['CATEGORY_ID'] ?></code></td>
                    <td><strong><?= e($r['CATEGORY_NAME']) ?></strong></td>
                    <td><?= (int)$r['MAX_LOAN_DAYS'] ?> days</td>
                    <td>$<?= number_format((float)$r['FINE_PER_DAY'], 2) ?></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= (int)$r['TOTAL_BOOKS'] ?></span></td>
                    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                    <td>
                        <button class="btn btn-sm btn-outline-primary me-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editCategory<?= (int)$r['CATEGORY_ID'] ?>">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-outline-danger"
                                data-action="delete_category"
                                data-category_id="<?= (int)$r['CATEGORY_ID'] ?>"
                                data-confirm="Are you sure you want to delete category '<?= e($r['CATEGORY_NAME']) ?>'?">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </td>
                    <?php endif; ?>
                </tr>

                <!-- Edit Category Modal -->
                <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                <div class="modal fade" id="editCategory<?= (int)$r['CATEGORY_ID'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form data-ajax="ajax/edit_category.php">
                        <input type="hidden" name="category_id" value="<?= (int)$r['CATEGORY_ID'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Category</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Category Name</label>
                                <input class="form-control" name="category_name" value="<?= e($r['CATEGORY_NAME']) ?>" required>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">Max Loan Days</label>
                                    <input class="form-control" name="max_loan_days" type="number" min="1" max="90" value="<?= (int)$r['MAX_LOAN_DAYS'] ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Fine Per Day ($)</label>
                                    <input class="form-control" name="fine_per_day" type="number" step="0.01" min="0" value="<?= (float)$r['FINE_PER_DAY'] ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Category</button>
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

<!-- Add Category Modal -->
<div class="modal fade" id="addCategory" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/add_category.php">
        <div class="modal-header"><h5 class="modal-title">Add Category</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Category Name</label>
                <input class="form-control" name="category_name" required placeholder="e.g. Artificial Intelligence"></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Max Loan Days</label>
                    <input class="form-control" name="max_loan_days" type="number" value="14" min="1" max="90" required></div>
                <div class="col-6"><label class="form-label">Fine Per Day ($)</label>
                    <input class="form-control" name="fine_per_day" type="number" step="0.01" value="5.00" min="0" required></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Category</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
