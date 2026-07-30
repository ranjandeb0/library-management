<?php
/** Global app bootstrap: session + DB + helpers, included by every page. */
session_start();
require_once __DIR__ . '/db.php';

define('APP_NAME', 'Library Management System');
define('BASE_URL', '');                 // served from the project root

/* ---------- Auth / session helpers ---------- */

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role(string ...$roles): void {
    require_login();
    $u = current_user();
    if (!in_array($u['ROLE_NAME'], $roles, true)) {
        http_response_code(403);
        die('403 - You do not have permission to view this page.');
    }
}

function login(string $username, string $password): bool {
    // SHA1 to match the seed hashes; (swap for password_hash in production)
    $hash = sha1($password);
    $user = fetch_one(
        "SELECT user_id, username, full_name, role_name, email
         FROM   library_user
         WHERE  LOWER(username) = LOWER(:u) AND password_hash = :h AND is_active = 'Y'",
        [':u' => $username, ':h' => $hash]
    );
    if ($user) {
        $normalized = [];
        foreach ($user as $k => $v) {           // normalise Oracle UPPER-CASE keys to both cases
            $normalized[strtoupper($k)] = $v;
            $normalized[strtolower($k)] = $v;
        }
        $_SESSION['user'] = $normalized;
        return true;
    }
    return false;
}

function logout(): void {
    $_SESSION = [];
    session_destroy();
}

/* ---------- Output / formatting helpers ---------- */

/** Oracle returns uppercase keys + LOB/date as strings. Normalise + esc. */
function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Pretty column header from "BOOK_TITLE" -> "Book Title". */
function humanize(string $col): string {
    return ucwords(strtolower(str_replace('_', ' ', $col)));
}

function format_date(?string $d): string {
    if (!$d) return '—';
    $t = strtotime($d);
    return $t ? date('d M Y', $t) : e($d);
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/** Read a table's rows into an HTML <table> (used by the Concepts page). */
function table_to_html(array $rows): string {
    if (!$rows) return '<p class="text-muted">No rows returned.</p>';
    $cols = array_keys($rows[0]);
    $h = '<div class="table-responsive"><table class="table table-sm table-striped table-bordered">'
       . '<thead class="table-dark"><tr>';
    foreach ($cols as $c) $h .= '<th>' . e(humanize($c)) . '</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr>';
        foreach ($cols as $c) $h .= '<td>' . e((string)$r[$c]) . '</td>';
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
}
