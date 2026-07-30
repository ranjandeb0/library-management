<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN');
$title = 'Views Demo';

// All views created in 02_views.sql, selectable in one place
$views = [
    'v_available_books',
    'v_book_stock',
    'v_overdue_loans',
    'v_member_loan_history',
    'v_outstanding_fines',
    'v_catalogue',
    'v_category_report',
    'v_member_activity_report',
    'v_financial_summary',
];
$current = $_GET['v'] ?? 'v_available_books';
if (!in_array($current, $views, true)) $current = 'v_available_books';

try {
    $rows = fetch_all("SELECT * FROM $current FETCH FIRST 50 ROWS ONLY");
} catch (Throwable $ex) {
    $rows = []; $error = $ex->getMessage();
}

require __DIR__ . '/includes/header.php';
?>
<h4 class="mb-1">Views — Virtual Tables</h4>
<p class="text-muted">
    A view is a stored <code>SELECT</code> that behaves like a table but stores no data itself.
    Pick one to inspect its current contents — each view is defined in <code>sql/02_views.sql</code>.
</p>

<ul class="nav nav-pills mb-3 flex-wrap">
    <?php foreach ($views as $v): ?>
        <li class="nav-item">
            <a class="nav-link <?= $v === $current ? 'active' : '' ?>" href="?v=<?= $v ?>">
                <code><?= $v ?></code>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="card"><div class="card-body">
    <h6 class="card-title">SELECT * FROM <code><?= e($current) ?></code></h6>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger small"><?= e($error) ?></div>
    <?php else: ?>
        <?= table_to_html($rows) ?>
    <?php endif; ?>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
