<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN');
$title = 'SQL Console';

$result   = null;   // query result rows
$affected = null;   // rows affected for DML
$error    = null;
$execTime = null;
$sql      = '';
$isDML    = false;

// A small list of dangerous single-word commands to block
$BLOCKED = ['DROP','TRUNCATE','DELETE','UPDATE','INSERT','ALTER','CREATE','GRANT','REVOKE'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql     = trim($_POST['sql'] ?? '');
    $sql     = rtrim($sql, "; \t\n\r");   // Oracle OCI does not accept a trailing semicolon
    $confirm = !empty($_POST['confirm_dml']);

    // Detect DML (non-SELECT)
    $firstWord = strtoupper(strtok($sql, " \t\n\r"));
    $isDML = $firstWord !== 'SELECT' && $firstWord !== 'WITH' && $firstWord !== 'SHOW';

    if ($sql) {
        $t0 = microtime(true);
        try {
            $conn = db();
            $stid = oci_parse($conn, $sql);

            if ($isDML && !$confirm) {
                // Don't execute; ask user to confirm
                $error = '__CONFIRM_DML__';
            } else {
                if (!oci_execute($stid, $isDML ? OCI_NO_AUTO_COMMIT : OCI_COMMIT_ON_SUCCESS)) {
                    $e = oci_error($stid);
                    throw new RuntimeException($e['message'] ?? 'Execution failed');
                }

                if ($isDML) {
                    oci_commit($conn);
                    $affected = oci_num_rows($stid);
                } else {
                    oci_fetch_all($stid, $result, 0, -1, OCI_FETCHSTATEMENT_BY_ROW + OCI_ASSOC);
                }
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
        $execTime = round((microtime(true) - $t0) * 1000, 1);
    }
}

require __DIR__ . '/includes/header.php';
?>
<style>
/* ── SQL Console styles ── */
.console-wrap {
    background: #0f1117;
    border-radius: 1rem;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,.35);
}
.console-topbar {
    background: #1a1d27;
    padding: .65rem 1.2rem;
    display: flex;
    align-items: center;
    gap: .6rem;
    border-bottom: 1px solid #2a2d3d;
}
.console-topbar .dot { width:13px;height:13px;border-radius:50%; }
.dot-red{background:#ff5f57;} .dot-yellow{background:#febc2e;} .dot-green{background:#28c840;}
.console-label { color:#8b8fa8; font-size:.78rem; font-family:'Consolas',monospace; margin-left:.4rem; }

.editor-area {
    position: relative;
    background: #0f1117;
}
#sqlInput {
    width: 100%;
    min-height: 160px;
    max-height: 380px;
    resize: vertical;
    background: transparent;
    color: #e0e6ff;
    border: none;
    outline: none;
    font-family: 'Consolas', 'Courier New', monospace;
    font-size: .92rem;
    line-height: 1.6;
    padding: 1.1rem 1.4rem;
    box-sizing: border-box;
    caret-color: #7c9dff;
    tab-size: 4;
}
#sqlInput::placeholder { color: #3a3f5c; }
#sqlInput:focus { background: #0c0e18; }

.console-footer {
    background: #1a1d27;
    border-top: 1px solid #2a2d3d;
    padding: .6rem 1.2rem;
    display: flex;
    align-items: center;
    gap: .8rem;
}
.btn-run {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: #fff;
    border: none;
    border-radius: .5rem;
    padding: .42rem 1.4rem;
    font-size: .87rem;
    font-weight: 600;
    letter-spacing: .02em;
    display: flex;
    align-items: center;
    gap: .45rem;
    cursor: pointer;
    transition: opacity .2s;
}
.btn-run:hover { opacity: .88; }
.btn-clear {
    background: #2a2d3d;
    color: #8b8fa8;
    border: none;
    border-radius: .5rem;
    padding: .42rem 1rem;
    font-size: .85rem;
    cursor: pointer;
    transition: background .2s;
}
.btn-clear:hover { background: #333655; color: #c0c4d8; }
.kbd-hint { color: #3a3f5c; font-size: .75rem; font-family: monospace; margin-left: auto; }

/* ── Result pane ── */
.result-pane { border-radius: 0 0 1rem 1rem; background: #0f1117; }
.result-header {
    display: flex; align-items: center; gap: .8rem;
    padding: .75rem 1.2rem;
    background: #151822;
    border-top: 2px solid #2a2d3d;
    font-size: .8rem; font-family: monospace;
}
.pill-ok  { background:#1b3a2a; color:#34d399; padding: 2px 10px; border-radius:50px; }
.pill-err { background:#3b1a1a; color:#f87171; padding: 2px 10px; border-radius:50px; }
.pill-warn { background:#3b2e0e; color:#fbbf24; padding: 2px 10px; border-radius:50px; }
.exec-time { color: #4b5072; margin-left: auto; }

.result-body { padding: 1.1rem 1.2rem; overflow-x: auto; }
.result-table { width: 100%; border-collapse: collapse; font-size: .82rem; font-family: 'Consolas', monospace; }
.result-table thead tr { border-bottom: 1px solid #2a2d3d; }
.result-table thead th { color: #7c9dff; padding: .45rem .8rem; text-align: left; font-weight:600; white-space:nowrap; }
.result-table tbody tr { border-bottom: 1px solid #1a1d27; transition: background .15s; }
.result-table tbody tr:hover { background: #1a1d27; }
.result-table td { color: #c9d1f8; padding: .4rem .8rem; white-space: pre; }
.null-val { color: #3a3f5c; font-style: italic; }

.no-rows { color: #4b5072; font-family: monospace; font-size: .85rem; padding: .8rem 0; }
.error-msg { color: #f87171; font-family: monospace; font-size: .85rem; white-space: pre-wrap; word-break: break-all; }
.affected-msg { color: #34d399; font-family: monospace; font-size: .88rem; }

/* quick query chips */
.quick-queries { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1.2rem; }
.quick-btn {
    background: #1a1d27; border: 1px solid #2a2d3d; color: #8b8fa8;
    border-radius: .45rem; padding: .3rem .8rem; font-size: .78rem;
    font-family: monospace; cursor: pointer; transition: all .2s;
}
.quick-btn:hover { background: #2a2d3d; color: #e0e6ff; border-color: #3b82f6; }

/* confirm banner */
.confirm-banner {
    background: #2c1a04; border: 1px solid #7c4a00;
    border-radius: .6rem; padding: .9rem 1.2rem; color: #fbbf24;
    font-size: .87rem; font-family: monospace;
}

/* history */
.history-item {
    background: #1a1d27; border: 1px solid #2a2d3d;
    border-radius: .4rem; padding: .5rem .85rem;
    color: #8b8fa8; font-size: .78rem; font-family: monospace;
    cursor: pointer; transition: all .15s; white-space: nowrap;
    overflow: hidden; text-overflow: ellipsis; max-width: 100%;
}
.history-item:hover { background: #2a2d3d; color: #c9d1f8; border-color: #3b82f6; }
</style>

<div class="d-flex align-items-center mb-3 gap-2">
    <i class="bi bi-terminal-fill fs-4 text-primary"></i>
    <div>
        <h4 class="mb-0">SQL Console</h4>
        <p class="text-muted small mb-0">Run live Oracle SQL queries against the library database</p>
    </div>
    <span class="badge bg-danger ms-auto">ADMIN ONLY</span>
</div>

<!-- Quick Queries -->
<div class="quick-queries">
    <?php
    $quickQueries = [
        'All Books'           => 'SELECT book_id, title, author FROM book ORDER BY book_id',
        'Active Loans'        => "SELECT * FROM v_member_loan_history WHERE status = 'ON_LOAN'",
        'Overdue Loans'       => 'SELECT * FROM v_overdue_loans',
        'Outstanding Fines'   => 'SELECT * FROM v_outstanding_fines',
        'Category Report'     => 'SELECT * FROM v_category_report ORDER BY total_titles DESC',
        'Member Activity'     => 'SELECT * FROM v_member_activity_report ORDER BY total_loans DESC',
        'Financial Summary'   => 'SELECT * FROM v_financial_summary',
        'User Accounts'       => 'SELECT user_id, username, full_name, role_name, is_active FROM library_user',
        'All Tables'          => "SELECT table_name FROM user_tables ORDER BY table_name",
        'Audit Log (10)'      => 'SELECT * FROM loan_audit ORDER BY changed_at DESC FETCH FIRST 10 ROWS ONLY',
    ];
    foreach ($quickQueries as $label => $q): ?>
        <button type="button" class="quick-btn" onclick="setQuery(<?= htmlspecialchars(json_encode($q), ENT_QUOTES) ?>)">
            <?= e($label) ?>
        </button>
    <?php endforeach; ?>
</div>

<!-- SQL Console card -->
<div class="console-wrap mb-4">
    <!-- Title bar -->
    <div class="console-topbar">
        <span class="dot dot-red"></span>
        <span class="dot dot-yellow"></span>
        <span class="dot dot-green"></span>
        <span class="console-label">library@localhost:1521/XEPDB1 &gt; sql_console.php</span>
    </div>

    <!-- Editor -->
    <form method="POST" id="consoleForm">
        <div class="editor-area">
            <textarea id="sqlInput" name="sql" spellcheck="false"
                placeholder="-- Enter your SQL here&#10;-- e.g. SELECT * FROM book FETCH FIRST 10 ROWS ONLY"><?= e($sql) ?></textarea>
        </div>
        <?php if ($isDML && $error === '__CONFIRM_DML__'): ?>
            <input type="hidden" name="confirm_dml" value="1">
        <?php endif; ?>
        <div class="console-footer">
            <button type="submit" class="btn-run" id="runBtn">
                <i class="bi bi-play-fill"></i> Run Query
            </button>
            <button type="button" class="btn-clear" onclick="clearEditor()">
                <i class="bi bi-x-lg"></i> Clear
            </button>
            <span class="kbd-hint">Ctrl+Enter to execute</span>
        </div>
    </form>

    <!-- Result pane -->
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sql): ?>
    <div class="result-pane">
        <div class="result-header">
            <?php if ($error === '__CONFIRM_DML__'): ?>
                <span class="pill-warn">⚠ Confirm Required</span>
                <span style="color:#fbbf24">DML statement detected</span>
            <?php elseif ($error): ?>
                <span class="pill-err">✗ Error</span>
            <?php elseif ($isDML): ?>
                <span class="pill-ok">✓ DML Success</span>
                <span style="color:#34d399"><?= (int)$affected ?> row(s) affected</span>
            <?php else: ?>
                <span class="pill-ok">✓ <?= count($result ?? []) ?> row(s)</span>
            <?php endif; ?>
            <?php if ($execTime !== null): ?>
                <span class="exec-time"><i class="bi bi-clock"></i> <?= $execTime ?>ms</span>
            <?php endif; ?>
        </div>

        <div class="result-body">
            <?php if ($error === '__CONFIRM_DML__'): ?>
                <div class="confirm-banner mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    You are about to run a <strong>DML statement</strong> (<?= e(strtoupper(strtok($sql, " \t\n\r"))) ?>).
                    This will <strong>permanently modify</strong> data. Click below to confirm.
                </div>
                <form method="POST">
                    <input type="hidden" name="sql" value="<?= e($sql) ?>">
                    <input type="hidden" name="confirm_dml" value="1">
                    <button type="submit" class="btn btn-warning btn-sm fw-bold me-2">
                        <i class="bi bi-check-circle me-1"></i> Yes, execute it
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('consoleForm').reset()">
                        Cancel
                    </button>
                </form>
            <?php elseif ($error): ?>
                <div class="error-msg"><i class="bi bi-bug me-1"></i><?= e($error) ?></div>
            <?php elseif ($isDML): ?>
                <div class="affected-msg"><i class="bi bi-check2-circle me-1"></i>
                    Statement executed successfully. <?= (int)$affected ?> row(s) affected. Changes committed.
                </div>
            <?php elseif (!empty($result)): ?>
                <table class="result-table">
                    <thead>
                        <tr>
                            <?php foreach (array_keys($result[0]) as $col): ?>
                                <th><?= e($col) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result as $row): ?>
                            <tr>
                                <?php foreach ($row as $val): ?>
                                    <td><?php if ($val === null || $val === ''): ?>
                                        <span class="null-val">NULL</span>
                                    <?php else: ?>
                                        <?= e((string)$val) ?>
                                    <?php endif; ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-rows">— No rows returned —</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Query History -->
<div id="historySection" style="display:none">
    <h6 class="text-muted small fw-semibold mb-2"><i class="bi bi-clock-history me-1"></i>Recent Queries</h6>
    <div id="historyList" class="d-flex flex-column gap-1"></div>
</div>

<script>
const HISTORY_KEY = 'sql_console_history';
const MAX_HISTORY = 12;

function getHistory() {
    try { return JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]'); }
    catch { return []; }
}

function saveToHistory(sql) {
    let h = getHistory().filter(s => s !== sql);
    h.unshift(sql);
    h = h.slice(0, MAX_HISTORY);
    localStorage.setItem(HISTORY_KEY, JSON.stringify(h));
}

function renderHistory() {
    const h = getHistory();
    const list = document.getElementById('historyList');
    const section = document.getElementById('historySection');
    if (!h.length) { section.style.display = 'none'; return; }
    section.style.display = 'block';
    list.innerHTML = h.map(q =>
        `<div class="history-item" onclick="setQuery(${JSON.stringify(q)})" title="${q.replace(/"/g,'&quot;')}">${q.replace(/\s+/g,' ')}</div>`
    ).join('');
}

function setQuery(sql) {
    document.getElementById('sqlInput').value = sql;
    document.getElementById('sqlInput').focus();
}

function clearEditor() {
    document.getElementById('sqlInput').value = '';
    document.getElementById('sqlInput').focus();
}

// Save to history on submit
document.getElementById('consoleForm').addEventListener('submit', function() {
    const sql = document.getElementById('sqlInput').value.trim();
    if (sql) saveToHistory(sql);
});

// Ctrl+Enter shortcut
document.getElementById('sqlInput').addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'Enter') {
        const sql = this.value.trim();
        if (sql) saveToHistory(sql);
        document.getElementById('consoleForm').submit();
    }
    // Tab key inserts spaces instead of focusing next element
    if (e.key === 'Tab') {
        e.preventDefault();
        const s = this.selectionStart, end = this.selectionEnd;
        this.value = this.value.substring(0, s) + '    ' + this.value.substring(end);
        this.selectionStart = this.selectionEnd = s + 4;
    }
});

// Init
renderHistory();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
