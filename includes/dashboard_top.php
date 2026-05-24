<?php
require_once __DIR__ . '/init.php';
if (!isset($pageTitle) || trim($pageTitle) === '') {
    $pageTitle = isAdmin() ? 'Admin Dashboard' : 'Student Dashboard';
}
$fullName = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'User';
$roleLabel = isAdmin() ? 'Administrator' : 'Student';
$initials = userInitials($fullName);

// Fetch user profile image
$userId = $_SESSION['user_id'] ?? null;
$profileImage = 'default-user.png';
if ($userId) {
    $stmt = $conn->prepare("SELECT profile_image FROM users WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $profileImage = $row['profile_image'] ?? 'default-user.png';
    }
}

include __DIR__ . '/header.php';
?>
<div class="app-shell">
  <!-- Sidebar -->
  <aside class="app-sidebar">
    <div class="sidebar-brand">
      <img src="/smart-library-system/assets/images/logo.svg" alt="Smart Library" style="width:40px; height:40px;">
      <h2>Smart Library</h2>
    </div>
    
    <nav class="sidebar-nav">
      <div class="text-xs text-muted" style="margin-bottom:8px;padding-left:16px;">Navigation</div>
      
      <?php if (isAdmin()): ?>
        <a class="nav-item <?php echo activeNav('/admin/dashboard.php'); ?>" href="/smart-library-system/admin/dashboard.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
          Dashboard
        </a>
        <a class="nav-item <?php echo activeNav('/admin/books.php'); ?>" href="/smart-library-system/admin/books.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
          Books
        </a>
        <a class="nav-item <?php echo activeNav('/admin/categories.php'); ?>" href="/smart-library-system/admin/categories.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
          Categories
        </a>
        <a class="nav-item <?php echo activeNav('/admin/authors.php'); ?>" href="/smart-library-system/admin/authors.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Authors
        </a>
        <a class="nav-item <?php echo activeNav('/admin/users.php'); ?>" href="/smart-library-system/admin/users.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          Students
        </a>
        <a class="nav-item <?php echo activeNav('/admin/borrowings.php'); ?>" href="/smart-library-system/admin/borrowings.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          Borrowings
        </a>
        <a class="nav-item <?php echo activeNav('/admin/reservations.php'); ?>" href="/smart-library-system/admin/reservations.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          Reservations
        </a>
        <a class="nav-item <?php echo activeNav('/admin/reports.php'); ?>" href="/smart-library-system/admin/reports.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
          Reports
        </a>
        <a class="nav-item <?php echo activeNav('/admin/logs.php'); ?>" href="/smart-library-system/admin/logs.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          Activity Logs
        </a>
      <?php else: ?>
        <a class="nav-item <?php echo activeNav('/student/dashboard.php'); ?>" href="/smart-library-system/student/dashboard.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
          Dashboard
        </a>
        <a class="nav-item <?php echo activeNav('/student/catalog.php'); ?>" href="/smart-library-system/student/catalog.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
          Smart Catalog
        </a>
        <a class="nav-item <?php echo activeNav('/student/my_books.php'); ?>" href="/smart-library-system/student/my_books.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          My Books
        </a>
        <a class="nav-item <?php echo activeNav('/student/reservations.php'); ?>" href="/smart-library-system/student/reservations.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          Reservations
        </a>
        <a class="nav-item <?php echo activeNav('/student/profile.php'); ?>" href="/smart-library-system/student/profile.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Profile
        </a>
      <?php endif; ?>
    </nav>
    
    <div class="sidebar-footer">
      <a class="nav-item danger" href="/smart-library-system/logout.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Sign Out
      </a>
    </div>
  </aside>

  <!-- Main Content -->
  <div class="app-main">
    
    <!-- Top Header -->
    <header class="app-header">
      <div style="display:flex;align-items:center;gap:16px;">
        <button class="mobile-nav-toggle" aria-label="Open menu">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="header-search">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" placeholder="Search across workspace...">
        </div>
      </div>

      <div class="header-user">
        <div class="header-user-info" style="text-align:right;">
          <span class="header-user-name"><?php echo esc($fullName); ?></span>
          <span class="header-user-role"><?php echo esc($roleLabel); ?></span>
        </div>
        <img class="header-avatar" src="/smart-library-system/uploads/profiles/<?php echo esc($profileImage); ?>" alt="Profile">
      </div>
    </header>

    <!-- Page Content Container -->
    <main class="app-content">
      
      <!-- Shared Page Title Header -->
      <div class="page-header" data-animate style="margin-bottom:8px;">
        <h1 class="heading-lg"><?php echo esc($pageTitle); ?></h1>
        <?php if (isset($pageSubtitle)): ?>
          <p class="text-muted" style="max-width:800px;margin-top:8px;"><?php echo esc($pageSubtitle); ?></p>
        <?php endif; ?>
      </div>
