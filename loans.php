<?php
require_once __DIR__ . '/config/config.php';
require_login();
$title = 'Loans';

// v_member_loan_history VIEW (demonstrates Views + computed status column)
$rows = fetch_all("SELECT * FROM v_member_loan_history ORDER BY issue_date DESC");

// dropdowns for the issue form
$members = fetch_all("SELECT member_id, full_name FROM library_member WHERE status='ACTIVE' ORDER BY full_name");
$copies  = fetch_all("SELECT copy_id, barcode FROM book_copy WHERE status='AVAILABLE' ORDER BY barcode");
$staffId = current_user()['USER_ID'];

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Loans</h4>
    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#issueModal">
        <i class="bi bi-arrow-up-right"></i> Issue Book
    </button>
    <?php endif; ?>
</div>

<div class="card mb-3"><div class="card-body">
    <p class="text-muted small mb-2">
        <i class="bi bi-info-circle"></i>
        Issuing a book calls the <code>issue_book()</code> <strong>stored procedure</strong>, which runs
        inside a transaction (<code>SAVEPOINT</code> / <code>ROLLBACK</code> / <code>COMMIT</code>) and
        sets <code>due_date</code> from the category's <code>max_loan_days</code>. A trigger then marks
        the copy <code>ON_LOAN</code> and writes an audit row.
    </p>
</div></div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Member</th><th>Book</th><th>Issued</th><th>Due</th>
                    <th>Returned</th><th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r):
                // the view already produced a computed STATUS column
                $st = $r['STATUS'];
                $badge = ['ON_LOAN'=>'warning text-dark','OVERDUE'=>'danger','RETURNED'=>'success'][$st] ?? 'secondary';
            ?>
                <tr>
                    <td><?= e($r['FULL_NAME']) ?></td>
                    <td><?= e($r['TITLE']) ?></td>
                    <td><?= format_date($r['ISSUE_DATE']) ?></td>
                    <td><?= format_date($r['DUE_DATE']) ?></td>
                    <td><?= format_date($r['RETURN_DATE']) ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= e($st) ?></span></td>
                    <td>
                        <?php if ($st !== 'RETURNED' && current_user()['ROLE_NAME'] !== 'MEMBER'):
                            // map to ajax/return_loan.php via data-action
                        ?>
                        <button class="btn btn-sm btn-outline-success"
                                data-action="return_loan"
                                data-loan_id="<?= (int)$r['LOAN_ID'] ?>"
                                data-confirm="Mark this loan as returned? (a fine may be auto-created if late)">
                            <i class="bi bi-arrow-down-left"></i> Return
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div></div>

<!-- Issue modal -->
<div class="modal fade" id="issueModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/issue_loan.php">
        <div class="modal-header"><h5 class="modal-title">Issue Book</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Member</label>
                <select class="form-select" name="member_id" required>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= (int)$m['MEMBER_ID'] ?>"><?= e($m['FULL_NAME']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="mb-3"><label class="form-label">Copy (only available shown)</label>
                <select class="form-select" name="copy_id" required>
                    <?php foreach ($copies as $c): ?>
                        <option value="<?= (int)$c['COPY_ID'] ?>"><?= e($c['BARCODE']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <input type="hidden" name="staff_id" value="<?= (int)$staffId ?>">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Issue</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
