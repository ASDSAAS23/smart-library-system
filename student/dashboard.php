<?php
require_once __DIR__ . '/../includes/init.php';
requireStudent();

$userId = (int) $_SESSION['user_id'];
$pageTitle = 'Student Dashboard';
$pageSubtitle = 'Manage your current loans, view due dates, track reservations, and check your fine balance.';

$activeLoans = countActiveBorrows($conn, $userId);
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM reservations WHERE user_id = ? AND status = 'active'");
$stmt->bind_param('i', $userId);
$stmt->execute();
$activeReservations = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
$fineBalance = outstandingFine($conn, $userId);

$dueSoon = [];
$stmt = $conn->prepare("\n    SELECT br.due_date, b.title, a.name AS author_name\n    FROM borrow_records br\n    JOIN books b ON br.book_id = b.id\n    LEFT JOIN authors a ON b.author_id = a.id\n    WHERE br.user_id = ? AND br.status = 'borrowed'\n    ORDER BY br.due_date ASC\n    LIMIT 5\n");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $dueSoon[] = $row;
}

$recommendedBooks = recommendationCards($conn, $userId, 4);
include __DIR__ . '/../includes/dashboard_top.php';
?>
<section class="stats-grid">
    <div class="stat-card"><div class="stat-card__label">Active Loans</div><div class="stat-card__value"><?php echo $activeLoans; ?></div><div class="stat-card__hint">Books currently with you</div></div>
    <div class="stat-card"><div class="stat-card__label">Reservations</div><div class="stat-card__value"><?php echo $activeReservations; ?></div><div class="stat-card__hint">Titles waiting in queue</div></div>
    <div class="stat-card"><div class="stat-card__label">Fine Balance</div><div class="stat-card__value">₦<?php echo number_format($fineBalance, 2); ?></div><div class="stat-card__hint">Outstanding overdue amount</div></div>
    <div class="stat-card"><div class="stat-card__label">Smart Catalog</div><div class="stat-card__value">Ready</div><div class="stat-card__hint">Borrow with chosen date</div></div>
</section>

<section class="quick-grid" style="margin-bottom:24px;">
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
    </div><h4>Smart Catalog</h4><p>Search naturally, filter results, and borrow available titles with a selected return date.</p><a class="btn btn-primary" href="/smart-library-system/student/catalog.php">Open Catalog</a></article>
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
    </div><h4>My Books</h4><p>Track due dates, overdue items, and your full borrowing history.</p><a class="btn btn-secondary" href="/smart-library-system/student/my_books.php">View My Books</a></article>
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    </div><h4>Reservations</h4><p>Monitor the books you are waiting for and cancel active reservations when needed.</p><a class="btn btn-secondary" href="/smart-library-system/student/reservations.php">Open Reservations</a></article>
    <article class="quick-card"><div class="quick-card__icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    </div><h4>Profile</h4><p>Update your name, department, password, and profile image from one place.</p><a class="btn btn-secondary" href="/smart-library-system/student/profile.php">Manage Profile</a></article>
</section>

<section class="grid-2">
    <div class="section-card">
        <div class="section-head"><div><h3>Due soon</h3><p>These are the books that need attention first.</p></div></div>
        <?php if ($dueSoon): ?>
            <div class="list-stack">
                <?php foreach ($dueSoon as $item): ?>
                    <?php $isOverdue = strtotime($item['due_date']) < strtotime(date('Y-m-d')); ?>
                    <div class="list-item">
                        <div>
                            <div class="list-item__title"><?php echo esc($item['title']); ?></div>
                            <div class="list-item__meta"><?php echo esc($item['author_name'] ?: 'Unknown Author'); ?></div>
                        </div>
                        <div class="list-item__side">
                            <span class="badge <?php echo $isOverdue ? 'overdue' : 'warning'; ?>"><?php echo $isOverdue ? 'Overdue' : 'Due Soon'; ?></span>
                            <div class="list-item__meta" style="margin-top:8px;"><?php echo esc(date('D, d M Y', strtotime($item['due_date']))); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">Nothing is due soon. Your current borrowing schedule looks clean.</div>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <div class="section-head"><div><h3>Account Activity & Guidelines</h3><p>Important information regarding your library account.</p></div></div>
        <div class="list-stack">
            <div class="list-item"><div><div class="list-item__title">Timely Returns</div><div class="list-item__meta">Please ensure all borrowed books are returned by their respective due dates to avoid accumulating fines.</div></div></div>
            <div class="list-item"><div><div class="list-item__title">Loan Visibility</div><div class="list-item__meta">Your active loans, due dates, and outstanding fine balances are always tracked on this dashboard.</div></div></div>
            <div class="list-item"><div><div class="list-item__title">Smart Recommendations</div><div class="list-item__meta">Explore newly available titles tailored to the categories you borrow from the most.</div></div></div>
        </div>
    </div>
</section>

<section class="section-card" style="margin-top:24px;">
    <div class="section-head">
        <div><h3>Recommended for you</h3><p>Available titles surfaced from your borrowing pattern and popular library usage.</p></div>
        <a href="/smart-library-system/student/catalog.php" class="btn btn-soft">See full catalog</a>
    </div>

    <?php if ($recommendedBooks): ?>
        <div class="catalog-grid">
            <?php foreach ($recommendedBooks as $book): ?>
                <article class="book-card">
                    <div class="book-card__cover"><img src="/smart-library-system/uploads/books/<?php echo esc($book['cover_image']); ?>" alt="<?php echo esc($book['title']); ?>"></div>
                    <div class="book-card__body">
                        <div class="book-card__meta"><span class="badge available">Available</span><span class="badge muted"><?php echo esc($book['category_name']); ?></span></div>
                        <div><h3><?php echo esc($book['title']); ?></h3><div class="book-card__author">By <?php echo esc($book['author_name']); ?></div></div>
                        <a href="/smart-library-system/student/catalog.php" class="btn btn-primary">Borrow from Catalog</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">No recommendations available yet.</div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
