<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Smart Library System';

$search = trim($_GET['search'] ?? '');
$params = [];
$types = '';
$where = ' WHERE b.book_condition != ? ';
$params[] = 'lost';
$types .= 's';
$where .= buildBookSearch($search, $params, $types);

$sql = "
    SELECT b.*, c.name AS category_name, a.name AS author_name
    FROM books b
    JOIN categories c ON b.category_id = c.id
    JOIN authors a ON b.author_id = a.id
    $where
    ORDER BY b.id DESC
    LIMIT 6
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$books = $stmt->get_result();

$totalBooks = (int) ($conn->query('SELECT COUNT(*) AS total FROM books')->fetch_assoc()['total'] ?? 0);
$totalStudents = (int) ($conn->query("SELECT COUNT(*) AS total FROM users WHERE role='student'")->fetch_assoc()['total'] ?? 0);
$totalBorrowed = (int) ($conn->query("SELECT COUNT(*) AS total FROM borrow_records WHERE status='borrowed'")->fetch_assoc()['total'] ?? 0);
$fineRate = (float) getSetting($conn, 'fine_per_day', 100);

$dashboardUrl = '/smart-library-system/auth.php';
if (isLoggedIn()) {
    if (isAdmin()) {
        $dashboardUrl = '/smart-library-system/admin/dashboard.php';
    } elseif (isStudent()) {
        $dashboardUrl = '/smart-library-system/student/dashboard.php';
    }
}

include __DIR__ . '/includes/header.php';
?>
<!-- Public Navigation -->
<nav class="landing-nav" data-animate>
    <div class="container" style="display:flex; justify-content:space-between; align-items:center;">
        <div class="sidebar-brand" style="border:none; padding:0; height:auto;">
            <img src="/smart-library-system/assets/images/logo.svg" alt="Smart Library" style="width:40px; height:40px;">
            <h2>Smart Library</h2>
        </div>
        <div style="display:flex; gap:12px;">
            <a href="/smart-library-system/auth.php?mode=login" class="btn btn-secondary">Sign In</a>
            <a href="/smart-library-system/auth.php?mode=register" class="btn btn-primary">Create Account</a>
        </div>
    </div>
</nav>

<!-- Landing Hero -->
<section class="landing-hero" data-animate>
    <div class="container">
        <div class="hero-badge">Next-Generation Platform</div>
        <h1 class="hero-title">Empowering knowledge discovery <br> with automated workflows.</h1>
        <p class="hero-desc">The Smart Library System provides an intuitive portal for students to discover books, while equipping librarians with powerful tools to manage cataloging.</p>
        
        <div style="display:flex; justify-content:center; gap:16px; margin-top:32px;">
            <a href="<?php echo esc($dashboardUrl); ?>" class="btn btn-primary" style="padding:14px 32px; font-size:16px; border-radius:12px;">Enter the System</a>
            <a href="#catalog" class="btn btn-secondary" style="padding:14px 32px; font-size:16px; border-radius:12px;">Browse Featured</a>
        </div>
    </div>
</section>

<!-- Live Stats Grid -->
<section class="container" style="margin-bottom:80px;" data-animate>
    <div class="bento-grid">
        <div class="bento-card col-span-3">
            <div class="stat-box">
                <div class="stat-icon primary">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalBooks); ?></h3>
                    <p>Catalogued Titles</p>
                </div>
            </div>
        </div>
        <div class="bento-card col-span-3">
            <div class="stat-box">
                <div class="stat-icon success">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalStudents); ?></h3>
                    <p>Registered Students</p>
                </div>
            </div>
        </div>
        <div class="bento-card col-span-3">
            <div class="stat-box">
                <div class="stat-icon warning">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($totalBorrowed); ?></h3>
                    <p>Active Loans</p>
                </div>
            </div>
        </div>
        <div class="bento-card col-span-3">
            <div class="stat-box">
                <div class="stat-icon" style="background:var(--danger-soft); color:var(--danger);">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <div class="stat-info">
                    <h3>₦<?php echo number_format($fineRate); ?></h3>
                    <p>Daily Overdue Fine</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Smart Catalog Showcase -->
<section id="catalog" class="container" style="margin-bottom:80px;" data-animate>
    <div style="text-align:center; margin-bottom:40px;">
        <h2 class="heading-lg">Discover the Collection</h2>
        <p class="text-muted" style="max-width:600px; margin:8px auto 0;">Search our extensive library catalog. Login to reserve or borrow books instantly.</p>
    </div>

    <form method="GET" style="max-width:600px; margin:0 auto 40px; display:flex; gap:12px;">
        <input class="form-input" style="border-radius:var(--radius-full); padding-left:24px;" type="text" name="search" placeholder="Search by title, author, or category..." value="<?php echo esc($search); ?>">
        <button class="btn btn-primary" style="border-radius:var(--radius-full); padding:0 32px;" type="submit">Search</button>
    </form>

    <?php if ($books->num_rows > 0): ?>
        <div class="catalog-grid">
            <?php while ($book = $books->fetch_assoc()): ?>
                <article class="catalog-card">
                    <div class="catalog-cover">
                        <img src="/smart-library-system/uploads/books/<?php echo esc($book['cover_image']); ?>" alt="<?php echo esc($book['title']); ?>">
                    </div>
                    <div class="catalog-body">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <span class="badge <?php echo ((int) $book['available_copies'] > 0) ? 'available' : 'overdue'; ?>">
                                <?php echo ((int) $book['available_copies'] > 0) ? 'Available' : 'Unavailable'; ?>
                            </span>
                            <span class="badge muted"><?php echo esc($book['category_name']); ?></span>
                        </div>
                        <div style="margin-top:8px;">
                            <h3 class="catalog-title"><?php echo esc($book['title']); ?></h3>
                            <div class="catalog-author">By <?php echo esc($book['author_name']); ?></div>
                        </div>
                        <div class="catalog-footer">
                            <div style="display:flex; flex-direction:column;">
                                <span class="text-xs text-muted">Copies</span>
                                <span style="font-weight:700;"><?php echo (int) $book['available_copies']; ?> / <?php echo (int) $book['total_copies']; ?></span>
                            </div>
                            <a href="/smart-library-system/auth.php" class="btn btn-soft" style="padding:6px 16px;">Borrow</a>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <h3 class="heading-md" style="margin-bottom:8px;">No books found</h3>
            <p class="text-muted">Try adjusting your search terms or browse our categories.</p>
        </div>
    <?php endif; ?>
</section>

<footer style="text-align:center; padding:40px 20px; border-top:1px solid var(--border); color:var(--text-muted); font-size:14px;">
    <p style="font-weight:600;">SMLS designed by YK</p>
</footer>

<?php include __DIR__ . '/includes/footer.php'; ?>
