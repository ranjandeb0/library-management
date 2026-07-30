<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN');
$title = 'DBMS Concepts';

// Run each demo query live and render results. Toggle via ?demo=inner
$demos = [
    'inner' => [
        'label' => 'INNER JOIN',
        'sql' => "SELECT m.full_name AS member, b.title, l.due_date AS due
                  FROM library_member m
                       INNER JOIN book_loan l ON m.member_id = l.member_id
                       INNER JOIN book_copy c ON l.copy_id = c.copy_id
                       INNER JOIN book b      ON c.book_id = b.book_id
                  WHERE l.return_date IS NULL",
        'note' => 'Only members who currently have an active loan.',
    ],
    'left' => [
        'label' => 'LEFT OUTER JOIN',
        'sql' => "SELECT m.full_name AS member, b.title
                  FROM library_member m
                       LEFT JOIN book_loan l ON m.member_id = l.member_id
                       LEFT JOIN book_copy c ON l.copy_id = c.copy_id
                       LEFT JOIN book b      ON c.book_id = b.book_id",
        'note' => 'Every member appears; NULL title if they have no loan.',
    ],
    'right' => [
        'label' => 'RIGHT OUTER JOIN',
        'sql' => "SELECT m.full_name AS member, b.title
                  FROM library_member m
                       RIGHT JOIN book_loan l ON m.member_id = l.member_id
                       RIGHT JOIN book_copy c ON l.copy_id = c.copy_id
                       RIGHT JOIN book b      ON c.book_id = b.book_id",
        'note' => 'Every book appears, even with no loans.',
    ],
    'self' => [
        'label' => 'SELF JOIN',
        'sql' => "SELECT a.title AS book1, b.title AS book2, a.author
                  FROM book a JOIN book b
                  ON a.author = b.author AND a.book_id < b.book_id",
        'note' => 'A table joined to itself — pairs of books sharing an author.',
    ],
    'cross' => [
        'label' => 'CROSS JOIN (Cartesian)',
        'sql' => "SELECT c.category_name, b.title
                  FROM category c CROSS JOIN book b",
        'note' => 'Every category × every book = R × S from relational algebra.',
    ],
    'natural' => [
        'label' => 'NATURAL JOIN',
        'sql' => "SELECT *
                  FROM book JOIN category USING (category_id)
                  FETCH FIRST 5 ROWS ONLY",
        'note' => 'Auto-joins on the shared column, drops the duplicate.',
    ],
    'proj' => [
        'label' => 'π Projection (SELECT cols)',
        'sql' => "SELECT title, author FROM book",
        'note' => 'Relational algebra projection π(title, author).',
    ],
    'sel' => [
        'label' => 'σ Selection (WHERE)',
        'sql' => "SELECT * FROM book WHERE price > 50",
        'note' => 'Relational algebra selection σ(price > 50).',
    ],
    'theta' => [
        'label' => 'θ Theta Join',
        'sql' => "SELECT b.title, cat.category_name, b.price, cat.fine_per_day
                  FROM book b JOIN category cat
                  ON b.price > cat.fine_per_day",
        'note' => 'Join condition uses <em>any</em> operator (here “>”), not just equality.',
    ],
];

$current = $_GET['demo'] ?? 'inner';
$activeDemo = $demos[$current] ?? $demos['inner'];

try {
    $result = fetch_all($activeDemo['sql']);
} catch (Throwable $ex) {
    $result = [];
    $error = $ex->getMessage();
}

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="mb-0">DBMS Concepts — Live</h4>
    <span class="badge bg-info">Joins &amp; Relational Algebra</span>
</div>
<p class="text-muted">
    Each tab runs a real Oracle query against your database so you can see the exact join / algebra
    operator from the lectures. Great for the viva / explanation.
</p>

<ul class="nav nav-pills mb-3 flex-wrap">
    <?php foreach ($demos as $key => $d): ?>
        <li class="nav-item">
            <a class="nav-link <?= $key === $current ? 'active' : '' ?>" href="?demo=<?= $key ?>"><?= $d['label'] ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title"><?= e($activeDemo['label']) ?></h6>
            <div class="code-block"><?= e($activeDemo['sql']) ?></div>
            <p class="small text-muted mt-3 mb-0"><?= $activeDemo['note'] /* note has safe markup */ ?></p>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title">Result (<?= count($result) ?> rows)</h6>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php else: ?>
                <?= table_to_html($result) ?>
            <?php endif; ?>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
