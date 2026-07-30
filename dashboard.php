<?php
require_once __DIR__ . '/config/config.php';
require_login();

$title = 'Dashboard';

// KPI counts (use simple SELECTs)
$totalBooks   = (int)(fetch_one("SELECT COUNT(*) C FROM book")['C'] ?? 0);
$totalCopies  = (int)(fetch_one("SELECT COUNT(*) C FROM book_copy")['C'] ?? 0);
$activeLoans  = (int)(fetch_one("SELECT COUNT(*) C FROM book_loan WHERE return_date IS NULL")['C'] ?? 0);
$overdue      = (int)(fetch_one("SELECT COUNT(*) C FROM v_overdue_loans")['C'] ?? 0);

// Chart data: loans per category (uses a view-less join for the demo)
$catRows = fetch_all(
    "SELECT cat.category_name AS label, COUNT(l.loan_id) AS cnt
     FROM   book_loan l
            JOIN book_copy c ON l.copy_id = c.copy_id
            JOIN book b      ON c.book_id = b.book_id
            JOIN category cat ON b.category_id = cat.category_id
     GROUP  BY cat.category_name
     ORDER  BY cat.category_name"
);
$catLabels = json_encode(array_column($catRows, 'LABEL'));
$catData   = json_encode(array_map('intval', array_column($catRows, 'CNT')));

// Recent loans (LEFT OUTER JOIN demo, most-recent first)
$recent = fetch_all(
    "SELECT *
     FROM ( SELECT m.full_name AS member, b.title,
                  l.issue_date AS issued, l.due_date AS due,
                  l.return_date AS returned, l.loan_id
           FROM   book_loan l
                  LEFT JOIN library_member m ON l.member_id = m.member_id
                  LEFT JOIN book_copy c      ON l.copy_id   = c.copy_id
                  LEFT JOIN book b           ON c.book_id   = b.book_id
           ORDER  BY l.issue_date DESC )
     WHERE  ROWNUM <= 8"
);

require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card kpi-card kpi-blue"><div class="card-body">
            <div class="kpi-value"><?= $totalBooks ?></div><div>Book Titles</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card kpi-green"><div class="card-body">
            <div class="kpi-value"><?= $totalCopies ?></div><div>Physical Copies</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card kpi-orange"><div class="card-body">
            <div class="kpi-value"><?= $activeLoans ?></div><div>Books On Loan</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card kpi-red"><div class="card-body">
            <div class="kpi-value"><?= $overdue ?></div><div>Overdue Loans</div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title">Loans by Category</h6>
            <canvas id="catChart" height="120"></canvas>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title">Recent Activity</h6>
            <?php if (!$recent): ?>
                <p class="text-muted small mb-0">No loans yet. Issue a book from the Loans page.</p>
            <?php else: ?>
            <ul class="list-group list-group-flush small">
                <?php foreach ($recent as $r): ?>
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span><?= e($r['MEMBER']) ?> · <em><?= e($r['TITLE']) ?></em></span>
                    <span class="text-muted"><?= format_date($r['ISSUED']) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<script>
const ctx = document.getElementById('catChart');
new Chart(ctx, {
    type: 'bar',
    data: { labels: <?= $catLabels ?>, datasets: [{
        label: 'Loans', data: <?= $catData ?>,
        backgroundColor: ['#4e73df','#1cc88a','#f6c23e','#e74a3b','#36b9cc','#858796']
    }]},
    options: { plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{stepSize:1}} } }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
