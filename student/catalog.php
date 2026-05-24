<?php
require_once __DIR__ . '/../includes/init.php';
requireStudent();

$userId        = (int) $_SESSION['user_id'];
$pageTitle     = 'Smart Catalog';
$pageSubtitle  = 'Borrow available books instantly, or place a reservation on any title — even ones still in stock — to secure your copy in advance.';

$flash         = null;
$borrowLimit   = (int) getSetting($conn, 'borrow_limit', 3);
$reserveLimit  = 3;
$maxBorrowDays = (int) getSetting($conn, 'borrow_days', 7);
$today         = new DateTimeImmutable('today');
$minDueDate    = $today->modify('+1 day')->format('Y-m-d');
$maxDueDate    = $today->modify("+{$maxBorrowDays} day")->format('Y-m-d');

/* ══════════ POST HANDLERS ══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['borrow_book'])) {
        $bookId  = (int) ($_POST['book_id'] ?? 0);
        $dueDate = trim($_POST['due_date'] ?? '');

        if (countActiveBorrows($conn, $userId) >= $borrowLimit) {
            $flash = ['type' => 'error', 'message' => "You have reached the borrowing limit of {$borrowLimit} books."];
        } else {
            $sel = DateTime::createFromFormat('Y-m-d', $dueDate);
            if (!$sel || $sel->format('Y-m-d') !== $dueDate || $dueDate < $minDueDate || $dueDate > $maxDueDate) {
                $flash = ['type' => 'error', 'message' => "Choose a return date between {$minDueDate} and {$maxDueDate}."];
            } else {
                $stmt = $conn->prepare('SELECT id, title, available_copies, book_condition FROM books WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $bookId); $stmt->execute();
                $book = $stmt->get_result()->fetch_assoc();

                if (!$book) {
                    $flash = ['type' => 'error', 'message' => 'Book not found.'];
                } elseif ((int)$book['available_copies'] < 1 || $book['book_condition'] === 'lost') {
                    $flash = ['type' => 'error', 'message' => 'No copies available right now. Reserve it instead.'];
                } elseif (hasActiveBorrow($conn, $userId, $bookId)) {
                    $flash = ['type' => 'error', 'message' => 'You already have this book on active loan.'];
                } else {
                    $ins = $conn->prepare("INSERT INTO borrow_records (user_id, book_id, borrowed_at, due_date, status, fine_amount, fine_paid, payment_status) VALUES (?, ?, CURDATE(), ?, 'borrowed', 0, 0, 'paid')");
                    $ins->bind_param('iis', $userId, $bookId, $dueDate);
                    if ($ins->execute()) {
                        $upd = $conn->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0');
                        $upd->bind_param('i', $bookId); $upd->execute();
                        syncBookAvailability($conn, $bookId);
                        logActivity($conn, $userId, 'student', 'BORROW_BOOK', "Borrowed book ID {$bookId}, due {$dueDate}");
                        $flash = ['type' => 'success', 'message' => 'Book borrowed! Return by ' . date('D, d M Y', strtotime($dueDate)) . '.'];
                    } else {
                        $flash = ['type' => 'error', 'message' => 'Borrowing failed. Please try again.'];
                    }
                }
            }
        }
    }

    if (isset($_POST['reserve_book'])) {
        $bookId = (int) ($_POST['book_id'] ?? 0);

        if (countActiveReservations($conn, $userId) >= $reserveLimit) {
            $flash = ['type' => 'error', 'message' => "You already have {$reserveLimit} active reservations. Cancel one before adding another."];
        } elseif (hasActiveBorrow($conn, $userId, $bookId)) {
            $flash = ['type' => 'error', 'message' => 'You already have this book on active loan — no need to reserve it.'];
        } elseif (hasActiveReservation($conn, $userId, $bookId)) {
            $flash = ['type' => 'error', 'message' => 'You already have an active reservation for this book.'];
        } else {
            $stmt = $conn->prepare('SELECT title, book_condition FROM books WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $bookId); $stmt->execute();
            $book = $stmt->get_result()->fetch_assoc();

            if (!$book || $book['book_condition'] === 'lost') {
                $flash = ['type' => 'error', 'message' => 'This book is not available for reservation.'];
            } else {
                $ins = $conn->prepare("INSERT INTO reservations (user_id, book_id, reserved_at, status) VALUES (?, ?, CURDATE(), 'active')");
                $ins->bind_param('ii', $userId, $bookId);
                if ($ins->execute()) {
                    $queueSize = getBookQueueSize($conn, $bookId);
                    logActivity($conn, $userId, 'student', 'RESERVE_BOOK', "Reserved book ID {$bookId}, queue pos #{$queueSize}");
                    $flash = ['type' => 'success', 'message' => "Reservation placed — you are #{$queueSize} in the queue for \"{$book['title']}\". The librarian will process it when ready."];
                } else {
                    $flash = ['type' => 'error', 'message' => 'Reservation failed. Please try again.'];
                }
            }
        }
    }

    if (isset($_POST['cancel_reservation'])) {
        $resId = (int) ($_POST['reservation_id'] ?? 0);
        $stmt  = $conn->prepare("SELECT * FROM reservations WHERE id = ? AND user_id = ? AND status = 'active' LIMIT 1");
        $stmt->bind_param('ii', $resId, $userId); $stmt->execute();
        $res   = $stmt->get_result()->fetch_assoc();
        if ($res) {
            $upd = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
            $upd->bind_param('i', $resId); $upd->execute();
            syncBookAvailability($conn, (int)$res['book_id']);
            logActivity($conn, $userId, 'student', 'CANCEL_RESERVATION', "Cancelled reservation ID {$resId}");
            $flash = ['type' => 'success', 'message' => 'Reservation cancelled.'];
        } else {
            $flash = ['type' => 'error', 'message' => 'Reservation not found or already processed.'];
        }
    }
}

/* ══════════ BOOK QUERY ══════════ */
$search       = trim($_GET['q'] ?? '');
$categoryId   = (int) ($_GET['category_id'] ?? 0);
$availability = trim($_GET['availability'] ?? '');

