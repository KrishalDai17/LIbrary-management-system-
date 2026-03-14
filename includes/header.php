<?php
// ============================================================
//  includes/header.php
//  Common HTML header + navigation for all pages
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="wrapper">

  <!-- TOP BAR -->
  <header class="topbar">
    <div class="topbar-brand">
      <span class="brand-icon">&#128218;</span>
      <span class="brand-name">Library Management System</span>
    </div>
    <div class="topbar-right">
      <span class="admin-label">&#128100; <?php echo htmlspecialchars($admin_name); ?></span>
      <a href="logout.php" class="btn btn-logout">Logout</a>
    </div>
  </header>

  <!-- SIDEBAR NAVIGATION -->
  <div class="layout">
    <nav class="sidebar">
      <div class="nav-section-label">MAIN</div>
      <a href="dashboard.php"    class="nav-link <?= $current_page==='dashboard.php'    ?'active':'' ?>">&#9632; Dashboard</a>

      <div class="nav-section-label">BOOKS</div>
      <a href="add_book.php"     class="nav-link <?= $current_page==='add_book.php'     ?'active':'' ?>">&#43; Add Book</a>
      <a href="view_books.php"   class="nav-link <?= $current_page==='view_books.php'   ?'active':'' ?>">&#128218; View Books</a>
      <a href="categories.php"   class="nav-link <?= $current_page==='categories.php'   ?'active':'' ?>">&#128193; Categories</a>

      <div class="nav-section-label">MEMBERS</div>
      <a href="add_member.php"   class="nav-link <?= $current_page==='add_member.php'   ?'active':'' ?>">&#43; Add Member</a>
      <a href="view_members.php" class="nav-link <?= $current_page==='view_members.php' ?'active':'' ?>">&#128101; View Members</a>

      <div class="nav-section-label">OPERATIONS</div>
      <a href="issue_book.php"   class="nav-link <?= $current_page==='issue_book.php'   ?'active':'' ?>">&#128228; Issue Book</a>
      <a href="return_book.php"  class="nav-link <?= $current_page==='return_book.php'  ?'active':'' ?>">&#128229; Return Book</a>

      <div class="nav-section-label">REPORTS</div>
      <a href="reports.php"      class="nav-link <?= $current_page==='reports.php'      ?'active':'' ?>">&#128202; Reports</a>
    </nav>

    <!-- PAGE CONTENT -->
    <main class="main-content">
