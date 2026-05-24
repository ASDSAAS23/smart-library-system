<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Author Management';
$flash = null;
$edit  = null;

if (isset($_GET['delete'])) {
    $id    = (int)$_GET['delete'];
    $check = $conn->prepare("SELECT COUNT(*) AS total FROM books WHERE author_id=?");
    $check->bind_param('i', $id); $check->execute();
    if ((int)($check->get_result()->fetch_assoc()['total'] ?? 0) > 0) {
        $flash = ['type' => 'error', 'message' => 'This author cannot be deleted because books are linked to the record.'];
    } else {
        $stmt = $conn->prepare("DELETE FROM authors WHERE id=?");
        $stmt->bind_param('i', $id); $stmt->execute();
        redirect('/smart-library-system/admin/authors.php');
    }
}
if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM authors WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $id); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['author_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $bio  = trim($_POST['bio'] ?? '');
    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE authors SET name=?, bio=? WHERE id=?");
        $stmt->bind_param('ssi', $name, $bio, $id); $stmt->execute();
        $flash = ['type' => 'success', 'message' => 'Author updated successfully.'];
    } else {
        $stmt = $conn->prepare("INSERT INTO authors (name,bio) VALUES (?,?)");
        $stmt->bind_param('ss', $name, $bio); $stmt->execute();
        $flash = ['type' => 'success', 'message' => 'Author added successfully.'];
    }
}
$authors = $conn->query("SELECT a.*, COUNT(b.id) AS book_total FROM authors a LEFT JOIN books b ON b.author_id=a.id GROUP BY a.id ORDER BY a.name ASC");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="grid-2 gap-24">

  <section class="card-soft">
    <div class="section-head"><h3><?php echo $edit ? 'Edit Author' : 'Add Author'; ?></h3></div>
    <form method="post" class="form-stack">
      <input type="hidden" name="author_id" value="<?php echo esc($edit['id'] ?? ''); ?>">
      <div>
        <label class="form-label">Author Name</label>
        <input class="field" type="text" name="name" required value="<?php echo esc($edit['name'] ?? ''); ?>">
      </div>
      <div>
        <label class="form-label">Short Bio</label>
        <textarea class="field" name="bio" rows="4"><?php echo esc($edit['bio'] ?? ''); ?></textarea>
      </div>
      <button class="btn btn-primary btn-full" type="submit"><?php echo $edit ? 'Update Author' : 'Add Author'; ?></button>
      <?php if ($edit): ?><a href="authors.php" class="btn btn-soft btn-full" style="margin-top:8px;">Cancel</a><?php endif; ?>
    </form>
  </section>

  <section class="card-soft">
    <div class="table-head"><h3>Existing Authors</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Bio</th><th>Books</th><th>Action</th></tr></thead>
        <tbody>
          <?php while ($row = $authors->fetch_assoc()): ?>
          <tr>
            <td><strong><?php echo esc($row['name']); ?></strong></td>
            <td><?php echo esc(mb_strimwidth($row['bio'] ?: '—', 0, 80, '...')); ?></td>
            <td><?php echo (int)$row['book_total']; ?></td>
            <td class="actions-inline">
              <a class="link-btn" href="?edit=<?php echo $row['id']; ?>">Edit</a>
              <a class="link-btn danger" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this author?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </section>

</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
