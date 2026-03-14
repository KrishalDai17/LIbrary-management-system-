<?php
// ============================================================
//  categories.php — Manage Book Categories
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg = $error = '';

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $chk = $conn->query("SELECT COUNT(*) AS n FROM book WHERE category_id=$id");
    if ($chk->fetch_assoc()['n'] > 0) {
        $error = "Cannot delete: books are assigned to this category.";
    } else {
        $conn->query("DELETE FROM category WHERE category_id=$id");
        $msg = "Category deleted.";
    }
}

// Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['category_name'] ?? '');
    $desc = trim($_POST['description']   ?? '');
    if ($name === '') {
        $error = 'Category name is required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO category (category_name, description) VALUES (?,?)");
        $stmt->bind_param("ss", $name, $desc);
        if ($stmt->execute()) $msg = "Category '$name' added.";
        else $error = "Category name already exists.";
        $stmt->close();
    }
}

$cats = $conn->query("
    SELECT c.*, COUNT(b.book_id) AS book_count
    FROM category c LEFT JOIN book b ON c.category_id = b.category_id
    GROUP BY c.category_id ORDER BY c.category_name
");
?>

<div class="page-header">
  <div class="page-title">&#128193; Book Categories</div>
  <div class="page-sub">Organize books by genre or subject area</div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>$msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>$error</div>"; endif; ?>

<div class="dash-grid">
  <div class="card">
    <div class="card-header"><span class="card-title">Add New Category</span></div>
    <div class="card-body">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Category Name *</label>
          <input type="text" name="category_name" class="form-control" placeholder="e.g. Computer Science" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <input type="text" name="description" class="form-control" placeholder="Brief description">
        </div>
        <button type="submit" class="btn btn-primary">&#43; Add Category</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title">All Categories</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Category</th><th>Description</th><th>Books</th><th>Action</th></tr></thead>
        <tbody>
          <?php $i=1; while ($c = $cats->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><strong><?= htmlspecialchars($c['category_name']) ?></strong></td>
            <td><?= htmlspecialchars($c['description'] ?? '—') ?></td>
            <td><span class="badge badge-blue"><?= $c['book_count'] ?></span></td>
            <td>
              <a href="categories.php?delete=<?= $c['category_id'] ?>"
                 class="btn btn-sm btn-danger"
                 onclick="return confirm('Delete this category?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
