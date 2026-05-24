<?php
require_once __DIR__ . '/../includes/init.php';
requireStudent();

$userId    = (int) $_SESSION['user_id'];
$pageTitle = 'My Reservations';
$flash     = null;

if (isset($_GET['cancel'])) {
    $id   = (int) $_GET['cancel'];
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE id = ? AND user_id = ? AND status = 'active' LIMIT 1");
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        $upd = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
        $upd->bind_param('i', $id);
        $upd->execute();
        syncBookAvailability($conn, (int)$res['book_id']);
        logActivity($conn, $userId, 'student', 'CANCEL_RESERVATION', "Cancelled reservation ID {$id}");
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Reservation cancelled successfully.'];
    }
    header('Location: /smart-library-system/student/reservations.php'); exit;
}

if (!$flash && isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$reservations = $conn->prepare("
    SELECT r.id, r.book_id, r.reserved_at, r.status,
           b.title, b.cover_image, b.available_copies, b.book_condition,
           c.name AS category_name, a.name AS author_name
    FROM reservations r
    JOIN books b ON r.book_id = b.id
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN authors a ON b.author_id = a.id
    WHERE r.user_id = ?
    ORDER BY r.status = 'active' DESC, r.id DESC
");
$reservations->bind_param('i', $userId);
$reservations->execute();
$rows = $reservations->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($rows as &$row) {
    if ($row['status'] === 'active') {
        $qStmt = $conn->prepare("SELECT COUNT(*) AS pos FROM reservations WHERE book_id = ? AND status = 'active' AND id <= ?");
        $qStmt->bind_param('ii', $row['book_id'], $row['id']);
        $qStmt->execute();
        $row['queue_position'] = (int)($qStmt->get_result()->fetch_assoc()['pos'] ?? 1);

        $tStmt = $conn->prepare("SELECT COUNT(*) AS total FROM reservations WHERE book_id = ? AND status = 'active'");
        $tStmt->bind_param('i', $row['book_id']);
        $tStmt->execute();
        $row['queue_total'] = (int)($tStmt->get_result()->fetch_assoc()['total'] ?? 1);
    } else {
        $row['queue_position'] = null;
        $row['queue_total']    = null;
    }
}
unset($row);

$activeCount = count(array_filter($rows, fn($r) => $r['status'] === 'active'));

include __DIR__ . '/../includes/dashboard_top.php';
?>

<!-- Summary -->
<div class="stats-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:20px;">
  <div class="stat-card">
    <div class="stat-card__label">Active Reservations</div>
    <div class="stat-card__value"><?php echo $activeCount; ?></div>
    <div class="stat-card__hint">Out of 3 allowed slots</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Slots Remaining</div>
    <div class="stat-card__value"><?php echo max(0, 3 - $activeCount); ?></div>
    <div class="stat-card__hint">You can reserve <?php echo max(0, 3 - $activeCount); ?> more</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Total Reservations</div>
    <div class="stat-card__value"><?php echo count($rows); ?></div>
    <div class="stat-card__hint">Including past requests</div>
  </div>
</div>

<div class="card-soft">
  <div class="section-head">
    <div>
      <h3>My reservation queue</h3>
      <p>Active reservations are processed by the librarian when a copy becomes available. You can cancel anytime.</p>
    </div>
    <a href="/smart-library-system/student/catalog.php" class="btn btn-primary">Browse Catalog</a>
  </div>

  <?php if ($rows): ?>
    <div class="reservations-list">
      <?php foreach ($rows as $row): ?>
        <div class="res-item <?php echo $row['status'] !== 'active' ? 'res-item--dim' : ''; ?>">

          <div class="res-item__cover">
            <img src="/smart-library-system/uploads/books/<?php echo esc($row['cover_image']); ?>" alt="<?php echo esc($row['title']); ?>">
          </div>

          <div class="res-item__info">
            <div class="res-item__title"><?php echo esc($row['title']); ?></div>
            <div class="res-item__meta">
              <?php echo esc($row['author_name'] ?: 'Unknown Author'); ?>
              &nbsp;&middot;&nbsp;
              <?php echo esc($row['category_name'] ?: 'General'); ?>
            </div>
            <div class="res-item__date">Reserved on <?php echo date('D, d M Y', strtotime($row['reserved_at'])); ?></div>
          </div>

          <div class="res-item__status">
            <?php if ($row['status'] === 'active'): ?>
              <span class="badge warning">Active</span>
              <div class="res-queue-badge">
                Queue position <strong>#<?php echo $row['queue_position']; ?></strong>
                of <?php echo $row['queue_total']; ?>
              </div>
            <?php elseif ($row['status'] === 'fulfilled'): ?>
              <span class="badge available">Fulfilled</span>
              <div class="res-queue-badge">Borrow record created</div>
            <?php else: ?>
              <span class="badge muted"><?php echo ucfirst(esc($row['status'])); ?></span>
            <?php endif; ?>
          </div>

          <div class="res-item__action">
            <?php if ($row['status'] === 'active'): ?>
              <a href="?cancel=<?php echo $row['id']; ?>"
                 class="btn btn-secondary"
                 onclick="return confirm('Cancel your reservation for \'<?php echo esc(addslashes($row['title'])); ?>\'? You will lose your queue position.');">
                Cancel
              </a>
            <?php else: ?>
              <span class="muted" style="font-size:13px;">No action</span>
            <?php endif; ?>
          </div>

        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <h3 class="heading-md" style="margin-bottom:8px;">No reservations yet</h3>
      <p class="text-muted" style="margin-bottom:20px;">When a book you want is unavailable, you can reserve it from the catalog.</p>
      <a href="/smart-library-system/student/catalog.php" class="btn btn-primary">Browse Catalog</a>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
