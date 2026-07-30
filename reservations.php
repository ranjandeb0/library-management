<?php
require_once __DIR__ . '/config/config.php';
require_login();
$title = 'Reservations';

$rows = fetch_all(
    "SELECT r.reservation_id, m.full_name AS member, b.title,
            r.reserve_date, r.status, r.fulfilled_by_loan
     FROM   reservation r
            JOIN library_member m ON r.member_id = m.member_id
            JOIN book b           ON r.book_id   = b.book_id
     ORDER  BY r.reserve_date DESC");

// books fully on loan (no available copy) are reservable
$reservable = fetch_all(
    "SELECT b.book_id, b.title
     FROM   book b
     WHERE  NOT EXISTS (
         SELECT 1 FROM book_copy c WHERE c.book_id = b.book_id AND c.status = 'AVAILABLE')
     ORDER  BY b.title");
$members = fetch_all("SELECT member_id, full_name FROM library_member WHERE status='ACTIVE' ORDER BY full_name");

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Reservations</h4>
    <?php if (current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#resModal">
        <i class="bi bi-bookmark-plus"></i> Reserve a Book
    </button>
    <?php endif; ?>
</div>

<div class="card mb-3"><div class="card-body">
    <p class="text-muted small mb-0">
        <i class="bi bi-info-circle"></i>
        A <strong>BEFORE INSERT trigger</strong> (<code>trg_reservation_rule</code>) blocks reserving a book
        that still has available copies (uses <code>RAISE_APPLICATION_ERROR</code>). When a reserved book is
        returned, <code>return_book()</code> auto-fulfils the oldest waiting reservation.
    </p>
</div></div>

<div class="card"><div class="card-body">
    <?php if (!$rows): ?><p class="text-muted">No reservations.</p><?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-light"><tr>
                <th>Member</th><th>Book</th><th>Reserved</th><th>Status</th>
                <th>Fulfilled by Loan</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $badge = ['WAITING'=>'warning text-dark','FULFILLED'=>'success','CANCELLED'=>'secondary'][$r['STATUS']] ?? 'secondary';
            ?>
                <tr>
                    <td><?= e($r['MEMBER']) ?></td>
                    <td><?= e($r['TITLE']) ?></td>
                    <td><?= format_date($r['RESERVE_DATE']) ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= e($r['STATUS']) ?></span></td>
                    <td><?= $r['FULFILLED_BY_LOAN'] ? (int)$r['FULFILLED_BY_LOAN'] : '—' ?></td>
                    <td>
                        <?php if ($r['STATUS']==='WAITING' && current_user()['ROLE_NAME'] !== 'MEMBER'): ?>
                        <button class="btn btn-sm btn-outline-danger"
                                data-action="cancel_reservation"
                                data-reservation_id="<?= (int)$r['RESERVATION_ID'] ?>"
                                data-confirm="Cancel this reservation?">Cancel</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div></div>

<div class="modal fade" id="resModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form data-ajax="ajax/reserve.php">
        <div class="modal-header"><h5 class="modal-title">Reserve a Book</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Member</label>
                <select class="form-select" name="member_id" required>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= (int)$m['MEMBER_ID'] ?>"><?= e($m['FULL_NAME']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="mb-3"><label class="form-label">Book (only fully-on-loan titles)</label>
                <select class="form-select" name="book_id" required>
                    <?php if (!$reservable): ?>
                        <option value="" disabled>All books currently have available copies — nothing to reserve.</option>
                    <?php else: foreach ($reservable as $b): ?>
                        <option value="<?= (int)$b['BOOK_ID'] ?>"><?= e($b['TITLE']) ?></option>
                    <?php endforeach; endif; ?>
                </select></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Reserve</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
