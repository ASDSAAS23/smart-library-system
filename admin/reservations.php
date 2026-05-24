<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();

$pageTitle    = 'Reservation Queue';
$flash        = null;
$fulfilTarget = null;
$borrowLimit  = (int) getSetting($conn, 'borrow_limit', 3);
$maxBorrowDays = (int) getSetting($conn, 'borrow_days', 7);
$today         = date('Y-m-d');
$minDueDate    = date('Y-m-d', strtotime('+1 day'));
$maxDueDate    = date('Y-m-d', strtotime("+{$maxBorrowDays} days"));

/* ── POST: fulfil with chosen due date ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fulfil_reservation'])) {
    $resId   = (int) ($_POST['reservation_id'] ?? 0);
    $dueDate = trim($_POST['due_date'] ?? '');

    $stmt = $conn->prepare("
        SELECT r.*, b.available_copies, b.book_condition, b.title,
               u.full_name, u.matric_no
        FROM reservations r
        JOIN books b ON r.book_id = b.id
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ? AND r.status = 'active'
        LIMIT 1
    ");
    $stmt->bind_param('i', $resId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if (!$res) {
        $flash = ['type' => 'error', 'message' => 'Reservation not found or already processed.'];
    } elseif ((int)$res['available_copies'] < 1 || $res['book_condition'] === 'lost') {
        $flash = ['type' => 'error', 'message' => 'This book still has no available copies. Return a copy first, then fulfil.'];
    } elseif (countActiveBorrows($conn, (int)$res['user_id']) >= $borrowLimit) {
        $flash = ['type' => 'error', 'message' => "Student has reached the borrowing limit of {$borrowLimit} books. Ask them to return one first."];
    } elseif (hasActiveBorrow($conn, (int)$res['user_id'], (int)$res['book_id'])) {
        $flash = ['type' => 'error', 'message' => 'Student already has this book on active loan.'];
    } else {
        $sel = DateTime::createFromFormat('Y-m-d', $dueDate);
        if (!$sel || $sel->format('Y-m-d') !== $dueDate || $dueDate < $minDueDate) {
            $flash = ['type' => 'error', 'message' => "Please choose a valid return date (minimum: {$minDueDate})."];
        } else {
            $ins = $conn->prepare("INSERT INTO borrow_records (user_id, book_id, borrowed_at, due_date, status, fine_amount, fine_paid, payment_status) VALUES (?, ?, CURDATE(), ?, 'borrowed', 0, 0, 'paid')");
            $uid = (int)$res['user_id']; $bid = (int)$res['book_id'];
            $ins->bind_param('iis', $uid, $bid, $dueDate);
            $ins->execute();

            $upd = $conn->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0');
            $upd->bind_param('i', $bid); $upd->execute();

            $fUpd = $conn->prepare("UPDATE reservations SET status = 'fulfilled' WHERE id = ?");
            $fUpd->bind_param('i', $resId); $fUpd->execute();

            syncBookAvailability($conn, $bid);
            logActivity($conn, (int)$_SESSION['user_id'], 'admin', 'FULFIL_RESERVATION',
                "Fulfilled reservation ID {$resId} for student {$res['full_name']}, book '{$res['title']}', due {$dueDate}");

            $flash = ['type' => 'success', 'message' => "Reservation fulfilled. Borrow record created for {$res['full_name']} — due " . date('D, d M Y', strtotime($dueDate)) . "."];
        }
    }
}

/* ── GET: cancel ── */
if (isset($_GET['cancel'])) {
    $id   = (int) $_GET['cancel'];
    $stmt = $conn->prepare("SELECT r.book_id, u.full_name FROM reservations r JOIN users u ON r.user_id = u.id WHERE r.id = ? AND r.status = 'active' LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res) {
        $upd = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
        $upd->bind_param('i', $id); $upd->execute();
        syncBookAvailability($conn, (int)$res['book_id']);
        logActivity($conn, (int)$_SESSION['user_id'], 'admin', 'CANCEL_RESERVATION', "Admin cancelled reservation ID {$id}");
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Reservation for {$res['full_name']} cancelled."];
    }
    header('Location: /smart-library-system/admin/reservations.php'); exit;
}

