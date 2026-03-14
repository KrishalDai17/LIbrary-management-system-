<?php
// ============================================================
//  view_members.php — View, Search and Delete Members
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg = $error = '';

// Delete member
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $chk = $conn->query("SELECT COUNT(*) AS n FROM issue WHERE member_id=$del_id AND status IN ('issued','overdue')");
    if ($chk->fetch_assoc()['n'] > 0) {
        $error = "Cannot delete: member has active issued books. Return all books first.";
    } else {
        $conn->query("DELETE FROM member WHERE member_id=$del_id");
        $msg = "Member deleted successfully.";
    }
}

// Search
$search = trim($_GET['search'] ?? '');
$type_filter = $_GET['type'] ?? '';

$where = "WHERE 1=1";
$params = []; $types_str = '';
if ($search !== '') {
    $like = "%$search%";
    $where .= " AND (m.first_name LIKE ? OR m.last_name LIKE ? OR m.member_code LIKE ? OR m.email LIKE ?)";
    $params = array_merge($params, [$like,$like,$like,$like]);
    $types_str .= 'ssss';
}
if (in_array($type_filter, ['student','faculty','staff'])) {
    $where .= " AND m.member_type = ?";
    $params[] = $type_filter; $types_str .= 's';
}

$stmt = $conn->prepare("
    SELECT m.*,
           COUNT(i.issue_id) AS active_loans
    FROM member m
    LEFT JOIN issue i ON m.member_id = i.member_id AND i.status IN ('issued','overdue')
    $where
    GROUP BY m.member_id
    ORDER BY m.first_name, m.last_name
");
if ($types_str) $stmt->bind_param($types_str, ...$params);
$stmt->execute();
$members = $stmt->get_result();
$stmt->close();
?>

<div class="page-header">
  <div class="page-title">&#128101; Members</div>
  <div class="page-sub">Library members — Students, Faculty, Staff</div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>&#10003; $msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>&#9888; " . htmlspecialchars($error) . "</div>"; endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">All Members <span class="badge badge-blue"><?= $members->num_rows ?> found</span></span>
    <a href="add_member.php" class="btn btn-sm btn-primary">&#43; Add Member</a>
  </div>
  <div class="card-body" style="padding-bottom:0">
    <form method="GET">
      <div class="search-bar">
        <input type="text" name="search" class="form-control"
               placeholder="Search by name, code or email..." value="<?= htmlspecialchars($search) ?>">
        <select name="type" class="form-control" style="max-width:160px">
          <option value="">All Types</option>
          <option value="student"  <?= $type_filter==='student'  ?'selected':'' ?>>Student</option>
          <option value="faculty"  <?= $type_filter==='faculty'  ?'selected':'' ?>>Faculty</option>
          <option value="staff"    <?= $type_filter==='staff'    ?'selected':'' ?>>Staff</option>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search||$type_filter): ?>
          <a href="view_members.php" class="btn btn-outline">&#215; Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Code</th><th>Name</th><th>Type</th><th>Email</th><th>Phone</th><th>Join Date</th><th>Status</th><th>Active Loans</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($members->num_rows > 0): $i=1; ?>
          <?php while ($m = $members->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td style="font-family:monospace;font-size:12px"><strong><?= htmlspecialchars($m['member_code']) ?></strong></td>
            <td><?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?></td>
            <td>
              <?php
                $tc = ['student'=>'badge-blue','faculty'=>'badge-amber','staff'=>'badge-gray'][$m['member_type']] ?? 'badge-gray';
              ?>
              <span class="badge <?= $tc ?>"><?= ucfirst($m['member_type']) ?></span>
            </td>
            <td style="font-size:12px"><?= htmlspecialchars($m['email'] ?? '—') ?></td>
            <td><?= htmlspecialchars($m['phone'] ?? '—') ?></td>
            <td><?= $m['join_date'] ? date('d M Y', strtotime($m['join_date'])) : '—' ?></td>
            <td>
              <?php $sc = ['active'=>'badge-green','inactive'=>'badge-gray','suspended'=>'badge-red'][$m['status']] ?? 'badge-gray'; ?>
              <span class="badge <?= $sc ?>"><?= ucfirst($m['status']) ?></span>
            </td>
            <td>
              <?php if ($m['active_loans'] > 0): ?>
                <span class="badge badge-amber"><?= $m['active_loans'] ?> book<?= $m['active_loans']>1?'s':'' ?></span>
              <?php else: ?>
                <span class="badge badge-gray">None</span>
              <?php endif; ?>
            </td>
            <td class="tbl-action">
              <a href="add_member.php?edit=<?= $m['member_id'] ?>" class="btn btn-sm btn-warning">&#9998; Edit</a>
              <a href="view_members.php?delete=<?= $m['member_id'] ?>"
                 class="btn btn-sm btn-danger"
                 onclick="return confirm('Delete member <?= addslashes($m['first_name'].' '.$m['last_name']) ?>?')">
                 &#215;
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="10" class="empty-state">No members found. <a href="add_member.php">Add one &rarr;</a></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
