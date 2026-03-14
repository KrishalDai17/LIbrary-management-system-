<?php
// ============================================================
//  add_member.php — Add / Edit Member
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg = $error = '';
$member = [];
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM member WHERE member_id=?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $member = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$member) { $error = "Member not found."; $edit_id = 0; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code   = trim($_POST['member_code'] ?? '');
    $fname  = trim($_POST['first_name']  ?? '');
    $lname  = trim($_POST['last_name']   ?? '');
    $email  = trim($_POST['email']       ?? '');
    $phone  = trim($_POST['phone']       ?? '');
    $addr   = trim($_POST['address']     ?? '');
    $type   = $_POST['member_type'] ?? 'student';
    $status = $_POST['status']      ?? 'active';
    $pid    = (int)($_POST['post_id'] ?? 0);

    if ($code==='' || $fname==='' || $lname==='') {
        $error = "Member Code, First Name and Last Name are required.";
    } else {
        if ($pid > 0) {
            $stmt = $conn->prepare("
                UPDATE member SET member_code=?,first_name=?,last_name=?,
                email=?,phone=?,address=?,member_type=?,status=?
                WHERE member_id=?
            ");
            $stmt->bind_param("ssssssssi", $code,$fname,$lname,$email,$phone,$addr,$type,$status,$pid);
            $stmt->execute(); $stmt->close();
            $msg = "Member updated successfully.";
            $edit_id = 0; $member = [];
        } else {
            // Check duplicate code
            $chk = $conn->prepare("SELECT member_id FROM member WHERE member_code=?");
            $chk->bind_param("s", $code); $chk->execute();
            if ($chk->get_result()->num_rows > 0) $error = "Member code already exists.";
            $chk->close();
            if (!$error) {
                $stmt = $conn->prepare("
                    INSERT INTO member (member_code,first_name,last_name,email,phone,address,member_type,status,join_date)
                    VALUES (?,?,?,?,?,?,?,?,CURDATE())
                ");
                $stmt->bind_param("ssssssss", $code,$fname,$lname,$email,$phone,$addr,$type,$status);
                $stmt->execute(); $stmt->close();
                $msg = "Member '<strong>$fname $lname</strong>' added successfully.";
                $member = [];
            }
        }
    }
}

// Auto-generate member code suggestion
$last = $conn->query("SELECT member_code FROM member ORDER BY member_id DESC LIMIT 1")->fetch_assoc();
$suggest_code = '';
if ($last) {
    preg_match('/(\D+)(\d+)/', $last['member_code'], $m);
    if ($m) $suggest_code = $m[1] . str_pad((int)$m[2] + 1, strlen($m[2]), '0', STR_PAD_LEFT);
} else { $suggest_code = 'STU-001'; }
?>

<div class="page-header">
  <div class="page-title"><?= $edit_id > 0 ? '&#9998; Edit Member' : '&#43; Add New Member' ?></div>
  <div class="page-sub">Register students, faculty, and staff members</div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>&#10003; $msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>&#9888; " . htmlspecialchars($error) . "</div>"; endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">Member Information</span>
    <a href="view_members.php" class="btn btn-sm btn-outline">&#8592; Back to Members</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="post_id" value="<?= $edit_id ?>">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Member Code *</label>
          <input type="text" name="member_code" class="form-control"
                 value="<?= htmlspecialchars($member['member_code'] ?? $suggest_code) ?>"
                 placeholder="e.g. STU-001" required>
        </div>
        <div class="form-group">
          <label class="form-label">Member Type *</label>
          <select name="member_type" class="form-control">
            <?php foreach (['student'=>'Student','faculty'=>'Faculty','staff'=>'Staff'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($member['member_type']??'student')===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">First Name *</label>
          <input type="text" name="first_name" class="form-control"
                 value="<?= htmlspecialchars($member['first_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Last Name *</label>
          <input type="text" name="last_name" class="form-control"
                 value="<?= htmlspecialchars($member['last_name'] ?? '') ?>" required>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($member['email'] ?? '') ?>"
                 placeholder="name@college.edu">
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="text" name="phone" class="form-control"
                 value="<?= htmlspecialchars($member['phone'] ?? '') ?>"
                 placeholder="98XXXXXXXX">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control"
                 value="<?= htmlspecialchars($member['address'] ?? '') ?>"
                 placeholder="City / District">
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <option value="active"    <?= ($member['status']??'active')==='active'    ?'selected':'' ?>>Active</option>
            <option value="inactive"  <?= ($member['status']??'')==='inactive'  ?'selected':'' ?>>Inactive</option>
            <option value="suspended" <?= ($member['status']??'')==='suspended' ?'selected':'' ?>>Suspended</option>
          </select>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary">
          <?= $edit_id>0 ? '&#10004; Update Member' : '&#43; Save Member' ?>
        </button>
        <a href="view_members.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
