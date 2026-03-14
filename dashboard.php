<?php
// ============================================================
//  dashboard.php — Admin Dashboard with summary stats
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

// --- Fetch summary statistics ---
$total_books   = $conn->query("SELECT COUNT(*) AS n FROM book")->fetch_assoc()['n'];
$total_members = $conn->query("SELECT COUNT(*) AS n FROM member WHERE status='active'")->fetch_assoc()['n'];
$total_issued  = $conn->query("SELECT COUNT(*) AS n FROM issue WHERE status IN ('issued','overdue')")->fetch_assoc()['n'];

// Update overdue status first
$conn->query("UPDATE issue SET status='overdue' WHERE status='issued' AND due_date < CURDATE() AND return_date IS NULL");
$total_overdue = $conn->query("SELECT COUNT(*) AS n FROM issue WHERE status='overdue'")->fetch_assoc()['n'];

$unpaid_fines = $conn->query("
    SELECT COALESCE(SUM(DATEDIFF(CURDATE(), due_date) * fine_per_day), 0) AS total
    FROM issue WHERE status='overdue'
")->fetch_assoc()['total'];

// --- Recent issues (last 6) ---
$recent = $conn->query("
    SELECT i.issue_id,
           CONCAT(m.first_name,' ',m.last_name) AS member_name,
           b.title,
           i.issue_date,
           i.due_date,
           i.status
    FROM issue i
    JOIN member m ON i.member_id = m.member_id
    JOIN book   b ON i.book_id   = b.book_id
    ORDER BY i.created_at DESC
    LIMIT 6
");

// --- Overdue list ---
$overdue = $conn->query("
    SELECT CONCAT(m.first_name,' ',m.last_name) AS member_name,
           m.phone,
           b.title,
           i.due_date,
           DATEDIFF(CURDATE(), i.due_date) AS days_late,
           DATEDIFF(CURDATE(), i.due_date) * i.fine_per_day AS fine_due
    FROM issue i
    JOIN member m ON i.member_id = m.member_id
    JOIN book   b ON i.book_id   = b.book_id
    WHERE i.status = 'overdue'
    ORDER BY days_late DESC
    LIMIT 6
");

// --- Available copies count ---
$avail_books = $conn->query("SELECT SUM(available_copies) AS n FROM book")->fetch_assoc()['n'];
?>

<div class="page-header">
  <div class="page-title">&#9632; Dashboard</div>
  <div class="page-sub">Welcome back, <?= htmlspecialchars($_SESSION['admin_name']) ?> &mdash; <?= date('l, d F Y') ?></div>
</div>

<!-- STAT CARDS -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">&#128218;</div>
    <div class="stat-num"><?= $total_books ?></div>
    <div class="stat-label">Total Book Titles</div>
    <div class="stat-sub"><?= $avail_books ?> copies available</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">&#128101;</div>
    <div class="stat-num"><?= $total_members ?></div>
    <div class="stat-label">Active Members</div>
    <div class="stat-sub">Students, Faculty &amp; Staff</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">&#128228;</div>
    <div class="stat-num"><?= $total_issued ?></div>
    <div class="stat-label">Books Currently Issued</div>
    <div class="stat-sub"><?= $total_overdue ?> overdue</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">&#128176;</div>
    <div class="stat-num" style="color:<?= $unpaid_fines > 0 ? 'var(--red)' : 'var(--green)' ?>">
      Rs. <?= number_format($unpaid_fines, 2) ?>
    </div>
    <div class="stat-label">Total Outstanding Fines</div>
    <div class="stat-sub">(Rs. 5 per overdue day)</div>
  </div>
</div>

<!-- DASHBOARD GRID: Recent Issues + Overdue -->
<div class="dash-grid">

  <!-- Recent Issues -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Recent Book Issues</span>
      <a href="issue_book.php" class="btn btn-sm btn-primary">Issue Book</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Member</th><th>Book</th><th>Due Date</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if ($recent->num_rows > 0): ?>
            <?php while ($r = $recent->fetch_assoc()): ?>
            <tr>
              <td><?= $r['issue_id'] ?></td>
              <td><?= htmlspecialchars($r['member_name']) ?></td>
              <td><?= htmlspecialchars(mb_strimwidth($r['title'], 0, 30, '...')) ?></td>
              <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
              <td>
                <?php
                  $s = $r['status'];
                  $cls = $s==='returned' ? 'badge-green' : ($s==='overdue' ? 'badge-red' : 'badge-blue');
                ?>
                <span class="badge <?= $cls ?>"><?= ucfirst($s) ?></span>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="empty-state">No issue records found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Overdue Books -->
  <div class="card">
    <div class="card-header">
      <span class="card-title" style="color:var(--red)">&#9888; Overdue Books</span>
      <a href="reports.php?type=overdue" class="btn btn-sm btn-danger">Full Report</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Member</th><th>Book</th><th>Days Late</th><th>Fine (Rs.)</th></tr>
        </thead>
        <tbody>
          <?php if ($overdue->num_rows > 0): ?>
            <?php while ($r = $overdue->fetch_assoc()): ?>
            <tr class="overdue-row">
              <td><?= htmlspecialchars($r['member_name']) ?></td>
              <td><?= htmlspecialchars(mb_strimwidth($r['title'], 0, 25, '...')) ?></td>
              <td><span class="badge badge-red"><?= $r['days_late'] ?> days</span></td>
              <td class="fine-amt">Rs. <?= number_format($r['fine_due'], 2) ?></td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="empty-state" style="color:var(--green)">&#10003; No overdue books!</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div><!-- end dash-grid -->

<?php require_once 'includes/footer.php'; ?>
