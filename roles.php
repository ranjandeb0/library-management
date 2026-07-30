<?php
require_once __DIR__ . '/config/config.php';
require_role('ADMIN');
$title = 'Roles & Access Control';

// Show DBA-style role info via role_tab_privs (best effort; may be empty
// for non-DBA schemas, so we also show the conceptual mapping below).
try {
    $privs = fetch_all(
        "SELECT role, table_name, privilege
         FROM   role_tab_privs
         WHERE  role IN ('LIB_ADMIN_ROLE','LIB_LIBRARIAN_ROLE','LIB_MEMBER_ROLE')
         ORDER  BY role, table_name, privilege");
} catch (Throwable $e) {
    $privs = [];
}

$users = fetch_all("SELECT user_id, username, full_name, role_name, email, is_active FROM library_user ORDER BY username");

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h4 class="mb-0">Roles &amp; Access Control</h4>
        <small class="text-muted">Demonstrates <strong>DCL</strong>: <code>CREATE ROLE</code>, <code>GRANT</code>, <code>REVOKE</code></small>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus-fill"></i> Add User Account
    </button>
</div>

<p class="text-muted small">
    Three roles (<code>lib_admin_role</code>, <code>lib_librarian_role</code>, <code>lib_member_role</code>)
    are defined in <code>sql/05_roles.sql</code>. The PHP application mirrors these at the application layer too.
</p>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card h-100 border-danger"><div class="card-body">
            <h6 class="text-danger">ADMIN</h6>
            <p class="small mb-0">Full privileges on every table + execute on all procedures. Manages users.</p>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-primary"><div class="card-body">
            <h6 class="text-primary">LIBRARIAN</h6>
            <p class="small mb-0">CRUD on books, copies, loans, fines, reservations. <strong>Cannot</strong> manage users or roles.</p>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-success"><div class="card-body">
            <h6 class="text-success">MEMBER</h6>
            <p class="small mb-0">Read-only access to the catalogue and views via <code>WITH READ ONLY</code>.</p>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title">Application User Accounts</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead class="table-light"><tr><th>Username</th><th>Name</th><th>Role</th><th>Active</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><code><?= e($u['USERNAME']) ?></code></td>
                            <td><?= e($u['FULL_NAME']) ?></td>
                            <td><span class="badge bg-primary"><?= e($u['ROLE_NAME']) ?></span></td>
                            <td><?= $u['IS_ACTIVE']==='Y' ? '✅ Active' : '⛔ Suspended' ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-secondary me-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUser<?= (int)$u['USER_ID'] ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        data-action="delete_user"
                                        data-user_id="<?= (int)$u['USER_ID'] ?>"
                                        data-confirm="Are you sure you want to delete user '<?= e($u['USERNAME']) ?>'?">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>

                        <!-- Edit User Modal -->
                        <div class="modal fade" id="editUser<?= (int)$u['USER_ID'] ?>" tabindex="-1">
                          <div class="modal-dialog">
                            <div class="modal-content">
                              <form data-ajax="ajax/edit_user.php">
                                <input type="hidden" name="user_id" value="<?= (int)$u['USER_ID'] ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit User Account (<?= e($u['USERNAME']) ?>)</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Role</label>
                                        <select class="form-select" name="role_name">
                                            <option value="ADMIN" <?= $u['ROLE_NAME']==='ADMIN'?'selected':'' ?>>ADMIN</option>
                                            <option value="LIBRARIAN" <?= $u['ROLE_NAME']==='LIBRARIAN'?'selected':'' ?>>LIBRARIAN</option>
                                            <option value="MEMBER" <?= $u['ROLE_NAME']==='MEMBER'?'selected':'' ?>>MEMBER</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Account Status</label>
                                        <select class="form-select" name="is_active">
                                            <option value="Y" <?= $u['IS_ACTIVE']==='Y'?'selected':'' ?>>Y — Active</option>
                                            <option value="N" <?= $u['IS_ACTIVE']==='N'?'selected':'' ?>>N — Disabled</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Reset Password (leave blank to keep current)</label>
                                        <input class="form-control" name="password" type="password" placeholder="New password">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Update User</button>
                                </div>
                              </form>
                            </div>
                          </div>
                        </div>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title">Granted Table Privileges <small class="text-muted">(role_tab_privs)</small></h6>
            <?php if (!$privs): ?>
                <p class="small text-muted">
                    No row-level grants visible to the current schema (run <code>05_roles.sql</code> as SYSTEM,
                    or query <code>dba_role_privs</code> for full detail). The conceptual mapping above still applies.
                </p>
            <?php else: ?>
                <?= table_to_html($privs) ?>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/add_user.php">
        <div class="modal-header"><h5 class="modal-title">Create User Account</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label">Username</label>
                <input class="form-control" name="username" required></div>
            <div class="mb-2"><label class="form-label">Password</label>
                <input class="form-control" name="password" type="password" required></div>
            <div class="mb-2"><label class="form-label">Full Name</label>
                <input class="form-control" name="full_name" required></div>
            <div class="mb-2"><label class="form-label">Email</label>
                <input class="form-control" name="email" type="email"></div>
            <div class="mb-2"><label class="form-label">Role</label>
                <select class="form-select" name="role_name">
                    <option value="ADMIN">ADMIN</option>
                    <option value="LIBRARIAN" selected>LIBRARIAN</option>
                    <option value="MEMBER">MEMBER</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Create Account</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
