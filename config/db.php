<?php
/**
 * Oracle connection via the OCI8 extension (php_oci8_19.dll).
 *
 * Setup in C:\xampp\php\php.ini:
 *   extension=oci8_19        ; (or extension=php_oci8_19.dll on older XAMPP)
 * Then restart Apache from the XAMPP control panel.
 *
 * Adjust the four constants below to match your Oracle XE install.
 * Default Oracle XE service name is usually "XE" or "XEPDB1".
 */

define('DB_HOST', 'localhost');          // Oracle host
define('DB_PORT', '1521');               // Oracle listener port
define('DB_SERVICE', 'XEPDB1');          // service name: XE / XEPDB1 / ORCLPDB1
define('DB_USER', 'library');            // dedicated Oracle user for this project
define('DB_PASS', 'library');            // LIBRARY user password

/**
 * Return a persistent OCI connection, cached per request.
 */
function db() {
    static $conn = null;
    if ($conn !== null) {
        return $conn;                    // cached (may be null if previous fail)
    }
    if (!function_exists('oci_connect')) {
        die('OCI8 extension not loaded. Enable extension=oci8_19 in php.ini and restart Apache.');
    }
    $cstr = '(DESCRIPTION='
          . '(ADDRESS=(PROTOCOL=TCP)(HOST=' . DB_HOST . ')(PORT=' . DB_PORT . '))'
          . '(CONNECT_DATA=(SERVICE_NAME=' . DB_SERVICE . ')))';

    $conn = @oci_connect(DB_USER, DB_PASS, $cstr, 'AL32UTF8');
    if (!$conn) {
        $e = oci_error();
        die('Oracle connection failed: ' . ($e['message'] ?? 'unknown error')
          . '<br><br>Check DB_USER / DB_PASS / DB_SERVICE in config/db.php and that the Oracle listener is running.');
    }
    return $conn;
}

/**
 * Run a query; returns the statement resource (use fetch_all/fetch_one).
 */
function db_query(string $sql, array $bind = []) {
    $conn = db();
    $stid = oci_parse($conn, $sql);
    foreach ($bind as $key => &$val) {
        // bind keys are like ":name"
        oci_bind_by_name($stid, $key, $val);
    }
    unset($val);
    if (!oci_execute($stid)) {
        $e = oci_error($stid);
        throw new RuntimeException($e['message'] ?? 'query failed');
    }
    return $stid;
}

/** Fetch all rows as associative array. */
function fetch_all(string $sql, array $bind = []): array {
    $stid = db_query($sql, $bind);
    oci_fetch_all($stid, $res, 0, -1, OCI_FETCHSTATEMENT_BY_ROW + OCI_ASSOC);
    return $res;
}

/** Fetch one row (assoc) or null. */
function fetch_one(string $sql, array $bind = []): ?array {
    $rows = fetch_all($sql, $bind);
    return $rows[0] ?? null;
}

/**
 * Call a stored procedure with IN params and return OUT params.
 * $in   : [':p_member_id' => 5, ...]
 * $outs : [':p_loan_id' => 20, ':p_status' => 120]   (value = max output length)
 *
 * Returns: [':p_loan_id' => '12', ':p_status' => 'OK']
 */
function call_proc(string $name, array $in, array $outs): array {
    $conn = db();
    $call = 'BEGIN ' . $name . '(';
    $parts = array_merge(array_keys($in), array_keys($outs));
    $call .= implode(',', $parts) . '); END;';

    $stid = oci_parse($conn, $call);

    // IN params (pass by reference is automatic for oci_bind_by_name)
    foreach ($in as $k => $v) {
        oci_bind_by_name($stid, $k, $in[$k]);
    }

    // OUT params: keep values in a local array (bind names contain ':',
    // which is not valid in a PHP variable name, so we must NOT use $$).
    $outVals = [];
    foreach ($outs as $k => $len) {
        $outVals[$k] = str_repeat(' ', $len);
        // a plain string variable bound by reference works fine
        oci_bind_by_name($stid, $k, $outVals[$k], $len);
    }

    if (!oci_execute($stid)) {
        $e = oci_error($stid);
        throw new RuntimeException($e['message'] ?? 'procedure failed');
    }

    foreach ($outVals as $k => $v) {
        $outVals[$k] = trim($v);
    }
    return $outVals;
}
