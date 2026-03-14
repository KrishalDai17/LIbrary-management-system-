<?php
// ============================================================
//  add_book.php — Add / Edit Book
// ============================================================
require_once 'includes/db_connect.php';
require_once 'includes/header.php';

$msg   = '';
$error = '';
$book  = [];     // used when editing
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

// --- Load categories for dropdown ---
$cats = $conn->query("SELECT category_id, category_name FROM category ORDER BY category_name");

// --- Editing: pre-fill form ---
if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM book WHERE book_id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$book) { $error = 'Book not found.'; $edit_id = 0; }
}

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn       = trim($_POST['isbn']       ?? '');
    $title      = trim($_POST['title']      ?? '');
    $author     = trim($_POST['author']     ?? '');
    $publisher  = trim($_POST['publisher']  ?? '');
    $year       = (int)($_POST['year']      ?? 0);
    $cat_id     = (int)($_POST['category_id'] ?? 0);
    $total      = max(1, (int)($_POST['total_copies'] ?? 1));
    $rack       = trim($_POST['rack_location'] ?? '');
    $notes      = trim($_POST['notes']      ?? '');
    $pid        = (int)($_POST['post_id']   ?? 0);

    if ($title === '' || $author === '') {
        $error = 'Title and Author are required fields.';
    } else {
        if ($pid > 0) {
            // --- UPDATE existing book ---
            $stmt = $conn->prepare("
                UPDATE book
                SET isbn=?, title=?, author=?, publisher=?,
                    year_published=?, category_id=?, total_copies=?,
                    rack_location=?, notes=?
                WHERE book_id=?
            ");
            $stmt->bind_param("ssssiiissi",
                $isbn, $title, $author, $publisher,
                $year, $cat_id, $total,
                $rack, $notes, $pid
            );
            $stmt->execute();
            $stmt->close();
            $msg = "Book '<strong>" . htmlspecialchars($title) . "</strong>' updated successfully.";
            $edit_id = 0; $book = [];
        } else {
            // --- INSERT new book ---
            // Check duplicate ISBN
            if ($isbn !== '') {
                $chk = $conn->prepare("SELECT book_id FROM book WHERE isbn=?");
                $chk->bind_param("s", $isbn);
                $chk->execute();
                if ($chk->get_result()->num_rows > 0) {
                    $error = 'A book with this ISBN already exists.';
                }
                $chk->close();
            }
            if (!$error) {
                $stmt = $conn->prepare("
                    INSERT INTO book (isbn,title,author,publisher,year_published,
                                     category_id,total_copies,available_copies,rack_location,notes)
                    VALUES (?,?,?,?,?,?,?,?,?,?)
                ");
                $stmt->bind_param("ssssiiisss",
                    $isbn, $title, $author, $publisher,
                    $year, $cat_id, $total, $total, $rack, $notes
                );
                $stmt->execute();
                $stmt->close();
                $msg = "Book '<strong>" . htmlspecialchars($title) . "</strong>' added successfully.";
                $book = [];
            }
        }
    }
}
?>

<div class="page-header">
  <div class="page-title"><?= $edit_id > 0 ? '&#9998; Edit Book' : '&#43; Add New Book' ?></div>
  <div class="page-sub"><?= $edit_id > 0 ? 'Update book details in the catalog' : 'Add a new book to the library catalog' ?></div>
</div>

<?php if ($msg):   echo "<div class='alert alert-success'>&#10003; $msg</div>"; endif; ?>
<?php if ($error): echo "<div class='alert alert-danger'>&#9888; " . htmlspecialchars($error) . "</div>"; endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">Book Information</span>
    <a href="view_books.php" class="btn btn-sm btn-outline">&#8592; Back to Books List</a>
  </div>
  <div class="card-body">
    <form method="POST" action="add_book.php">
      <input type="hidden" name="post_id" value="<?= $edit_id ?>">

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Book Title *</label>
          <input type="text" name="title" class="form-control"
                 value="<?= htmlspecialchars($book['title'] ?? '') ?>"
                 placeholder="e.g. Introduction to Algorithms" required>
        </div>
        <div class="form-group">
          <label class="form-label">Author(s) *</label>
          <input type="text" name="author" class="form-control"
                 value="<?= htmlspecialchars($book['author'] ?? '') ?>"
                 placeholder="e.g. Thomas H. Cormen" required>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">ISBN</label>
          <input type="text" name="isbn" class="form-control"
                 value="<?= htmlspecialchars($book['isbn'] ?? '') ?>"
                 placeholder="e.g. 978-0-262-03384-8">
        </div>
        <div class="form-group">
          <label class="form-label">Publisher</label>
          <input type="text" name="publisher" class="form-control"
                 value="<?= htmlspecialchars($book['publisher'] ?? '') ?>"
                 placeholder="e.g. MIT Press">
        </div>
      </div>

      <div class="form-grid-3">
        <div class="form-group">
          <label class="form-label">Year Published</label>
          <input type="number" name="year" class="form-control"
                 value="<?= $book['year_published'] ?? date('Y') ?>"
                 min="1900" max="<?= date('Y') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category_id" class="form-control">
            <option value="">-- Select Category --</option>
            <?php $cats->data_seek(0); while ($c = $cats->fetch_assoc()): ?>
              <option value="<?= $c['category_id'] ?>"
                <?= isset($book['category_id']) && $book['category_id']==$c['category_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['category_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Total Copies</label>
          <input type="number" name="total_copies" class="form-control"
                 value="<?= $book['total_copies'] ?? 1 ?>" min="1">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Rack / Shelf Location</label>
          <input type="text" name="rack_location" class="form-control"
                 value="<?= htmlspecialchars($book['rack_location'] ?? '') ?>"
                 placeholder="e.g. CS-A01">
        </div>
        <div class="form-group">
          <label class="form-label">Notes</label>
          <input type="text" name="notes" class="form-control"
                 value="<?= htmlspecialchars($book['notes'] ?? '') ?>"
                 placeholder="Optional notes">
        </div>
      </div>

      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary">
          <?= $edit_id > 0 ? '&#10004; Update Book' : '&#43; Save Book' ?>
        </button>
        <a href="view_books.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
