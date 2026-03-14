<?php
// ============================================================
//  view_books.php — View, Search and Delete Books
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg   = '';
$error = '';

// --- Delete book ---
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Check if any active issue exists
    $chk = $conn->prepare("SELECT COUNT(*) AS n FROM issue WHERE book_id=? AND status IN ('issued','overdue')");
    $chk->bind_param("i", $del_id);
    $chk->execute();
    $has_issue = $chk->get_result()->fetch_assoc()['n'];
    $chk->close();

    if ($has_issue > 0) {
        $error = "Cannot delete: this book has active issued records. Return it first.";
    } else {
        $stmt = $conn->prepare("DELETE FROM book WHERE book_id=?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $stmt->close();
        $msg = "Book deleted successfully.";
    }
}

// --- Search / Filter ---
$search = trim($_GET['search'] ?? '');
$cat_filter = (int)($_GET['cat'] ?? 0);

$where = "WHERE 1=1";
$params = [];
$types  = '';
if ($search !== '') {
    $like = "%$search%";
    $where .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= 'sss';
}
if ($cat_filter > 0) {
    $where .= " AND b.category_id = ?";
    $params[] = $cat_filter;
    $types   .= 'i';
}

$sql = "
    SELECT b.*, c.category_name
    FROM book b
    LEFT JOIN category c ON b.category_id = c.category_id
    $where
    ORDER BY b.title ASC
";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$books = $stmt->get_result();
$stmt->close();

// Total books count
$total_count = $books->num_rows;

// Categories for filter dropdown
$cats = $conn->query("SELECT category_id, category_name FROM category ORDER BY category_name");
?>

<div class="page-header">
  <div class="page-title">&#128218; Books Catalog</div>
  <div class="page-sub">All books in the library &mdash; Search, Edit, Delete</div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>&#10003; $msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>&#9888; " . htmlspecialchars($error) . "</div>"; endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">All Books <span class="badge badge-blue"><?= $total_count ?> found</span></span>
    <a href="add_book.php" class="btn btn-sm btn-primary">&#43; Add New Book</a>
  </div>

  <!-- Search Bar -->
  <div class="card-body" style="padding-bottom:0">
    <form method="GET" action="view_books.php">
      <div class="search-bar">
        <input type="text" name="search" class="form-control"
               placeholder="Search by title, author, or ISBN..."
               value="<?= htmlspecialchars($search) ?>">
        <select name="cat" class="form-control" style="max-width:200px">
          <option value="0">All Categories</option>
          <?php while ($c = $cats->fetch_assoc()): ?>
            <option value="<?= $c['category_id'] ?>" <?= $cat_filter==$c['category_id']?'selected':'' ?>>
              <?= htmlspecialchars($c['category_name']) ?>
            </option>
          <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search || $cat_filter): ?>
          <a href="view_books.php" class="btn btn-outline">&#215; Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Books Table -->
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Title</th>
          <th>Author</th>
          <th>Category</th>
          <th>ISBN</th>
          <th>Year</th>
          <th>Total</th>
          <th>Available</th>
          <th>Rack</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($books->num_rows > 0): $i = 1; ?>
          <?php while ($b = $books->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><strong><?= htmlspecialchars($b['title']) ?></strong></td>
            <td><?= htmlspecialchars($b['author']) ?></td>
            <td>
              <?php if ($b['category_name']): ?>
                <span class="badge badge-blue"><?= htmlspecialchars($b['category_name']) ?></span>
              <?php else: ?>
                <span class="badge badge-gray">—</span>
              <?php endif; ?>
            </td>
            <td style="font-family:monospace;font-size:11px"><?= htmlspecialchars($b['isbn'] ?? '—') ?></td>
            <td><?= $b['year_published'] ?? '—' ?></td>
            <td><?= $b['total_copies'] ?></td>
            <td>
              <?php
                $avail = $b['available_copies'];
                $cls = $avail == 0 ? 'badge-red' : ($avail <= 1 ? 'badge-amber' : 'badge-green');
              ?>
              <span class="badge <?= $cls ?>"><?= $avail ?> available</span>
            </td>
            <td><?= htmlspecialchars($b['rack_location'] ?? '—') ?></td>
            <td class="tbl-action">
              <a href="add_book.php?edit=<?= $b['book_id'] ?>" class="btn btn-sm btn-warning">&#9998; Edit</a>
              <a href="view_books.php?delete=<?= $b['book_id'] ?>"
                 class="btn btn-sm btn-danger"
                 onclick="return confirm('Delete book: <?= addslashes($b['title']) ?>?')">
                 &#215; Delete
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="10" class="empty-state">
            <?= $search ? "No books match your search." : "No books in catalog yet." ?>
            <a href="add_book.php">Add one now &rarr;</a>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
