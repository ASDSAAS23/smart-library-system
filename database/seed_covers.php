<?php
/**
 * Seed script: Update existing books with generated cover images
 * and add 6 new books with covers.
 *
 * Run this once from the browser:  http://localhost/smart-library-system/database/seed_covers.php
 */

require_once __DIR__ . '/../php/db.php';

$messages = [];

// ── 1. Update cover images for existing books ───────────────────────────
$coverMap = [
    'Introduction to Database Systems'         => 'cover_database_systems.png',
    'Research Methods in Education'             => 'cover_research_methods.png',
    'Modern Web Development'                    => 'cover_web_development.png',
    'Computer Networking Essentials'            => 'cover_networking.png',
    'Leadership and Management in Practice'     => 'cover_leadership.png',
    'Statistics for Beginners'                  => 'cover_statistics.png',
    'Academic Writing and Research Projects'    => 'cover_academic_writing.png',
    'Electrical Engineering Principles'         => 'cover_electrical_engineering.png',
    'PHP and MySQL Web Projects'                => 'cover_php_mysql.png',
    'Software Engineering'                      => 'cover_software_engineering.png',
];

foreach ($coverMap as $title => $cover) {
    $stmt = $conn->prepare("UPDATE books SET cover_image = ? WHERE title = ? AND cover_image = 'default-book.jpg'");
    $stmt->bind_param('ss', $cover, $title);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $messages[] = "✅ Updated cover for: $title";
    } else {
        $messages[] = "⏭️  Skipped (already set or not found): $title";
    }
}

// ── 2. Add new authors (only if they don't already exist) ───────────────
$newAuthors = [
    ['Thomas H. Cormen',  'Co-author of the leading algorithms textbook'],
    ['Stuart Russell',     'AI researcher and author of the standard AI text'],
    ['James Stewart',      'Renowned calculus and mathematics author'],
    ['Dave Chaffey',       'Digital marketing and e-commerce expert'],
    ['William Stallings',  'Prolific author on networking, OS, and security topics'],
    ['Eric Matthes',       'Python educator and crash course author'],
];

foreach ($newAuthors as [$name, $bio]) {
    $check = $conn->prepare("SELECT id FROM authors WHERE name = ? LIMIT 1");
    $check->bind_param('s', $name);
    $check->execute();
    if (!$check->get_result()->fetch_assoc()) {
        $ins = $conn->prepare("INSERT INTO authors (name, bio) VALUES (?, ?)");
        $ins->bind_param('ss', $name, $bio);
        $ins->execute();
        $messages[] = "✅ Added author: $name";
    } else {
        $messages[] = "⏭️  Author exists: $name";
    }
}

// Helper – get author ID by name
function authorId(mysqli $conn, string $name): int {
    $s = $conn->prepare("SELECT id FROM authors WHERE name = ? LIMIT 1");
    $s->bind_param('s', $name);
    $s->execute();
    return (int)($s->get_result()->fetch_assoc()['id'] ?? 0);
}

// Helper – get category ID by name
function catId(mysqli $conn, string $name): int {
    $s = $conn->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
    $s->bind_param('s', $name);
    $s->execute();
    return (int)($s->get_result()->fetch_assoc()['id'] ?? 0);
}