/* Read session flash after redirect */
if (!$flash && isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

/* ── GET: open fulfil modal ── */
if (isset($_GET['fulfil'])) {
    $id   = (int) $_GET['fulfil'];
    $stmt = $conn->prepare("
        SELECT r.*, b.title, b.available_copies, b.book_condition,
               u.full_name, u.matric_no, u.department
        FROM reservations r
        JOIN books b ON r.book_id = b.id
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ? AND r.status = 'active'
        LIMIT 1
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $fulfilTarget = $stmt->get_result()->fetch_assoc();
}

/* ── Fetch all reservations ── */
$filter = trim($_GET['filter'] ?? 'active');
$allowedFilters = ['active', 'fulfilled', 'cancelled', 'all'];
if (!in_array($filter, $allowedFilters)) $filter = 'active';

$sql = "
    SELECT r.id, r.user_id, r.book_id, r.reserved_at, r.status,
           b.title, b.cover_image, b.available_copies, b.book_condition,
           c.name AS category_name,
           u.full_name, u.matric_no, u.department,
           (SELECT COUNT(*) FROM reservations r2 WHERE r2.book_id = r.book_id AND r2.status = 'active' AND r2.id <= r.id) AS queue_position,
           (SELECT COUNT(*) FROM reservations r3 WHERE r3.book_id = r.book_id AND r3.status = 'active') AS queue_total
    FROM reservations r
    JOIN books b ON r.book_id = b.id
    LEFT JOIN categories c ON b.category_id = c.id
    JOIN users u ON r.user_id = u.id
";
if ($filter !== 'all') { $sql .= " WHERE r.status = '" . $conn->real_escape_string($filter) . "'"; }
$sql .= " ORDER BY r.id DESC";

$result       = $conn->query($sql);
$reservations = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$counts = [];
foreach (['active', 'fulfilled', 'cancelled'] as $s) {
    $r = $conn->query("SELECT COUNT(*) AS n FROM reservations WHERE status = '{$s}'")->fetch_assoc();
    $counts[$s] = (int)($r['n'] ?? 0);
}

include __DIR__ . '/../includes/dashboard_top.php';
?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:20px;">
  <div class="stat-card">
    <div class="stat-card__label">Active</div>
    <div class="stat-card__value"><?php echo $counts['active']; ?></div>
    <div class="stat-card__hint">Waiting to be fulfilled</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Fulfilled</div>
    <div class="stat-card__value"><?php echo $counts['fulfilled']; ?></div>
    <div class="stat-card__hint">Converted to borrow</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Cancelled</div>
    <div class="stat-card__value"><?php echo $counts['cancelled']; ?></div>
    <div class="stat-card__hint">Withdrawn by student/admin</div>
  </div>
</div>

<div class="card-soft">
  <div class="section-head">
    <div>
      <h3>Reservation queue</h3>
      <p>To fulfil a reservation, the book must have at least 1 available copy. Click <strong>Fulfil</strong> to set the due date and create the borrow record automatically.</p>
    </div>
    <a href="/smart-library-system/admin/borrowings.php" class="btn btn-light">View Borrowings</a>
  </div>

  <!-- Filter tabs -->
  <div class="filter-tabs">
    <?php foreach (['active' => 'Active', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled', 'all' => 'All'] as $val => $label): ?>
      <a href="?filter=<?php echo $val; ?>" class="filter-tab <?php echo $filter === $val ? 'active' : ''; ?>">
        <?php echo $label; ?>
        <?php if ($val !== 'all' && isset($counts[$val])): ?>
          <span class="filter-tab__count"><?php echo $counts[$val]; ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($reservations): ?>
    <div class="res-admin-list">
      <?php foreach ($reservations as $row): ?>
        <?php
          $canFulfil = ($row['status'] === 'active' && (int)$row['available_copies'] > 0 && $row['book_condition'] !== 'lost');
          $noStock   = ($row['status'] === 'active' && !$canFulfil);
        ?>
        <div class="res-admin-item <?php echo $noStock ? 'res-admin-item--nostock' : ''; ?> <?php echo $row['status'] !== 'active' ? 'res-admin-item--done' : ''; ?>">

          <div class="res-admin-cover">
            <img src="/smart-library-system/uploads/books/<?php echo esc($row['cover_image']); ?>" alt="">
          </div>

          <div class="res-admin-book">
            <div class="res-admin-book__title"><?php echo esc($row['title']); ?></div>
            <div class="res-admin-book__meta">
              <?php echo esc($row['category_name'] ?: '—'); ?>
              &nbsp;&middot;&nbsp;
              <?php echo (int)$row['available_copies']; ?> cop<?php echo (int)$row['available_copies'] === 1 ? 'y' : 'ies'; ?> available
            </div>
            <?php if ($noStock): ?>
              <span class="res-warn-pill">No copies — cannot fulfil yet</span>
            <?php endif; ?>
          </div>

          <div class="res-admin-student">
            <div class="res-admin-student__name"><?php echo esc($row['full_name']); ?></div>
            <div class="res-admin-student__meta"><?php echo esc($row['matric_no']); ?> &middot; <?php echo esc($row['department']); ?></div>
            <div class="res-admin-student__date">Reserved <?php echo date('d M Y', strtotime($row['reserved_at'])); ?></div>
          </div>

          <div class="res-admin-queue">
            <?php if ($row['status'] === 'active'): ?>
              <span class="badge warning">Active</span>
              <div class="res-queue-pos">#<?php echo $row['queue_position']; ?> of <?php echo $row['queue_total']; ?></div>
            <?php elseif ($row['status'] === 'fulfilled'): ?>
              <span class="badge available">Fulfilled</span>
            <?php else: ?>
              <span class="badge muted"><?php echo ucfirst(esc($row['status'])); ?></span>
            <?php endif; ?>
          </div>

          <div class="res-admin-actions">
            <?php if ($row['status'] === 'active'): ?>
              <?php if ($canFulfil): ?>
                <a href="?fulfil=<?php echo $row['id']; ?><?php echo $filter !== 'active' ? '&filter=' . $filter : ''; ?>"
                   class="btn btn-primary" style="font-size:13px;padding:8px 14px;">Fulfil</a>
              <?php else: ?>
                <button class="btn btn-primary" disabled title="No copies available" style="font-size:13px;padding:8px 14px;">Fulfil</button>
              <?php endif; ?>
              <a href="?cancel=<?php echo $row['id']; ?>"
                 class="btn btn-secondary"
                 style="font-size:13px;padding:8px 14px;"
                 onclick="return confirm('Cancel this reservation for <?php echo esc(addslashes($row['full_name'])); ?>?');">
                Cancel
              </a>
            <?php else: ?>
              <span class="muted" style="font-size:13px;">Processed</span>
            <?php endif; ?>
          </div>

        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state" style="margin-top:16px;">
      No <?php echo $filter === 'all' ? '' : $filter . ' '; ?>reservations found.
    </div>
  <?php endif; ?>
</div>

<!-- ── Fulfil modal (global .modal-overlay pattern) ── -->
<?php if ($fulfilTarget): ?>
<div class="modal-overlay show" id="fulfilModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 class="modal-title">Fulfil reservation</h3>
      <p class="modal-desc">Create a borrow record for <strong><?php echo esc($fulfilTarget['full_name']); ?></strong> for the book <strong><?php echo esc($fulfilTarget['title']); ?></strong>.</p>
    </div>

    <div class="fulfil-student-card">
      <div>
        <div style="font-weight:700;font-size:14px;"><?php echo esc($fulfilTarget['full_name']); ?></div>
        <div style="color:var(--text-muted);font-size:13px;"><?php echo esc($fulfilTarget['matric_no']); ?> &middot; <?php echo esc($fulfilTarget['department']); ?></div>
      </div>
      <div style="text-align:right;">
        <div style="font-weight:700;font-size:14px;"><?php echo esc($fulfilTarget['title']); ?></div>
        <div style="color:var(--text-muted);font-size:12px;"><?php echo (int)$fulfilTarget['available_copies']; ?> cop<?php echo (int)$fulfilTarget['available_copies'] === 1 ? 'y' : 'ies'; ?> available</div>
      </div>
    </div>

    <form method="POST" class="form-stack" style="margin-top:18px;">
      <input type="hidden" name="reservation_id" value="<?php echo (int)$fulfilTarget['id']; ?>">
      <div>
        <label class="form-label">Return date for this student</label>
        <input class="field" type="date" name="due_date"
               min="<?php echo $minDueDate; ?>"
               max="<?php echo $maxDueDate; ?>"
               value="<?php echo $maxDueDate; ?>"
               required>
        <div class="form-hint">The borrow record will be created with today as the borrowed date and this as the due date.</div>
      </div>
      <div class="modal-actions">
        <a href="/smart-library-system/admin/reservations.php" class="btn btn-secondary">Cancel</a>
        <button class="btn btn-primary" type="submit" name="fulfil_reservation">Confirm &amp; Create Borrow Record</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
