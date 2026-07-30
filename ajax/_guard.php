<?php
/** Shared AJAX bootstrap: JSON output + auth + role guard. */
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

/** Reject if not logged in. */
function ajax_require_login(): void {
    if (!is_logged_in()) json_out(['success' => false, 'message' => 'Not authenticated'], 401);
}

/** Reject if role not allowed. */
function ajax_require_role(string ...$roles): void {
    ajax_require_login();
    if (!in_array(current_user()['ROLE_NAME'], $roles, true)) {
        json_out(['success' => false, 'message' => 'Forbidden: insufficient role'], 403);
    }
}

/** Read JSON body (the JS posts application/json). */
function ajax_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}
