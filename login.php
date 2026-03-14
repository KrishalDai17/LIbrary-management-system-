<?php
// ============================================================
//  login.php — Admin Login Page
// ============================================================
session_start();

// Already logged in → go to dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connect.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT admin_id, username, full_name, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            // Compare MD5 hash (academic-level auth)
            if ($admin['password'] === md5($password)) {
                $_SESSION['admin_id']   = $admin['admin_id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'Incorrect password. Try: admin123';
            }
        } else {
            $error = 'Username not found. Try: admin';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login — Library Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">&#128218;</div>
    <div class="login-title">Library Management System</div>
    <div class="login-sub">College DBMS Project &mdash; Admin Login</div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="Enter username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="Enter password" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;padding:11px;">Login</button>
    </form>

    <div style="margin-top:18px;padding:12px;background:#f4f5f7;border-radius:8px;font-size:12px;color:#555e7a;text-align:center;">
      <strong>Default Credentials:</strong><br>
      Username: <strong>admin</strong> &nbsp;|&nbsp; Password: <strong>admin123</strong>
    </div>
  </div>
</div>
</body>
</html>
