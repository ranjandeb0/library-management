<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN','LIBRARIAN');
$title = 'Audit Log';

$rows = fetch_all("SELECT * FROM loan_audit ORDER BY audit_id DESC");

require __DIR__ . '/includes/header.php';
?>
<h4 class="mb-1">Loan Audit Log</h4>
<p class="text-muted small mb-3">
    Every INSERT / UPDATE / DELETE on <code>book_loan</code> is automatically recorded here by the
    <code>trg_loan_audit</code> <strong>AFTER</strong> trigger — the audit-history pattern from the
    Triggers lecture. Notice it fires on issue, on return, and on delete.
</p>

<div class="card"><div class="card-body">
    <?php if (!$rows): ?><p class="text-muted">No audit entries yet. Issue or return a book to see rows appear.</p><?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm table-hover table-bordered">
            <thead class="table-light"><tr>
                <th>#</th><th>Loan</th><th>Action</th><th>By</th><th>When</th><th>Details</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $badge = ['INSERT'=>'success','UPDATE'=>'warning text-dark','DELETE'=>'danger'][$r['ACTION']] ?? 'secondary';
            ?>
                <tr>
                    <td><?= (int)$r['AUDIT_ID'] ?></td>
                    <td><?= (int)$r['LOAN_ID'] ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= e($r['ACTION']) ?></span></td>
                    <td><?= e($r['ACTION_BY']) ?></td>
                    <td><?= format_date($r['ACTION_TIME']) ?></td>
                    <td class="small"><?= e($r['DETAILS']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
