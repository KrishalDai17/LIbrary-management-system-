<?php
// ============================================================
//  issue_book.php — Issue Book to Member
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg = $error = '';

// Update overdue statuses
$conn->query("UPDATE issue SET status='overdue' WHERE status='issued' AND due_date < CURDATE() AND return_date IS NULL");

// Handle Issue Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'issue') {
    $member_id = (int)$_POST['member_id'];
    $book_id   = (int)$_POST['book_id'];
    $issue_date = $_POST['issue_date'];
    $due_date   = $_POST['due_date'];
    $admin_id   = $_SESSION['admin_id'];

    if (!$member_id || !$book_id || !$issue_date || !$due_date) {
        $error = "All fields are required.";
    } elseif (strtotime($due_date) <= strtotime($issue_date)) {
        $error = "Due date must be after issue date.";
    } else {
        // Check availability
        $chk = $conn->prepare("SELECT available_copies FROM book WHERE book_id=?");
        $chk->bind_param("i", $book_id); $chk->execute();
        $avail = $chk->get_result()->fetch_assoc()['available_copies'];
        $chk->close();

        // Check member already has this book
        $chk2 = $conn->prepare("SELECT COUNT(*) AS n FROM issue WHERE book_id=? AND member_id=? AND status IN ('issued','overdue')");
        $chk2->bind_param("ii", $book_id, $member_id); $chk2->execute();
        $already = $chk2->get_result()->fetch_assoc()['n'];
        $chk2->close();

        if ($avail <= 0) {
            $error = "No copies available for this book.";
        } elseif ($already > 0) {
            $error = "This member already has this book issued.";
        } else {
            // INSERT issue record
            $stmt = $conn->prepare("INSERT INTO issue (book_id,member_id,issue_date,due_date,status,issued_by) VALUES (?,?,?,?,'issued',?)");
            $stmt->bind_param("iissi", $book_id, $member_id, $issue_date, $due_date, $admin_id);
            $stmt->execute(); $stmt->close();

            // UPDATE book available_copies
            $conn->query("UPDATE book SET available_copies = available_copies - 1 WHERE book_id=$book_id");
            $msg = "Book issued successfully!";
        }
    }
}

// Fetch active issues with JOIN
$issues = $conn->query("
    SELECT i.issue_id,
           CONCAT(m.first_name,' ',m.last_name) AS member_name,
           m.member_code,
           b.title, b.author,
           i.issue_date, i.due_date, i.status,
           CASE WHEN i.status='overdue' THEN DATEDIFF(CURDATE(), i.due_date) ELSE 0 END AS days_late,
           CASE WHEN i.status='overdue' THEN DATEDIFF(CURDATE(), i.due_date) * i.fine_per_day ELSE 0 END AS fine_due
    FROM issue i
    JOIN member m ON i.member_id = m.member_id
    JOIN book   b ON i.book_id   = b.book_id
    WHERE i.status IN ('issued','overdue')
    ORDER BY i.status DESC, i.due_date ASC
");

// Members and books for dropdowns
$members_dd = $conn->query("SELECT member_id, member_code, first_name, last_name FROM member WHERE status='active' ORDER BY first_name");
$books_dd   = $conn->query("SELECT book_id, title, author, available_copies FROM book WHERE available_copies > 0 ORDER BY title");
?>

<div class="page-header">
  <div class="page-title">&#128228; Issue Book</div>
  <div class="page-sub">Issue books to active members</div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>&#10003; $msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>&#9888; " . htmlspecialchars($error) . "</div>"; endif; ?>

<!-- Issue Form -->
<div class="card" style="max-width:700px">
  <div class="card-header"><span class="card-title">Issue a Book</span></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="issue">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Select Member *</label>
          <select name="member_id" class="form-control" required>
            <option value="">-- Select Member --</option>
            <?php while ($m = $members_dd->fetch_assoc()): ?>
              <option value="<?= $m['member_id'] ?>">
                [<?= htmlspecialchars($m['member_code']) ?>] <?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Select Book *</label>
          <select name="book_id" class="form-control" required>
            <option value="">-- Select Book --</option>
            <?php while ($b = $books_dd->fetch_assoc()): ?>
              <option value="<?= $b['book_id'] ?>">
                <?= htmlspecialchars(mb_strimwidth($b['title'],0,40,'...')) ?> (Avail: <?= $b['available_copies'] ?>)
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Issue Date *</label>
          <input type="date" name="issue_date" class="form-control"
                 value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Due Date * <span style="font-size:11px;color:var(--text2)">(default: 14 days)</span></label>
          <input type="date" name="due_date" class="form-control"
                 value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">&#128228; Issue Book</button>
    </form>
  </div>
</div>

<!-- Active Issues Table -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Currently Issued Books</span>
    <a href="return_book.php" class="btn btn-sm btn-success">&#128229; Process Returns</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Issue ID</th><th>Member</th><th>Book</th><th>Issue Date</th><th>Due Date</th><th>Status</th><th>Fine Due</th></tr>
      </thead>
      <tbody>
        <?php if ($issues->num_rows > 0): $i=1; ?>
          <?php while ($r = $issues->fetch_assoc()): ?>
          <tr class="<?= $r['status']==='overdue' ? 'overdue-row' : '' ?>">
            <td><?= $i++ ?></td>
            <td style="font-family:monospace">#<?= $r['issue_id'] ?></td>
            <td>
              <strong><?= htmlspecialchars($r['member_name']) ?></strong><br>
              <small style="color:var(--text2)"><?= htmlspecialchars($r['member_code']) ?></small>
            </td>
            <td><?= htmlspecialchars(mb_strimwidth($r['title'],0,35,'...')) ?></td>
            <td><?= date('d M Y', strtotime($r['issue_date'])) ?></td>
            <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
            <td>
              <?php if ($r['status']==='overdue'): ?>
                <span class="badge badge-red">Overdue (<?= $r['days_late'] ?> days)</span>
              <?php else: ?>
                <span class="badge badge-blue">Issued</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($r['fine_due'] > 0): ?>
                <span class="fine-amt">Rs. <?= number_format($r['fine_due'],2) ?></span>
              <?php else: ?>
                <span class="badge badge-green">None</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8" class="empty-state">No books currently issued.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
