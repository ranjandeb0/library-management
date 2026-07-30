<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN','LIBRARIAN');
$title = 'Fines';

// v_outstanding_fines VIEW
$rows = fetch_all("SELECT * FROM v_outstanding_fines ORDER BY fine_date DESC");

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Outstanding Fines</h4>
</div>

<div class="card mb-3"><div class="card-body">
    <p class="text-muted small mb-0">
        <i class="bi bi-info-circle"></i>
        Fines are <strong>created automatically by a trigger</strong> (<code>trg_fine_on_return</code>)
        when a book is returned after its <code>due_date</code>. The amount = days late × the category's
        <code>fine_per_day</code>. Paying calls the <code>pay_fine()</code> procedure.
    </p>
</div></div>

<div class="card"><div class="card-body">
    <?php if (!$rows): ?>
        <p class="text-muted">No outstanding fines. 🎉</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light">
                <tr><th>Member</th><th>Book</th><th>Due</th><th>Returned</th>
                    <th>Amount</th><th>Fine Date</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['MEMBER_NAME']) ?></td>
                    <td><?= e($r['TITLE']) ?></td>
                    <td><?= format_date($r['DUE_DATE']) ?></td>
                    <td><?= format_date($r['RETURN_DATE']) ?></td>
                    <td><strong>$<?= number_format((float)$r['AMOUNT'], 2) ?></strong></td>
                    <td><?= format_date($r['FINE_DATE']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-success"
                                data-action="pay_fine"
                                data-fine_id="<?= (int)$r['FINE_ID'] ?>"
                                data-confirm="Mark this fine as paid?">
                            <i class="bi bi-check2-circle"></i> Pay
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
