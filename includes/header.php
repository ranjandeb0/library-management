<?php
/** Reusable page header. Expects $title (page title) to be set. */
$title = $title ?? APP_NAME;
$u = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="wrapper d-flex">
    <!-- Sidebar -->
    <?php if (is_logged_in()): ?>
    <aside class="sidebar bg-dark text-white p-0" id="sidebar">
        <div class="sidebar-brand p-3 text-center border-bottom border-secondary">
            <i class="bi bi-book-half fs-3"></i>
            <div class="fw-bold">DIU Library</div>
        </div>
        <nav class="nav flex-column p-2">
            <?php
            $nav = [
                ['dashboard.php','bi-speedometer2','Dashboard','*'],
                ['books.php','bi-journal-book','Books','*'],
                ['categories.php','bi-tags','Categories','*'],
                ['copies.php','bi-layers','Book Copies','*'],
                ['members.php','bi-people','Members','*'],
                ['loans.php','bi-arrow-left-right','Loans','*'],
                ['fines.php','bi-currency-exchange','Fines','ADMIN,LIBRARIAN'],
                ['reservations.php','bi-bookmark','Reservations','*'],
                ['audit.php','bi-clock-history','Audit Log','ADMIN,LIBRARIAN'],
                ['reports.php','bi-file-earmark-bar-graph','Reports','ADMIN,LIBRARIAN'],
                ['sql_console.php','bi-terminal','SQL Console','ADMIN'],
                ['concepts.php','bi-mortarboard','DBMS Concepts','ADMIN'],
                ['views_demo.php','bi-eye','Views Demo','ADMIN'],
                ['roles.php','bi-shield-lock','Roles & Access','ADMIN'],
            ];
            foreach ($nav as [$href,$icon,$label,$roles]) {
                if ($roles === '*' || in_array($u['ROLE_NAME'], explode(',', $roles))) {
                    $navActive = (basename($_SERVER['PHP_SELF']) === $href) ? 'active' : '';
                    echo "<a class='nav-link text-white $navActive' href='$href'>"
                       . "<i class='bi $icon me-2'></i>$label</a>";
                }
            }
            ?>
        </nav>
    </aside>
    <?php endif; ?>

    <!-- Main content -->
    <div class="content flex-grow-1">
        <?php if (is_logged_in()): ?>
        <header class="topbar d-flex align-items-center justify-content-between px-3 py-2 bg-white border-bottom shadow-sm">
            <div>
                <button class="btn btn-sm btn-outline-secondary d-md-none" id="menuToggle"><i class="bi bi-list"></i></button>
                <span class="fw-semibold text-secondary"><?= e($title) ?></span>
            </div>
            <div class="dropdown">
                <a class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" href="#">
                    <i class="bi bi-person-circle"></i>
                    <?= e($u['FULL_NAME']) ?>
                    <span class="badge bg-primary ms-1"><?= e($u['ROLE_NAME']) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </header>
        <?php endif; ?>
        <main class="p-4">
