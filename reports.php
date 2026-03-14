<?php
// ============================================================
//  reports.php — Report Generation Module
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

// Update overdue statuses
$conn->query("UPDATE issue SET status='overdue' WHERE status='issued' AND due_date < CURDATE() AND return_date IS NULL");

$type = $_GET['type'] ?? 'summary';

// ── SUMMARY STATS ────────────────────────────────────────────
$total_books        = $conn->query("SELECT COUNT(*) AS n FROM book")->fetch_assoc()['n'];
$total_book_copies  = $conn->query("SELECT SUM(total_copies) AS n FROM book")->fetch_assoc()['n'];
$total_avail_copies = $conn->query("SELECT SUM(available_copies) AS n FROM book")->fetch_assoc()['n'];
$total_members      = $conn->query("SELECT COUNT(*) AS n FROM member")->fetch_assoc()['n'];
$active_members     = $conn->query("SELECT COUNT(*) AS n FROM member WHERE status='active'")->fetch_assoc()['n'];
$total_issued       = $conn->query("SELECT COUNT(*) AS n FROM issue WHERE status IN ('issued','overdue')")->fetch_assoc()['n'];
$total_overdue      = $conn->query("SELECT COUNT(*) AS n FROM issue WHERE status='overdue'")->fetch_assoc()['n'];
$total_returned     = $conn->query("SELECT COUNT(*) AS n FROM issue WHERE status='returned'")->fetch_assoc()['n'];
$fines_total        = $conn->query("SELECT COALESCE(SUM(fine_amount),0) AS n FROM issue WHERE fine_amount > 0")->fetch_assoc()['n'];
$fines_collected    = $conn->query("SELECT COALESCE(SUM(fine_amount),0) AS n FROM issue WHERE fine_paid='yes'")->fetch_assoc()['n'];
$fines_pending      = $fines_total - $fines_collected;
?>

<div class="page-header">
  <div class="page-title">&#128202; Reports</div>
  <div class="page-sub">Library statistics, issued books, overdue list &amp; fine summaries</div>
</div>

<!-- Report Type Tabs -->
<div style="display:flex;gap:4px;margin-bottom:20px;flex-wrap:wrap">
  <?php
  $tabs = [
    'summary'  => '&#9632; Summary',
    'issued'   => '&#128228; Issued Books',
    'overdue'  => '&#9888; Overdue Books',
    'returned' => '&#128229; Return History',
    'fines'    => '&#128176; Fine Report',
    'books'    => '&#128218; Book Inventory',
    'members'  => '&#128101; Member Report',
  ];
  foreach ($tabs as $key => $label):
    $active = $type === $key ? 'btn-primary' : 'btn-outline';
  ?>
    <a href="reports.php?type=<?= $key ?>" class="btn <?= $active ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<?php if ($type === 'summary'): ?>
<!-- ── SUMMARY REPORT ── -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
  <div class="stat-card">
    <div class="stat-icon">&#128218;</div>
    <div class="stat-num"><?= $total_books ?></div>
    <div class="stat-label">Book Titles</div>
    <div class="stat-sub"><?= $total_book_copies ?> total copies</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">&#128101;</div>
    <div class="stat-num"><?= $total_members ?></div>
    <div class="stat-label">Total Members</div>
    <div class="stat-sub"><?= $active_members ?> active</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">&#128228;</div>
    <div class="stat-num"><?= $total_issued ?></div>
    <div class="stat-label">Currently Issued</div>
    <div class="stat-sub" style="color:<?= $total_overdue>0?'var(--red)':'inherit' ?>"><?= $total_overdue ?> overdue</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">&#128176;</div>
    <div class="stat-num" style="color:<?= $fines_pending>0?'var(--red)':'var(--green)' ?>">Rs. <?= number_format($fines_pending,2) ?></div>
    <div class="stat-label">Pending Fines</div>
    <div class="stat-sub">Rs. <?= number_format($fines_collected,2) ?> collected</div>
  </div>