// ── 3. Add new books (only if ISBN doesn't already exist) ───────────────
$newBooks = [
    [
        'title'       => 'Data Structures and Algorithms',
        'category'    => 'Computer Science',
        'author'      => 'Thomas H. Cormen',
        'isbn'        => '9780262033848',
        'shelf_code'  => 'CS-DSA-110',
        'year'        => 2022,
        'total'       => 4,
        'available'   => 4,
        'description' => 'The definitive guide to algorithms, complexity analysis, and efficient data organisation for computing students.',
        'cover'       => 'cover_data_structures.png',
    ],
    [
        'title'       => 'Artificial Intelligence: A Modern Approach',
        'category'    => 'Computer Science',
        'author'      => 'Stuart Russell',
        'isbn'        => '9780134610993',
        'shelf_code'  => 'CS-AI-220',
        'year'        => 2021,
        'total'       => 3,
        'available'   => 3,
        'description' => 'The standard reference for AI concepts including search, learning, reasoning, and neural networks.',
        'cover'       => 'cover_artificial_intelligence.png',
    ],
    [
        'title'       => 'Operating Systems: Design and Implementation',
        'category'    => 'Computer Science',
        'author'      => 'Andrew S. Tanenbaum',
        'isbn'        => '9780131429383',
        'shelf_code'  => 'CS-OS-150',
        'year'        => 2019,
        'total'       => 4,
        'available'   => 4,
        'description' => 'Explores process management, memory, file systems, and OS architecture with practical examples.',
        'cover'       => 'cover_operating_systems.png',
    ],
    [
        'title'       => 'Calculus: Early Transcendentals',
        'category'    => 'Mathematics',
        'author'      => 'James Stewart',
        'isbn'        => '9781285741550',
        'shelf_code'  => 'MTH-CAL-102',
        'year'        => 2020,
        'total'       => 5,
        'available'   => 5,
        'description' => 'Covers limits, derivatives, integrals, and series with real-world applications and clear explanations.',
        'cover'       => 'cover_calculus.png',
    ],
    [
        'title'       => 'Digital Marketing Strategies',
        'category'    => 'General Knowledge',
        'author'      => 'Dave Chaffey',
        'isbn'        => '9781292241579',
        'shelf_code'  => 'GK-DM-340',
        'year'        => 2022,
        'total'       => 3,
        'available'   => 3,
        'description' => 'Comprehensive guide to SEO, social media marketing, analytics, and online brand building.',
        'cover'       => 'cover_digital_marketing.png',
    ],
    [
        'title'       => 'Cybersecurity Fundamentals',
        'category'    => 'Computer Science',
        'author'      => 'William Stallings',
        'isbn'        => '9780134794105',
        'shelf_code'  => 'CS-SEC-260',
        'year'        => 2021,
        'total'       => 4,
        'available'   => 4,
        'description' => 'Covers cryptography, network security, access control, and modern threat landscapes.',
        'cover'       => 'cover_cybersecurity.png',
    ],
];

foreach ($newBooks as $b) {
    // Check if ISBN already exists
    $chk = $conn->prepare("SELECT id FROM books WHERE isbn = ? LIMIT 1");
    $chk->bind_param('s', $b['isbn']);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $messages[] = "⏭️  Book exists: {$b['title']}";
        continue;
    }

    $cid = catId($conn, $b['category']);
    $aid = authorId($conn, $b['author']);

    if ($cid === 0 || $aid === 0) {
        $messages[] = "❌ Missing category/author for: {$b['title']} (cat=$cid, author=$aid)";
        continue;
    }

    $stmt = $conn->prepare("INSERT INTO books (title, category_id, author_id, isbn, shelf_code, publication_year, total_copies, available_copies, description, cover_image, book_condition, availability_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'good', 'available')");
    $stmt->bind_param(
        'siissiisss',
        $b['title'], $cid, $aid, $b['isbn'], $b['shelf_code'],
        $b['year'], $b['total'], $b['available'], $b['description'], $b['cover']
    );
    $stmt->execute();
    $messages[] = "✅ Added book: {$b['title']}";
}

// ── Output ──────────────────────────────────────────────────────────────
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seed Covers – Smart Library</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; max-width: 720px; margin: 40px auto; background: #0f172a; color: #e2e8f0; padding: 20px; }
        h1 { color: #38bdf8; }
        .msg { padding: 8px 14px; margin: 6px 0; border-radius: 6px; background: #1e293b; }
        a { color: #38bdf8; }
    </style>
</head>
<body>
    <h1>📚 Seed Covers Complete</h1>
    <?php foreach ($messages as $m): ?>
        <div class="msg"><?php echo $m; ?></div>
    <?php endforeach; ?>
    <br>
    <a href="/smart-library-system/admin/books.php">← Go to Book Management</a>
</body>
</html>
