<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Category Management';
$flash = null;
$edit  = null;

if (isset($_GET['delete'])) {
    $id    = (int)$_GET['delete'];
    $check = $conn->prepare("SELECT COUNT(*) AS total FROM books WHERE category_id=?");
    $check->bind_param('i', $id); $check->execute();
    if ((int)($check->get_result()->fetch_assoc()['total'] ?? 0) > 0) {
        $flash = ['type' => 'error', 'message' => 'This category cannot be deleted because books are linked to it.'];
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
        $stmt->bind_param('i', $id); $stmt->execute();
        redirect('/smart-library-system/admin/categories.php');
    }
}
if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $id); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['category_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
        $stmt->bind_param('ssi', $name, $description, $id); $stmt->execute();
        $flash = ['type' => 'success', 'message' => 'Category updated successfully.'];
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (name,description) VALUES (?,?)");
        $stmt->bind_param('ss', $name, $description); $stmt->execute();
        $flash = ['type' => 'success', 'message' => 'Category added successfully.'];
    }
}
$categories = $conn->query("SELECT c.*, COUNT(b.id) AS book_total FROM categories c LEFT JOIN books b ON b.category_id=c.id GROUP BY c.id ORDER BY c.name ASC");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="grid-2 gap-24">

  <section class="card-soft">
    <div class="section-head"><h3><?php echo $edit ? 'Edit Category' : 'Add Category'; ?></h3></div>
    <form method="post" class="form-stack">
      <input type="hidden" name="category_id" value="<?php echo esc($edit['id'] ?? ''); ?>">
      <div>
        <label class="form-label">Category Name</label>
        <input class="field" type="text" name="name" required value="<?php echo esc($edit['name'] ?? ''); ?>">
      </div>
      <div>
        <label class="form-label">Description</label>
        <textarea class="field" name="description" rows="4"><?php echo esc($edit['description'] ?? ''); ?></textarea>
      </div>
      <button class="btn btn-primary btn-full" type="submit"><?php echo $edit ? 'Update Category' : 'Add Category'; ?></button>
      <?php if ($edit): ?><a href="categories.php" class="btn btn-soft btn-full" style="margin-top:8px;">Cancel</a><?php endif; ?>
    </form>
  </section>

  <section class="card-soft">
    <div class="table-head"><h3>Existing Categories</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Description</th><th>Books</th><th>Action</th></tr></thead>
        <tbody>
          <?php while ($row = $categories->fetch_assoc()): ?>
          <tr>
            <td><strong><?php echo esc($row['name']); ?></strong></td>
            <td><?php echo esc($row['description']); ?></td>
            <td><?php echo (int)$row['book_total']; ?></td>
            <td class="actions-inline">
              <a class="link-btn" href="?edit=<?php echo $row['id']; ?>">Edit</a>
              <a class="link-btn danger" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this category?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </section>

</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
