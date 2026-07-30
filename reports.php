<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN', 'LIBRARIAN');
$title = 'Reports Generation';

// Available aggregated views for report generation
$reports = [
    'category_summary' => [
        'title' => 'Category Summary Report',
        'view'  => 'v_category_report',
        'desc'  => 'Aggregated counts of titles, total copies, available inventory, and active loans per category.'
    ],
    'member_activity' => [
        'title' => 'Member Activity & Fines Report',
        'view'  => 'v_member_activity_report',
        'desc'  => 'Aggregated borrowing statistics, active loans, and fine breakdown per library member.'
    ],
    'book_stock' => [
        'title' => 'Book Title Stock Report',
        'view'  => 'v_book_stock',
        'desc'  => 'Inventory status per book title including total copies, available count, and on-loan count.'
    ],
    'financial_summary' => [
        'title' => 'Financial Summary Overview',
        'view'  => 'v_financial_summary',
        'desc'  => 'System-wide summary of total fine records, gross fines assessed, collected fines, and outstanding balances.'
    ]
];

$key = $_GET['report'] ?? 'category_summary';
if (!isset($reports[$key])) {
    $key = 'category_summary';
}

$currentReport = $reports[$key];
$viewName = $currentReport['view'];

try {
    $rows = fetch_all("SELECT * FROM $viewName");
} catch (Throwable $ex) {
    $rows = [];
    $error = $ex->getMessage();
}

// Handle CSV export request
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $key . '_report_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    if ($rows) {
        fputcsv($output, array_map('humanize', array_keys($rows[0])));
        foreach ($rows as $r) {
            fputcsv($output, array_values($r));
        }
    }
    fclose($output);
    exit;
}

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><?= e($currentReport['title']) ?></h4>
        <p class="text-muted small mb-0"><?= e($currentReport['desc']) ?></p>
    </div>
    <div class="d-print-none">
        <a href="?report=<?= e($key) ?>&export=csv" class="btn btn-outline-success btn-sm me-2">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Print Report
        </button>
    </div>
</div>

<div class="card mb-3 d-print-none">
    <div class="card-body py-2">
        <ul class="nav nav-pills card-header-pills">
            <?php foreach ($reports as $rKey => $rMeta): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $rKey === $key ? 'active' : '' ?>" href="?report=<?= e($rKey) ?>">
                        <?= e($rMeta['title']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
            <span class="text-muted small">
                <i class="bi bi-database me-1"></i> Source View: <code><?= e($viewName) ?></code>
            </span>
            <span class="text-muted small">
                Generated: <?= date('d M Y, h:i A') ?>
            </span>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger small"><?= e($error) ?></div>
        <?php else: ?>
            <?= table_to_html($rows) ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