</div>
<div class="dash-grid">
  <div class="card">
    <div class="card-header"><span class="card-title">Books by Category</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Category</th><th>Titles</th><th>Total Copies</th><th>Available</th></tr></thead>
        <tbody>
        <?php
          $bcat = $conn->query("
            SELECT c.category_name,
                   COUNT(b.book_id) AS titles,
                   COALESCE(SUM(b.total_copies),0) AS total,
                   COALESCE(SUM(b.available_copies),0) AS avail
            FROM category c LEFT JOIN book b ON c.category_id=b.category_id
            GROUP BY c.category_id ORDER BY titles DESC
          ");
          while ($r = $bcat->fetch_assoc()):
        ?>
          <tr>
            <td><?= htmlspecialchars($r['category_name']) ?></td>
            <td><span class="badge badge-blue"><?= $r['titles'] ?></span></td>
            <td><?= $r['total'] ?></td>
            <td><?= $r['avail'] ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title">Members by Type</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Type</th><th>Total</th><th>Active</th><th>Inactive</th></tr></thead>
        <tbody>
        <?php
          $mtype = $conn->query("
            SELECT member_type,
                   COUNT(*) AS total,
                   SUM(status='active') AS active,
                   SUM(status<>'active') AS inactive
            FROM member GROUP BY member_type
          ");
          while ($r = $mtype->fetch_assoc()):
          $tc = ['student'=>'badge-blue','faculty'=>'badge-amber','staff'=>'badge-gray'][$r['member_type']];
        ?>
          <tr>
            <td><span class="badge <?= $tc ?>"><?= ucfirst($r['member_type']) ?></span></td>
            <td><?= $r['total'] ?></td>
            <td><?= $r['active'] ?></td>
            <td><?= $r['inactive'] ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($type === 'issued'): ?>
<!-- ── ISSUED BOOKS ── -->
<div class="card">
  <div class="card-header">
    <span class="card-title">All Currently Issued Books <span class="badge badge-blue"><?= $total_issued ?></span></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Issue ID</th><th>Member</th><th>Type</th><th>Book</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr></thead>
      <tbody>
      <?php
        $issued = $conn->query("
          SELECT i.issue_id, CONCAT(m.first_name,' ',m.last_name) AS mname,
                 m.member_type, b.title, i.issue_date, i.due_date, i.status
          FROM issue i JOIN member m ON i.member_id=m.member_id JOIN book b ON i.book_id=b.book_id
          WHERE i.status IN ('issued','overdue') ORDER BY i.due_date
        ");
        $k=1; while ($r=$issued->fetch_assoc()):
      ?>
        <tr class="<?= $r['status']==='overdue'?'overdue-row':'' ?>">
          <td><?= $k++ ?></td>
          <td style="font-family:monospace">#<?= $r['issue_id'] ?></td>
          <td><?= htmlspecialchars($r['mname']) ?></td>
          <td><span class="badge <?= ['student'=>'badge-blue','faculty'=>'badge-amber','staff'=>'badge-gray'][$r['member_type']] ?>"><?= ucfirst($r['member_type']) ?></span></td>
          <td><?= htmlspecialchars($r['title']) ?></td>
          <td><?= date('d M Y', strtotime($r['issue_date'])) ?></td>
          <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
          <td><span class="badge <?= $r['status']==='overdue'?'badge-red':'badge-blue' ?>"><?= ucfirst($r['status']) ?></span></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($type === 'overdue'): ?>
<!-- ── OVERDUE BOOKS ── -->
<div class="card" style="border:1px solid #f5c5c0">
  <div class="card-header" style="background:#fff5f5">
    <span class="card-title" style="color:var(--red)">&#9888; Overdue Books Report <span class="badge badge-red"><?= $total_overdue ?></span></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Member</th><th>Phone</th><th>Book</th><th>Due Date</th><th>Days Late</th><th>Fine Due (Rs.)</th></tr></thead>
      <tbody>
      <?php
        $ov = $conn->query("
          SELECT CONCAT(m.first_name,' ',m.last_name) AS mname, m.phone, b.title,
                 i.due_date, DATEDIFF(CURDATE(), i.due_date) AS days_late,
                 DATEDIFF(CURDATE(), i.due_date) * i.fine_per_day AS fine_due
          FROM issue i JOIN member m ON i.member_id=m.member_id JOIN book b ON i.book_id=b.book_id
          WHERE i.status='overdue' ORDER BY days_late DESC
        ");
        $k=1; while ($r=$ov->fetch_assoc()):
      ?>
        <tr class="overdue-row">
          <td><?= $k++ ?></td>
          <td><?= htmlspecialchars($r['mname']) ?></td>
          <td><?= htmlspecialchars($r['phone']??'—') ?></td>
          <td><?= htmlspecialchars($r['title']) ?></td>
          <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
          <td><span class="badge badge-red"><?= $r['days_late'] ?> days</span></td>
          <td class="fine-amt">Rs. <?= number_format($r['fine_due'],2) ?></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($total_overdue===0): ?><tr><td colspan="7" class="empty-state" style="color:var(--green)">&#10003; No overdue books!</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($type === 'returned'): ?>
<!-- ── RETURN HISTORY ── -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Complete Return History <span class="badge badge-green"><?= $total_returned ?></span></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Member</th><th>Book</th><th>Issue Date</th><th>Return Date</th><th>Fine (Rs.)</th><th>Paid</th></tr></thead>
      <tbody>
      <?php
        $ret = $conn->query("
          SELECT CONCAT(m.first_name,' ',m.last_name) AS mname, b.title,
                 i.issue_date, i.return_date, i.fine_amount, i.fine_paid
          FROM issue i JOIN member m ON i.member_id=m.member_id JOIN book b ON i.book_id=b.book_id
          WHERE i.status='returned' ORDER BY i.return_date DESC
        ");
        $k=1; while ($r=$ret->fetch_assoc()):
      ?>
        <tr>
          <td><?= $k++ ?></td>
          <td><?= htmlspecialchars($r['mname']) ?></td>
          <td><?= htmlspecialchars(mb_strimwidth($r['title'],0,35,'...')) ?></td>
          <td><?= date('d M Y', strtotime($r['issue_date'])) ?></td>
          <td><?= date('d M Y', strtotime($r['return_date'])) ?></td>
          <td><?= $r['fine_amount']>0 ? '<span class="fine-amt">Rs.'.number_format($r['fine_amount'],2).'</span>' : '—' ?></td>
          <td><span class="badge <?= $r['fine_paid']==='yes'?'badge-green':'badge-gray' ?>"><?= $r['fine_paid']==='yes'?'Paid':'N/A' ?></span></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($type === 'fines'): ?>
<!-- ── FINE REPORT ── -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card"><div class="stat-num">Rs. <?= number_format($fines_total,2) ?></div><div class="stat-label">Total Fines Generated</div></div>
  <div class="stat-card"><div class="stat-num" style="color:var(--green)">Rs. <?= number_format($fines_collected,2) ?></div><div class="stat-label">Fines Collected</div></div>
  <div class="stat-card"><div class="stat-num" style="color:var(--red)">Rs. <?= number_format($fines_pending,2) ?></div><div class="stat-label">Pending Fines</div></div>
</div>
<div class="card">
  <div class="card-header"><span class="card-title">Fine Details (All Fined Returns)</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Member</th><th>Book</th><th>Days Late</th><th>Fine (Rs.)</th><th>Status</th></tr></thead>
      <tbody>
      <?php
        $fin = $conn->query("
          SELECT CONCAT(m.first_name,' ',m.last_name) AS mname, b.title,
                 i.fine_amount, i.fine_paid, i.due_date, i.return_date,
                 DATEDIFF(i.return_date, i.due_date) AS days_late
          FROM issue i JOIN member m ON i.member_id=m.member_id JOIN book b ON i.book_id=b.book_id
          WHERE i.fine_amount > 0 ORDER BY i.fine_amount DESC
        ");
        $k=1; while ($r=$fin->fetch_assoc()):
      ?>
        <tr>
          <td><?= $k++ ?></td>
          <td><?= htmlspecialchars($r['mname']) ?></td>
          <td><?= htmlspecialchars(mb_strimwidth($r['title'],0,35,'...')) ?></td>
          <td><?= $r['days_late'] ?> days</td>
          <td class="fine-amt">Rs. <?= number_format($r['fine_amount'],2) ?></td>
          <td><span class="badge <?= $r['fine_paid']==='yes'?'badge-green':'badge-red' ?>"><?= $r['fine_paid']==='yes'?'Paid':'Unpaid' ?></span></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($type === 'books'): ?>
<!-- ── BOOK INVENTORY ── -->
<div class="card">
  <div class="card-header"><span class="card-title">Complete Book Inventory</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Title</th><th>Author</th><th>Category</th><th>Total</th><th>Issued</th><th>Available</th><th>Status</th></tr></thead>
      <tbody>
      <?php
        $bk = $conn->query("
          SELECT b.title, b.author, c.category_name, b.total_copies, b.available_copies
          FROM book b LEFT JOIN category c ON b.category_id=c.category_id ORDER BY b.title
        ");
        $k=1; while ($r=$bk->fetch_assoc()):
          $issued = $r['total_copies'] - $r['available_copies'];
      ?>
        <tr>
          <td><?= $k++ ?></td>
          <td><?= htmlspecialchars($r['title']) ?></td>
          <td><?= htmlspecialchars($r['author']) ?></td>
          <td><?= $r['category_name']?'<span class="badge badge-blue">'.htmlspecialchars($r['category_name']).'</span>':'—' ?></td>
          <td><?= $r['total_copies'] ?></td>
          <td><?= $issued ?></td>
          <td><?= $r['available_copies'] ?></td>
          <td><span class="badge <?= $r['available_copies']>0?'badge-green':'badge-red' ?>"><?= $r['available_copies']>0?'Available':'All Issued' ?></span></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($type === 'members'): ?>
<!-- ── MEMBER REPORT ── -->
<div class="card">
  <div class="card-header"><span class="card-title">All Members Report</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Code</th><th>Name</th><th>Type</th><th>Status</th><th>Join Date</th><th>Total Issued</th><th>Currently Holding</th></tr></thead>
      <tbody>
      <?php
        $mem = $conn->query("
          SELECT m.member_code, CONCAT(m.first_name,' ',m.last_name) AS mname,
                 m.member_type, m.status, m.join_date,
                 COUNT(i.issue_id) AS total_issued,
                 SUM(i.status IN ('issued','overdue')) AS holding
          FROM member m
          LEFT JOIN issue i ON m.member_id=i.member_id
          GROUP BY m.member_id ORDER BY m.first_name
        ");
        $k=1; while ($r=$mem->fetch_assoc()):
          $tc = ['student'=>'badge-blue','faculty'=>'badge-amber','staff'=>'badge-gray'][$r['member_type']];
          $sc = ['active'=>'badge-green','inactive'=>'badge-gray','suspended'=>'badge-red'][$r['status']];
      ?>
        <tr>
          <td><?= $k++ ?></td>
          <td style="font-family:monospace;font-size:12px"><?= htmlspecialchars($r['member_code']) ?></td>
          <td><?= htmlspecialchars($r['mname']) ?></td>
          <td><span class="badge <?= $tc ?>"><?= ucfirst($r['member_type']) ?></span></td>
          <td><span class="badge <?= $sc ?>"><?= ucfirst($r['status']) ?></span></td>
          <td><?= $r['join_date'] ? date('d M Y',strtotime($r['join_date'])) : '—' ?></td>
          <td><?= $r['total_issued'] ?></td>
          <td><?= $r['holding'] > 0 ? '<span class="badge badge-amber">'.$r['holding'].' book(s)</span>' : '<span class="badge badge-gray">None</span>' ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
