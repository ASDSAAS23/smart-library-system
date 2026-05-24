<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Book Management';
$flash = null;
$editBook = null;

if (isset($_GET['delete'])) {
  $bookId = (int)$_GET['delete'];
  $check = $conn->prepare("SELECT COUNT(*) AS total FROM borrow_records WHERE book_id=?");
  $check->bind_param('i', $bookId); $check->execute();
  if ((int)($check->get_result()->fetch_assoc()['total'] ?? 0) > 0) {
    $flash = ['type' => 'error', 'message' => 'This book cannot be deleted because borrowing records exist.'];
  } else {
    $stmt = $conn->prepare("DELETE FROM books WHERE id=?");
    $stmt->bind_param('i', $bookId); $stmt->execute();
    redirect('/smart-library-system/admin/books.php');
  }
}

if (isset($_GET['edit'])) {
  $bookId = (int)$_GET['edit'];
  $stmt = $conn->prepare("SELECT * FROM books WHERE id=? LIMIT 1");
  $stmt->bind_param('i', $bookId); $stmt->execute();
  $editBook = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $bookId         = (int)($_POST['book_id'] ?? 0);
  $title          = trim($_POST['title'] ?? '');
  $categoryId     = (int)($_POST['category_id'] ?? 0);
  $authorId       = (int)($_POST['author_id'] ?? 0);
  $isbn           = trim($_POST['isbn'] ?? '');
  $shelfCode      = trim($_POST['shelf_code'] ?? '');
  $publicationYear= (int)($_POST['publication_year'] ?? date('Y'));
  $totalCopies    = max(0, (int)($_POST['total_copies'] ?? 0));
  $availableCopies= max(0, (int)($_POST['available_copies'] ?? 0));
  $condition      = $_POST['book_condition'] ?? 'good';
  $description    = trim($_POST['description'] ?? '');

  if ($availableCopies > $totalCopies) {
    $flash = ['type' => 'error', 'message' => 'Available copies cannot be greater than total copies.'];
  } else {
    $cover = uploadImage('cover_image', __DIR__ . '/../uploads/books', 'default-book.jpg');
    if ($bookId > 0) {
      if ($cover === 'default-book.jpg' && !empty($_POST['existing_cover'])) { $cover = $_POST['existing_cover']; }
      $stmt = $conn->prepare("UPDATE books SET title=?, category_id=?, author_id=?, isbn=?, shelf_code=?, publication_year=?, total_copies=?, available_copies=?, description=?, cover_image=?, book_condition=? WHERE id=?");
      $stmt->bind_param('siissiissssi', $title, $categoryId, $authorId, $isbn, $shelfCode, $publicationYear, $totalCopies, $availableCopies, $description, $cover, $condition, $bookId);
      $stmt->execute();
      syncBookAvailability($conn, $bookId);
      $flash = ['type' => 'success', 'message' => 'Book updated successfully.'];
    } else {
      $stmt = $conn->prepare("INSERT INTO books (title, category_id, author_id, isbn, shelf_code, publication_year, total_copies, available_copies, description, cover_image, book_condition, availability_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')");
      $stmt->bind_param('siissiissss', $title, $categoryId, $authorId, $isbn, $shelfCode, $publicationYear, $totalCopies, $availableCopies, $description, $cover, $condition);
      $stmt->execute();
      syncBookAvailability($conn, $stmt->insert_id);
      $flash = ['type' => 'success', 'message' => 'Book added successfully.'];
    }
  }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$authors    = $conn->query("SELECT * FROM authors ORDER BY name ASC");
$books      = $conn->query("SELECT b.*, c.name AS category_name, a.name AS author_name FROM books b JOIN categories c ON b.category_id=c.id JOIN authors a ON b.author_id=a.id ORDER BY b.id DESC");
include __DIR__ . '/../includes/dashboard_top.php';
?>

<div class="grid-2" style="grid-template-columns: 320px 1fr;">

  <!-- Add/Edit Form -->
  <aside>
    <section class="card-soft">
      <div class="section-head">
        <h3><?php echo $editBook ? 'Edit Book' : 'Add New Book'; ?></h3>
      </div>
      <form method="post" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="book_id" value="<?php echo esc($editBook['id'] ?? ''); ?>">
        <input type="hidden" name="existing_cover" value="<?php echo esc($editBook['cover_image'] ?? ''); ?>">

        <div><label class="form-label">Title</label><input class="field" type="text" name="title" required value="<?php echo esc($editBook['title'] ?? ''); ?>"></div>
        <div><label class="form-label">Category</label>
          <select class="select" name="category_id" required><option value="">Select</option>
            <?php $categories->data_seek(0); while ($row = $categories->fetch_assoc()): ?>
              <option value="<?php echo $row['id']; ?>" <?php echo (($editBook['category_id'] ?? '') == $row['id']) ? 'selected' : ''; ?>><?php echo esc($row['name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div><label class="form-label">Author</label>
          <select class="select" name="author_id" required><option value="">Select</option>
            <?php $authors->data_seek(0); while ($row = $authors->fetch_assoc()): ?>
              <option value="<?php echo $row['id']; ?>" <?php echo (($editBook['author_id'] ?? '') == $row['id']) ? 'selected' : ''; ?>><?php echo esc($row['name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div><label class="form-label">ISBN</label><input class="field" type="text" name="isbn" required value="<?php echo esc($editBook['isbn'] ?? ''); ?>"></div>
          <div><label class="form-label">Shelf</label><input class="field" type="text" name="shelf_code" value="<?php echo esc($editBook['shelf_code'] ?? ''); ?>"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div><label class="form-label">Total</label><input class="field" type="number" name="total_copies" value="<?php echo esc($editBook['total_copies'] ?? 1); ?>"></div>
          <div><label class="form-label">Avail</label><input class="field" type="number" name="available_copies" value="<?php echo esc($editBook['available_copies'] ?? 1); ?>"></div>
        </div>

        <div><label class="form-label">Condition</label>
          <select class="select" name="book_condition">
            <option value="good"    <?php echo ($editBook['book_condition'] ?? '') === 'good'    ? 'selected' : ''; ?>>Good</option>
            <option value="damaged" <?php echo ($editBook['book_condition'] ?? '') === 'damaged' ? 'selected' : ''; ?>>Damaged</option>
            <option value="lost"    <?php echo ($editBook['book_condition'] ?? '') === 'lost'    ? 'selected' : ''; ?>>Lost</option>
          </select>
        </div>
        <div><label class="form-label">Cover Image</label><input class="field" type="file" name="cover_image" accept="image/*"></div>

        <button class="btn btn-primary btn-full" type="submit"><?php echo $editBook ? 'Update Book' : 'Add Book'; ?></button>
        <?php if ($editBook): ?><a href="books.php" class="btn btn-soft btn-full" style="margin-top:8px;">Cancel Edit</a><?php endif; ?>
      </form>
    </section>
  </aside>

  <!-- Catalog Grid -->
  <section>
    <div class="section-head">
      <div><h3>Inventory Catalog</h3><p>All catalogued titles across the library system.</p></div>
    </div>
    <div class="catalog-grid">
      <?php while ($book = $books->fetch_assoc()): ?>
      <article class="book-card">
        <div class="book-card__cover">
          <img src="/smart-library-system/uploads/books/<?php echo esc($book['cover_image']); ?>" alt="">
        </div>
        <div class="book-card__body">
          <div class="book-card__meta">
            <span class="badge <?php echo statusClass($book['availability_status']); ?>"><?php echo esc($book['availability_status']); ?></span>
            <span class="badge muted"><?php echo esc($book['category_name']); ?></span>
          </div>
          <h3><?php echo esc($book['title']); ?></h3>
          <div class="book-card__author"><?php echo esc($book['author_name']); ?></div>
          <p class="book-card__desc"><?php echo esc(mb_strimwidth($book['description'] ?: 'No description available.', 0, 80, '...')); ?></p>
          <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">
            Copies: <strong><?php echo $book['available_copies']; ?>/<?php echo $book['total_copies']; ?></strong> &middot; <?php echo esc($book['shelf_code']); ?>
          </div>
          <div class="actions-inline" style="margin-top:10px;">
            <a class="btn btn-soft" href="?edit=<?php echo $book['id']; ?>">Edit</a>
            <a class="btn btn-soft" style="color:var(--danger);" href="?delete=<?php echo $book['id']; ?>" onclick="return confirm('Delete this book? This action cannot be undone.')">Delete</a>
          </div>
        </div>
      </article>
      <?php endwhile; ?>
    </div>
  </section>
</div>

<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
