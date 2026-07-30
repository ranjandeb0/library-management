<?php
require_once __DIR__ . '/config/config.php';
require_login();
$title = 'Members';

// Fetch members along with loan counts (LEFT JOIN)
$rows = fetch_all(
    "SELECT m.member_id, m.full_name, m.email, m.phone, m.gender,
            m.status, m.join_date,
            COUNT(l.loan_id) AS total_loans,
            SUM(CASE WHEN l.return_date IS NULL THEN 1 ELSE 0 END) AS active_loans
     FROM   library_member m
            LEFT JOIN book_loan l ON m.member_id = l.member_id
     GROUP  BY m.member_id, m.full_name, m.email, m.phone, m.gender, m.status, m.join_date
     ORDER  BY m.full_name");

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Library Members</h4>
    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMember">
        <i class="bi bi-person-plus"></i> Add Member
    </button>
    <?php endif; ?>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Name</th><th>Email</th><th>Phone</th><th>Gender</th>
                    <th>Status</th><th class="text-center">Loans</th><th class="text-center">Active</th>
                    <th>Joined</th>
                    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r):
                $badge = $r['STATUS']==='ACTIVE' ? 'success' : ($r['STATUS']==='SUSPENDED'?'warning text-dark':'secondary');
            ?>
                <tr>
                    <td><strong><?= e($r['FULL_NAME']) ?></strong></td>
                    <td><?= e($r['EMAIL']) ?></td>
                    <td><?= e($r['PHONE']) ?></td>
                    <td><?= e($r['GENDER']) ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= e($r['STATUS']) ?></span></td>
                    <td class="text-center"><?= (int)$r['TOTAL_LOANS'] ?></td>
                    <td class="text-center"><?= (int)$r['ACTIVE_LOANS'] ?></td>
                    <td><?= format_date($r['JOIN_DATE']) ?></td>
                    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                    <td>
                        <button class="btn btn-sm btn-outline-secondary me-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editMember<?= (int)$r['MEMBER_ID'] ?>">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-outline-danger"
                                data-action="delete_member"
                                data-member_id="<?= (int)$r['MEMBER_ID'] ?>"
                                data-confirm="Are you sure you want to delete member '<?= e($r['FULL_NAME']) ?>'?">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                    <?php endif; ?>
                </tr>

                <!-- Edit Member Modal -->
                <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                <div class="modal fade" id="editMember<?= (int)$r['MEMBER_ID'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form data-ajax="ajax/edit_member.php">
                        <input type="hidden" name="member_id" value="<?= (int)$r['MEMBER_ID'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Member</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-2"><label class="form-label">Full Name</label>
                                <input class="form-control" name="full_name" value="<?= e($r['FULL_NAME']) ?>" required></div>
                            <div class="mb-2"><label class="form-label">Email</label>
                                <input class="form-control" name="email" type="email" value="<?= e($r['EMAIL']) ?>"></div>
                            <div class="row g-2">
                                <div class="col-6"><label class="form-label">Phone</label>
                                    <input class="form-control" name="phone" value="<?= e($r['PHONE']) ?>"></div>
                                <div class="col-6"><label class="form-label">Gender</label>
                                    <select class="form-select" name="gender">
                                        <option <?= $r['GENDER']==='Male'?'selected':'' ?>>Male</option>
                                        <option <?= $r['GENDER']==='Female'?'selected':'' ?>>Female</option>
                                        <option <?= $r['GENDER']==='Other'?'selected':'' ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-2"><label class="form-label">Account Status</label>
                                <select class="form-select" name="status">
                                    <option value="ACTIVE" <?= $r['STATUS']==='ACTIVE'?'selected':'' ?>>ACTIVE</option>
                                    <option value="SUSPENDED" <?= $r['STATUS']==='SUSPENDED'?'selected':'' ?>>SUSPENDED</option>
                                    <option value="CLOSED" <?= $r['STATUS']==='CLOSED'?'selected':'' ?>>CLOSED</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Member</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div></div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMember" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/add_member.php">
        <div class="modal-header"><h5 class="modal-title">Add Member</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label">Full Name</label>
                <input class="form-control" name="full_name" required></div>
            <div class="mb-2"><label class="form-label">Email</label>
                <input class="form-control" name="email" type="email"></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Phone</label>
                    <input class="form-control" name="phone"></div>
                <div class="col-6"><label class="form-label">Gender</label>
                    <select class="form-select" name="gender">
                        <option>Male</option><option>Female</option><option>Other</option>
                    </select></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Member</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
