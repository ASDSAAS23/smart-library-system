<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Manage catalog totals, live circulation, overdue fines, and reservations effectively from this control center.';

$totals = [
    'books' => (int) ($conn->query('SELECT COUNT(*) AS total FROM books')->fetch_assoc()['total'] ?? 0),
    'students' => (int) ($conn->query("SELECT COUNT(*) AS total FROM users WHERE role='student'")->fetch_assoc()['total'] ?? 0),
    'borrowed' => (int) ($conn->query("SELECT COUNT(*) AS total FROM borrow_records WHERE status='borrowed'")->fetch_assoc()['total'] ?? 0),
    'reservations' => (int) ($conn->query("SELECT COUNT(*) AS total FROM reservations WHERE status='active'")->fetch_assoc()['total'] ?? 0),
];
$outstanding = (float) ($conn->query("SELECT COALESCE(SUM(fine_amount - fine_paid), 0) AS total FROM borrow_records WHERE fine_amount > fine_paid")->fetch_assoc()['total'] ?? 0);

$recentBorrowings = $conn->query("\n    SELECT br.id, br.borrowed_at, br.due_date, br.status, u.full_name, b.title\n    FROM borrow_records br\n    JOIN users u ON br.user_id = u.id\n    JOIN books b ON br.book_id = b.id\n    ORDER BY br.id DESC\n    LIMIT 5\n");

$topBooks = $conn->query("\n    SELECT b.title, COUNT(br.id) AS borrow_total\n    FROM books b\n    LEFT JOIN borrow_records br ON br.book_id = b.id\n    GROUP BY b.id\n    ORDER BY borrow_total DESC, b.title ASC\n    LIMIT 5\n");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<section class="stats-grid">
    <div class="stat-card"><div class="stat-card__label">Books</div><div class="stat-card__value"><?php echo $totals['books']; ?></div><div class="stat-card__hint">Catalogued titles</div></div>
    <div class="stat-card"><div class="stat-card__label">Students</div><div class="stat-card__value"><?php echo $totals['students']; ?></div><div class="stat-card__hint">Registered borrowers</div></div>
    <div class="stat-card"><div class="stat-card__label">Active Loans</div><div class="stat-card__value"><?php echo $totals['borrowed']; ?></div><div class="stat-card__hint">Books still in circulation</div></div>
    <div class="stat-card"><div class="stat-card__label">Reservations</div><div class="stat-card__value"><?php echo $totals['reservations']; ?></div><div class="stat-card__hint">Waitlist currently open</div></div>
</section>

<section class="grid-2">
    <div class="section-card">
        <div class="section-head"><div><h3>Recent circulation</h3><p>The latest borrowing records across the system.</p></div><a href="/smart-library-system/admin/borrowings.php" class="btn btn-soft">Open Borrowings</a></div>
        <div class="list-stack">
            <?php while ($row = $recentBorrowings->fetch_assoc()): ?>
                <?php $displayStatus = borrowStatusLabel($row); ?>
                <div class="list-item">
                    <div>
                        <div class="list-item__title"><?php echo esc($row['title']); ?></div>
                        <div class="list-item__meta"><?php echo esc($row['full_name']); ?> • Borrowed <?php echo esc($row['borrowed_at']); ?></div>
                    </div>
                    <div class="list-item__side">
                        <span class="badge <?php echo statusClass($displayStatus); ?>"><?php echo esc($displayStatus); ?></span>
                        <div class="list-item__meta" style="margin-top:8px;">Due <?php echo esc($row['due_date']); ?></div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head"><div><h3>Operational overview</h3><p>Key metrics for library administration.</p></div></div>
        <div class="list-stack">
            <div class="list-item"><div><div class="list-item__title">Outstanding fine balance</div><div class="list-item__meta">Total unpaid and part-paid overdue fines in the system.</div></div><div class="list-item__side"><strong>₦<?php echo number_format($outstanding, 2); ?></strong></div></div>
            <?php while ($row = $topBooks->fetch_assoc()): ?>
                <div class="list-item"><div><div class="list-item__title"><?php echo esc($row['title']); ?></div><div class="list-item__meta">Borrow trend across the library</div></div><div class="list-item__side"><strong><?php echo (int) $row['borrow_total']; ?> loans</strong></div></div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<section class="quick-grid" style="margin-top:24px;">
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
    </div><h4>Manage Books</h4><p>Add titles, upload covers, edit copies, assign shelf codes, and update book condition.</p><a href="/smart-library-system/admin/books.php" class="btn btn-primary">Open Books</a></article>
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
    </div><h4>Categories and Authors</h4><p>Keep subject structure and author records accurate for efficient catalog discovery.</p><a href="/smart-library-system/admin/categories.php" class="btn btn-secondary">Open Categories</a></article>
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 2.1l4 4-4 4"/><path d="M3 12.2v-2a4 4 0 0 1 4-4h12.8M7 21.9l-4-4 4-4"/><path d="M21 11.8v2a4 4 0 0 1-4 4H4.2"/></svg>
    </div><h4>Borrowings</h4><p>Process returns, overdue items, and fine settlement from one workflow.</p><a href="/smart-library-system/admin/borrowings.php" class="btn btn-secondary">Open Borrowings</a></article>
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    </div><h4>Reports</h4><p>Review active reservations, fine exposure, and circulation trends for defense and reporting.</p><a href="/smart-library-system/admin/reports.php" class="btn btn-secondary">Open Reports</a></article>
</section>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