$categories = [];
$res = $conn->query('SELECT id, name FROM categories ORDER BY name ASC');
while ($row = $res->fetch_assoc()) { $categories[] = $row; }

$sql    = "SELECT b.*, c.name AS category_name, a.name AS author_name FROM books b LEFT JOIN categories c ON b.category_id = c.id LEFT JOIN authors a ON b.author_id = a.id WHERE 1=1";
$params = []; $types  = '';

if ($categoryId > 0)                 { $sql .= ' AND b.category_id = ?'; $params[] = $categoryId; $types .= 'i'; }
if ($availability === 'available')   { $sql .= " AND b.available_copies > 0 AND b.book_condition != 'lost'"; }
if ($availability === 'unavailable') { $sql .= " AND (b.available_copies <= 0 OR b.book_condition = 'lost')"; }
if ($search !== '')                  { $sql .= buildBookSearch($search, $params, $types); }
$sql .= ' ORDER BY b.available_copies DESC, b.title ASC';

$stmt = $conn->prepare($sql);
if ($types !== '') { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$myReservations = [];
$myRes = $conn->prepare("SELECT id, book_id FROM reservations WHERE user_id = ? AND status = 'active'");
$myRes->bind_param('i', $userId); $myRes->execute();
foreach ($myRes->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $myReservations[(int)$r['book_id']] = (int)$r['id'];
}
$activeReservationCount = count($myReservations);

include __DIR__ . '/../includes/dashboard_top.php';
?>

<?php if ($activeReservationCount > 0): ?>
<div class="reservation-bar">
  <div>
    <strong><?php echo $activeReservationCount; ?>/<?php echo $reserveLimit; ?></strong> reservation slot<?php echo $activeReservationCount !== 1 ? 's' : ''; ?> used
    &mdash; <?php echo $reserveLimit - $activeReservationCount; ?> remaining
  </div>
  <a href="/smart-library-system/student/reservations.php" class="btn btn-soft" style="padding:6px 14px;font-size:13px;">Manage Reservations</a>
</div>
<?php endif; ?>

<section class="catalog-hero">
  <div class="section-head">
    <div>
      <h3>Browse and borrow</h3>
      <p>Borrow available books instantly. You can also <strong>reserve any book</strong> — even in-stock ones — to queue for it when borrowing isn't right yet.</p>
    </div>
  </div>
  <form method="GET" class="catalog-toolbar">
    <input class="field" type="text" name="q" placeholder="Search by title, author, subject..." value="<?php echo esc($search); ?>">
    <select class="select" name="category_id">
      <option value="0">All categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?php echo (int)$cat['id']; ?>" <?php echo $categoryId === (int)$cat['id'] ? 'selected' : ''; ?>>
          <?php echo esc($cat['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select class="select" name="availability">
      <option value="">All status</option>
      <option value="available"   <?php echo $availability === 'available'   ? 'selected' : ''; ?>>Available only</option>
      <option value="unavailable" <?php echo $availability === 'unavailable' ? 'selected' : ''; ?>>Unavailable only</option>
    </select>
    <button class="btn btn-primary" type="submit">Search</button>
  </form>
</section>

<?php if ($books): ?>
  <section class="catalog-grid">
    <?php foreach ($books as $book): ?>
      <?php
        $bookId        = (int)$book['id'];
        $available     = ((int)$book['available_copies'] > 0 && $book['book_condition'] !== 'lost');
        $lost          = ($book['book_condition'] === 'lost');
        $alreadyBorrow = hasActiveBorrow($conn, $userId, $bookId);
        $alreadyRes    = isset($myReservations[$bookId]);
        $resId         = $alreadyRes ? $myReservations[$bookId] : null;
        $queueSize     = getBookQueueSize($conn, $bookId);
      ?>
      <article class="book-card">
        <div class="book-card__cover">
          <img src="/smart-library-system/uploads/books/<?php echo esc($book['cover_image']); ?>"
               alt="<?php echo esc($book['title']); ?>">
        </div>
        <div class="book-card__body">
          <div class="book-card__meta">
            <?php if ($lost): ?>
              <span class="badge overdue">Lost</span>
            <?php elseif ($alreadyBorrow): ?>
              <span class="badge borrowed">On Loan</span>
            <?php elseif ($available): ?>
              <span class="badge available">Available</span>
            <?php else: ?>
              <span class="badge overdue">Unavailable</span>
            <?php endif; ?>
            <?php if ($alreadyRes): ?><span class="badge warning">Reserved</span><?php endif; ?>
            <span class="badge muted"><?php echo esc($book['category_name'] ?: 'General'); ?></span>
          </div>

          <div>
            <h3><?php echo esc($book['title']); ?></h3>
            <div class="book-card__author">By <?php echo esc($book['author_name'] ?: 'Unknown Author'); ?></div>
          </div>

          <p class="book-card__desc">
            <?php echo esc(mb_strimwidth($book['description'] ?: 'No description available.', 0, 120, '...')); ?>
          </p>

          <div class="book-card__facts">
            <div class="book-fact">
              <span>Available</span>
              <strong><?php echo (int)$book['available_copies']; ?></strong>
            </div>
            <div class="book-fact">
              <span>In queue</span>
              <strong><?php echo $queueSize > 0 ? $queueSize . ' waiting' : 'None'; ?></strong>
            </div>
          </div>

          <div class="book-card__actions">
            <?php if ($lost): ?>
              <span class="badge muted" style="padding:10px 14px;justify-content:center;">Book is marked as lost</span>
            <?php elseif ($alreadyBorrow): ?>
              <span class="badge borrowed" style="padding:10px 14px;justify-content:center;">Currently borrowed by you</span>
            <?php else: ?>
              <?php if ($available): ?>
                <button type="button" class="btn btn-primary"
                  data-open-borrow
                  data-book-id="<?php echo $bookId; ?>"
                  data-book-title="<?php echo esc($book['title']); ?>"
                  data-min-date="<?php echo $minDueDate; ?>"
                  data-max-date="<?php echo $maxDueDate; ?>">
                  Borrow Book
                </button>
              <?php endif; ?>

              <?php if ($alreadyRes): ?>
                <button type="button" class="btn btn-secondary"
                  data-confirm-cancel
                  data-reserve-id="<?php echo $resId; ?>"
                  data-book-title="<?php echo esc($book['title']); ?>">
                  Reserved — Cancel?
                </button>
              <?php elseif ($activeReservationCount >= $reserveLimit): ?>
                <button class="btn btn-secondary" disabled title="All 3 reservation slots are full">Reservation slots full</button>
              <?php else: ?>
                <form method="POST" style="display:contents;">
                  <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                  <button class="btn btn-secondary" type="submit" name="reserve_book"
                    onclick="return confirm('Reserve \'<?php echo esc(addslashes($book['title'])); ?>\'?\n\nYou\'ll be #<?php echo $queueSize + 1; ?> in queue. The librarian will create a borrow record when ready.');">
                    Reserve<?php echo $queueSize > 0 ? " (#" . ($queueSize + 1) . " in queue)" : " Book"; ?>
                  </button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </div>

        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php else: ?>
  <div class="empty-state">
    <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <h3 class="heading-md" style="margin-bottom:8px;">No books matched your search</h3>
    <p class="text-muted">Try adjusting your filters or clearing the search term.</p>
  </div>
<?php endif; ?>

<!-- ── Borrow Modal (.modal-overlay) ── -->
<div class="modal-overlay" id="borrowModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 class="modal-title">Borrow book</h3>
      <p class="modal-desc">Borrowing: <strong id="borrowBookTitle">—</strong>. Select your intended return date.</p>
    </div>
    <form method="POST" class="form-stack">
      <input type="hidden" name="book_id" id="borrowBookId">
      <div>
        <label class="form-label" for="borrowDueDate">Return date</label>
        <input class="field" type="date" name="due_date" id="borrowDueDate" required>
        <div class="form-hint">Pick a date between <?php echo $minDueDate; ?> and <?php echo $maxDueDate; ?>.</div>
      </div>
      <div class="modal-actions">
        <button class="btn btn-secondary" type="button" data-close-borrow>Cancel</button>
        <button class="btn btn-primary" type="submit" name="borrow_book">Confirm Borrow</button>
      </div>
    </form>
  </div>
</div>

<!-- ── Cancel Reservation Modal ── -->
<div class="modal-overlay" id="cancelResModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 class="modal-title">Cancel reservation</h3>
      <p class="modal-desc">Cancel your reservation for <strong id="cancelBookTitle">—</strong>? You will lose your queue position.</p>
    </div>
    <form method="POST" class="form-stack" id="cancelResForm">
      <input type="hidden" name="reservation_id" id="cancelResId">
      <div class="modal-actions">
        <button class="btn btn-secondary" type="button" data-close-cancel>Keep It</button>
        <button class="btn btn-danger" type="submit" name="cancel_reservation">Yes, Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('[data-open-borrow]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('borrowBookId').value          = btn.dataset.bookId;
    document.getElementById('borrowBookTitle').textContent  = btn.dataset.bookTitle;
    document.getElementById('borrowDueDate').min           = btn.dataset.minDate;
    document.getElementById('borrowDueDate').max           = btn.dataset.maxDate;
    document.getElementById('borrowDueDate').value         = '';
    openModal('borrowModal');
  });
});
document.querySelectorAll('[data-close-borrow]').forEach(b => b.addEventListener('click', () => closeModal('borrowModal')));

document.querySelectorAll('[data-confirm-cancel]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('cancelResId').value            = btn.dataset.reserveId;
    document.getElementById('cancelBookTitle').textContent  = btn.dataset.bookTitle;
    openModal('cancelResModal');
  });
});
document.querySelectorAll('[data-close-cancel]').forEach(b => b.addEventListener('click', () => closeModal('cancelResModal')));
</script>

<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
