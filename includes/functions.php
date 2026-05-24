<?php

if (!function_exists('esc')) {
    function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin()
    {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}

if (!function_exists('isStudent')) {
    function isStudent()
    {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'student';
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin()
    {
        if (!isLoggedIn()) {
            redirect('/smart-library-system/auth.php');
        }
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin()
    {
        requireLogin();
        if (!isAdmin()) {
            redirect('/smart-library-system/auth.php');
        }
    }
}

if (!function_exists('requireStudent')) {
    function requireStudent()
    {
        requireLogin();
        if (!isStudent()) {
            redirect('/smart-library-system/auth.php');
        }
    }
}

if (!function_exists('uploadImage')) {
    function uploadImage($field, $targetDir, $default = 'default-book.jpg')
    {
        if (!isset($_FILES[$field]) || empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return $default;
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $name = $_FILES[$field]['name'];
        $tmp = $_FILES[$field]['tmp_name'];
        $size = (int) $_FILES[$field]['size'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        // Accept any common image format
        $allowed = [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg',
            'tiff', 'tif', 'ico', 'avif', 'heic', 'heif', 'jfif'
        ];

        if (!in_array($ext, $allowed, true)) {
            return $default;
        }

        // 10 MB max
        if ($size > 10 * 1024 * 1024) {
            return $default;
        }

        // Secondary MIME-type check (skip for SVG since finfo may report text/xml)
        if ($ext !== 'svg') {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp);
            if (strpos($mime, 'image/') !== 0) {
                return $default;
            }
        }

        $newName = uniqid('img_', true) . '.' . $ext;
        $dest = rtrim($targetDir, '/') . '/' . $newName;

        if (move_uploaded_file($tmp, $dest)) {
            return $newName;
        }

        return $default;
    }
}

if (!function_exists('getSetting')) {
    function getSetting(mysqli $conn, $key, $default = null)
    {
        $stmt = $conn->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['setting_value'] ?? $default;
    }
}

if (!function_exists('currentFine')) {
    function currentFine($dueDate, $returnedAt = null, $rate = null, $conn = null)
    {
        if ($rate === null && $conn instanceof mysqli) {
            $rate = (float) getSetting($conn, 'fine_per_day', 100);
        }

        if ($rate === null) {
            $rate = 100;
        }

        $endDate = $returnedAt ? new DateTime($returnedAt) : new DateTime(date('Y-m-d'));
        $due = new DateTime($dueDate);

        if ($endDate <= $due) {
            return 0;
        }

        $days = (int) $due->diff($endDate)->format('%a');
        return $days * $rate;
    }
}

if (!function_exists('activeNav')) {
    function activeNav($needle)
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($uri, $needle) !== false ? 'active' : '';
    }
}

if (!function_exists('countActiveBorrows')) {
    function countActiveBorrows(mysqli $conn, $userId)
    {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM borrow_records WHERE user_id = ? AND status = 'borrowed'");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) ($row['total'] ?? 0);
    }
}

if (!function_exists('hasActiveBorrow')) {
    function hasActiveBorrow(mysqli $conn, $userId, $bookId)
    {
        $stmt = $conn->prepare("SELECT id FROM borrow_records WHERE user_id = ? AND book_id = ? AND status = 'borrowed' LIMIT 1");
        $stmt->bind_param('ii', $userId, $bookId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('hasActiveReservation')) {
    function hasActiveReservation(mysqli $conn, $userId, $bookId)
    {
        $stmt = $conn->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status = 'active' LIMIT 1");
        $stmt->bind_param('ii', $userId, $bookId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('countActiveReservations')) {
    function countActiveReservations(mysqli $conn, $userId)
    {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM reservations WHERE user_id = ? AND status = 'active'");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }
}

if (!function_exists('getReservationQueuePosition')) {
    // Returns 1-based queue position for this student on a given book, or 0 if not in queue
    function getReservationQueuePosition(mysqli $conn, $userId, $bookId)
    {
        $stmt = $conn->prepare("SELECT id FROM reservations WHERE book_id = ? AND status = 'active' ORDER BY id ASC");
        $stmt->bind_param('i', $bookId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $pos => $row) {
            if ((int)$row['id'] && $conn->query("SELECT user_id FROM reservations WHERE id = {$row['id']} LIMIT 1")->fetch_assoc()['user_id'] == $userId) {
                return $pos + 1;
            }
        }
        return 0;
    }
}

if (!function_exists('getBookQueueSize')) {
    function getBookQueueSize(mysqli $conn, $bookId)
    {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM reservations WHERE book_id = ? AND status = 'active'");
        $stmt->bind_param('i', $bookId);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }
}

if (!function_exists('logActivity')) {
    function logActivity(mysqli $conn, $actorId, $actorRole, $actionType, $details)
    {
        $stmt = $conn->prepare('INSERT INTO activity_logs (actor_id, actor_role, action_type, details) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $actorId, $actorRole, $actionType, $details);
        $stmt->execute();
    }
}

if (!function_exists('syncBookAvailability')) {
    function syncBookAvailability(mysqli $conn, $bookId)
    {
        $stmt = $conn->prepare('SELECT available_copies, book_condition FROM books WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $bookId);
        $stmt->execute();
        $book = $stmt->get_result()->fetch_assoc();

        if (!$book) {
            return;
        }

        $reservationStmt = $conn->prepare("SELECT COUNT(*) AS total FROM reservations WHERE book_id = ? AND status = 'active'");
        $reservationStmt->bind_param('i', $bookId);
        $reservationStmt->execute();
        $reservationCount = (int) ($reservationStmt->get_result()->fetch_assoc()['total'] ?? 0);

        $availability = 'available';
        if ($book['book_condition'] === 'lost') {
            $availability = 'unavailable';
        } elseif ((int) $book['available_copies'] <= 0) {
            $availability = 'unavailable';
        } elseif ($reservationCount > 0) {
            $availability = 'reserved';
        }

        $update = $conn->prepare('UPDATE books SET availability_status = ? WHERE id = ?');
        $update->bind_param('si', $availability, $bookId);
        $update->execute();
    }
}

if (!function_exists('searchKeywordMap')) {
    function searchKeywordMap()
    {
        return [
            'programming' => ['programming', 'web development', 'php', 'javascript', 'database', 'computer science'],
            'coding' => ['programming', 'php', 'javascript', 'html', 'computer science'],
            'research' => ['research', 'methodology', 'project', 'thesis', 'academic writing'],
            'networking' => ['networking', 'network', 'internet', 'routing', 'computer science'],
            'engineering' => ['engineering', 'mechanics', 'electrical', 'technical'],
            'leadership' => ['leadership', 'management', 'self development', 'general knowledge'],
            'statistics' => ['statistics', 'mathematics', 'quantitative'],
            'math' => ['statistics', 'mathematics', 'quantitative'],
            'library' => ['library', 'catalog', 'circulation', 'information management'],
        ];
    }
}

if (!function_exists('expandSearchTerms')) {
    function expandSearchTerms($search)
    {
        $search = trim(strtolower($search));
        if ($search === '') {
            return [];
        }

        $terms = [$search];
        $keywordMap = searchKeywordMap();

        foreach ($keywordMap as $needle => $related) {
            if (strpos($search, $needle) !== false) {
                $terms = array_merge($terms, $related);
            }
        }

        foreach (preg_split('/\s+/', $search) as $part) {
            if ($part !== '') {
                $terms[] = $part;
                if (isset($keywordMap[$part])) {
                    $terms = array_merge($terms, $keywordMap[$part]);
                }
            }
        }

        return array_values(array_unique(array_filter($terms)));
    }
}

if (!function_exists('buildBookSearch')) {
    function buildBookSearch($search, array &$params, string &$types)
    {
        $terms = expandSearchTerms($search);
        if (!$terms) {
            return '';
        }

        $fields = ['b.title', 'b.isbn', 'b.shelf_code', 'b.description', 'c.name', 'a.name'];
        $parts = [];

        foreach ($terms as $term) {
            $sub = [];
            foreach ($fields as $field) {
                $sub[] = $field . ' LIKE ?';
                $params[] = '%' . $term . '%';
                $types .= 's';
            }
            $parts[] = '(' . implode(' OR ', $sub) . ')';
        }

        return ' AND (' . implode(' OR ', $parts) . ')';
    }
}

if (!function_exists('recommendationCards')) {
    function recommendationCards(mysqli $conn, $userId, $limit = 4)
    {
        $books = [];

        $prefStmt = $conn->prepare("\n            SELECT b.category_id, COUNT(*) AS total\n            FROM borrow_records br\n            JOIN books b ON br.book_id = b.id\n            WHERE br.user_id = ?\n            GROUP BY b.category_id\n            ORDER BY total DESC\n            LIMIT 2\n        ");
        $prefStmt->bind_param('i', $userId);
        $prefStmt->execute();
        $prefResult = $prefStmt->get_result();

        $preferredCategoryIds = [];
        while ($row = $prefResult->fetch_assoc()) {
            $preferredCategoryIds[] = (int) $row['category_id'];
        }

        if ($preferredCategoryIds) {
            $placeholders = implode(',', array_fill(0, count($preferredCategoryIds), '?'));
            $types = str_repeat('i', count($preferredCategoryIds)) . 'i';
            $params = array_merge($preferredCategoryIds, [$userId]);
            $sql = "\n                SELECT b.*, c.name AS category_name, a.name AS author_name\n                FROM books b\n                JOIN categories c ON b.category_id = c.id\n                JOIN authors a ON b.author_id = a.id\n                WHERE b.category_id IN ($placeholders)\n                  AND b.available_copies > 0\n                  AND b.book_condition != 'lost'\n                  AND b.id NOT IN (\n                      SELECT book_id FROM borrow_records WHERE user_id = ? AND status = 'borrowed'\n                  )\n                ORDER BY b.available_copies DESC, b.id DESC\n                LIMIT " . (int) $limit;
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $books[$row['id']] = $row;
            }
        }

        if (count($books) < $limit) {
            $needed = $limit - count($books);
            $sql = "\n                SELECT b.*, c.name AS category_name, a.name AS author_name, COUNT(br.id) AS borrow_total\n                FROM books b\n                JOIN categories c ON b.category_id = c.id\n                JOIN authors a ON b.author_id = a.id\n                LEFT JOIN borrow_records br ON br.book_id = b.id\n                WHERE b.available_copies > 0\n                  AND b.book_condition != 'lost'\n                GROUP BY b.id\n                ORDER BY borrow_total DESC, b.available_copies DESC, b.id DESC\n                LIMIT " . (int) $needed;
            $result = $conn->query($sql);
            while ($row = $result->fetch_assoc()) {
                if (!isset($books[$row['id']])) {
                    $books[$row['id']] = $row;
                }
            }
        }

        return array_slice(array_values($books), 0, $limit);
    }
}

if (!function_exists('borrowStatusLabel')) {
    function borrowStatusLabel(array $row)
    {
        if (($row['status'] ?? '') === 'returned') {
            return 'returned';
        }

        $dueDate = $row['due_date'] ?? date('Y-m-d');
        return strtotime($dueDate) < strtotime(date('Y-m-d')) ? 'overdue' : 'borrowed';
    }
}

if (!function_exists('statusClass')) {
    function statusClass($status)
    {
        $status = strtolower((string) $status);
        switch ($status) {
            case 'available':
            case 'returned':
            case 'paid':
            case 'fulfilled':
            case 'good':
                return 'available';
            case 'reserved':
            case 'borrowed':
            case 'part-paid':
            case 'damaged':
                return 'borrowed';
            case 'overdue':
            case 'unavailable':
            case 'cancelled':
            case 'unpaid':
            case 'lost':
                return 'overdue';
            default:
                return 'muted';
        }
    }
}

if (!function_exists('outstandingFine')) {
    function outstandingFine(mysqli $conn, $userId)
    {
        $stmt = $conn->prepare('SELECT COALESCE(SUM(fine_amount - fine_paid), 0) AS balance FROM borrow_records WHERE user_id = ? AND fine_amount > fine_paid');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (float) ($row['balance'] ?? 0);
    }
}

if (!function_exists('userInitials')) {
    function userInitials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $initials = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }
        return $initials ?: 'SL';
    }
}

if (!function_exists('pageSummary')) {
    function pageSummary($title)
    {
        $map = [
            'Admin Dashboard' => 'Track circulation, reservations, fines, and key library activity from one control center.',
            'Student Dashboard' => 'See your current borrowings, reservations, fine balance, and tailored book suggestions.',
            'Book Management' => 'Maintain accurate cataloguing records with copy control, shelf references, and book condition tracking.',
            'Category Management' => 'Organise the catalog into academic subject areas for efficient discovery and reporting.',
            'Author Management' => 'Manage author records so catalog entries stay accurate, searchable, and professional.',
            'Student Records' => 'View registered students, their academic details, and the accounts attached to library use.',
            'Borrowings' => 'Monitor issue, return, overdue status, and fine settlement across the library circulation workflow.',
            'Reservation Queue' => 'Manage waitlists fairly and release titles to the next student in queue when copies return.',
            'Reports and Analytics' => 'Review overdue trends, fine exposure, top circulation titles, and reservation pressure.',
            'Activity Logs' => 'Audit important actions performed by administrators and students inside the system.',
            'Smart Catalog' => 'Use filters and natural-language search to discover books faster and borrow available copies.',
            'My Books' => 'Review your current loans, borrowing history, due dates, and fine status in one place.',
            'My Reservations' => 'Track all active and released reservations without visiting the circulation desk.',
            'My Profile' => 'Keep your student record current with updated identity details and profile image.',
            'Smart Library System' => 'Explore the public-facing discovery layer, featured titles, and core features of the automated library platform.',
        ];

        return $map[$title] ?? 'A secure workspace for managing the Smart Library System.';
    }
}
