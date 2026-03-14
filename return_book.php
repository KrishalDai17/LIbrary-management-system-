<?php
// ============================================================
//  return_book.php — Process Book Returns & Fines
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg = $error = '';

// Update overdue status
$conn->query("UPDATE issue SET status='overdue' WHERE status='issued' AND due_date < CURDATE() AND return_date IS NULL");

// Handle return form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'return') {
    $issue_id   = (int)$_POST['issue_id'];
    $return_date = $_POST['return_date'];
    $fine_paid   = $_POST['fine_paid'] ?? 'no';

    $stmt = $conn->prepare("SELECT * FROM issue WHERE issue_id=? AND status IN ('issued','overdue')");
    $stmt->bind_param("i", $issue_id);
    $stmt->execute();
    $issue = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$issue) {
        $error = "Issue record not found or already returned.";
    } else {
        $ret = strtotime($return_date);
        $due = strtotime($issue['due_date']);
        $days_late = max(0, floor(($ret - $due) / 86400));
        $fine_amount = $days_late * $issue['fine_per_day'];

        // UPDATE issue record
        $stmt = $conn->prepare("
            UPDATE issue
            SET return_date=?, status='returned', fine_amount=?, fine_paid=?
            WHERE issue_id=?
        ");
        $stmt->bind_param("sdsi", $return_date, $fine_amount, $fine_paid, $issue_id);
        $stmt->execute(); $stmt->close();

        // UPDATE book available_copies
        $conn->query("UPDATE book SET available_copies = available_copies + 1 WHERE book_id = {$issue['book_id']}");

        $fine_msg = $fine_amount > 0 ? " Fine charged: <strong>Rs. " . number_format($fine_amount, 2) . "</strong>" : " No fine (returned on time).";
        $msg = "Book returned successfully!$fine_msg";
    }
}

// Fetch pending returns
$pending = $conn->query("
    SELECT i.issue_id,
           CONCAT(m.first_name,' ',m.last_name) AS member_name,
           m.phone,
           b.title, b.author,
           i.issue_date, i.due_date, i.status, i.fine_per_day,
           CASE WHEN i.due_date < CURDATE()
                THEN DATEDIFF(CURDATE(), i.due_date)
                ELSE 0 END AS days_late,
           CASE WHEN i.due_date < CURDATE()
                THEN DATEDIFF(CURDATE(), i.due_date) * i.fine_per_day
                ELSE 0 END AS estimated_fine
    FROM issue i
    JOIN member m ON i.member_id = m.member_id
    JOIN book   b ON i.book_id   = b.book_id
    WHERE i.status IN ('issued','overdue')
    ORDER BY i.status DESC, i.due_date ASC
");
?>

<div class="page-header">
  <div class="page-title">&#128229; Return Book</div>
  <div class="page-sub">Process returns and calculate fines (Rs. <?= 5 ?>/day overdue)</div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>&#10003; $msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>&#9888; " . htmlspecialchars($error) . "</div>"; endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">Pending Returns</span></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Issue #</th><th>Member</th><th>Book</th><th>Issue Date</th>
          <th>Due Date</th><th>Days Late</th><th>Est. Fine</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($pending->num_rows > 0): ?>
          <?php while ($r = $pending->fetch_assoc()): ?>
          <tr class="<?= $r['days_late']>0 ? 'overdue-row' : '' ?>">
            <td style="font-family:monospace">#<?= $r['issue_id'] ?></td>
            <td>
              <strong><?= htmlspecialchars($r['member_name']) ?></strong>
              <?php if ($r['phone']): ?><br><small><?= htmlspecialchars($r['phone']) ?></small><?php endif; ?>
            </td>
            <td>
              <?= htmlspecialchars(mb_strimwidth($r['title'],0,32,'...')) ?><br>
              <small style="color:var(--text2)"><?= htmlspecialchars($r['author']) ?></small>
            </td>
            <td><?= date('d M Y', strtotime($r['issue_date'])) ?></td>
            <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
            <td>
              <?php if ($r['days_late'] > 0): ?>
                <span class="badge badge-red"><?= $r['days_late'] ?> days</span>
              <?php else: ?>
                <span class="badge badge-green">On time</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($r['estimated_fine'] > 0): ?>
                <span class="fine-amt">Rs. <?= number_format($r['estimated_fine'],2) ?></span>
              <?php else: ?>
                <span class="badge badge-green">None</span>
              <?php endif; ?>
            </td>
            <td>
              <!-- Quick return form inline -->
              <form method="POST" style="display:inline-block">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="issue_id" value="<?= $r['issue_id'] ?>">
                <input type="date" name="return_date" class="form-control"
                       value="<?= date('Y-m-d') ?>"
                       style="width:130px;display:inline-block;margin-right:4px"
                       max="<?= date('Y-m-d') ?>">
                <?php if ($r['days_late'] > 0): ?>
                  <select name="fine_paid" class="form-control" style="width:90px;display:inline-block;margin-right:4px">
                    <option value="no">Unpaid</option>
                    <option value="yes">Paid</option>
                  </select>
                <?php else: ?>
                  <input type="hidden" name="fine_paid" value="no">
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-success"
                        onclick="return confirm('Process return for this book?')">
                  &#10003; Return
                </button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8" class="empty-state" style="color:var(--green)">
            &#10003; All books have been returned!
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Return History -->
<?php
$history = $conn->query("
    SELECT i.issue_id, CONCAT(m.first_name,' ',m.last_name) AS member_name,
           b.title, i.issue_date, i.return_date, i.fine_amount, i.fine_paid
    FROM issue i
    JOIN member m ON i.member_id = m.member_id
    JOIN book   b ON i.book_id   = b.book_id
    WHERE i.status = 'returned'
    ORDER BY i.return_date DESC
    LIMIT 10
");
?>
<div class="card">
  <div class="card-header"><span class="card-title">Recent Return History</span></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Member</th><th>Book</th><th>Issued</th><th>Returned</th><th>Fine</th><th>Fine Paid</th></tr>
      </thead>
      <tbody>
        <?php if ($history->num_rows > 0): $i=1; ?>
          <?php while ($r = $history->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($r['member_name']) ?></td>
            <td><?= htmlspecialchars(mb_strimwidth($r['title'],0,30,'...')) ?></td>
            <td><?= date('d M Y', strtotime($r['issue_date'])) ?></td>
            <td><?= date('d M Y', strtotime($r['return_date'])) ?></td>
            <td><?= $r['fine_amount']>0 ? '<span class="fine-amt">Rs.'.number_format($r['fine_amount'],2).'</span>' : '—' ?></td>
            <td>
              <span class="badge <?= $r['fine_paid']==='yes'?'badge-green':'badge-red' ?>">
                <?= $r['fine_paid']==='yes' ? 'Paid' : 'Unpaid' ?>
              </span>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="7" class="empty-state">No return history yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
