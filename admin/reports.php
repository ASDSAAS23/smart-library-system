<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle='Reports and Analytics';
$topBorrowed=$conn->query("SELECT b.title, c.name AS category_name, COUNT(br.id) AS total FROM borrow_records br JOIN books b ON br.book_id=b.id JOIN categories c ON b.category_id=c.id GROUP BY b.id ORDER BY total DESC, b.title ASC LIMIT 8");
$overdue=$conn->query("SELECT u.full_name, u.matric_no, b.title, br.borrowed_at, br.due_date FROM borrow_records br JOIN users u ON br.user_id=u.id JOIN books b ON br.book_id=b.id WHERE br.status='borrowed' AND br.due_date < CURDATE() ORDER BY br.due_date ASC");
$fines=$conn->query("SELECT u.full_name, u.matric_no, COALESCE(SUM(br.fine_amount),0) AS total_fine, COALESCE(SUM(br.fine_paid),0) AS paid_fine, COALESCE(SUM(br.fine_amount-br.fine_paid),0) AS outstanding FROM users u LEFT JOIN borrow_records br ON br.user_id=u.id WHERE u.role='student' GROUP BY u.id HAVING total_fine > 0 OR outstanding > 0 ORDER BY outstanding DESC");
$reservations=$conn->query("SELECT b.title, COUNT(r.id) AS queue_size FROM reservations r JOIN books b ON r.book_id=b.id WHERE r.status='active' GROUP BY b.id ORDER BY queue_size DESC");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="grid-2 gap-24">
<section class="card-soft">
<div class="table-head"><h3>Most borrowed books</h3></div>
<div class="summary-list"><?php while($row=$topBorrowed->fetch_assoc()): ?><div class="summary-item"><div><strong><?php echo esc($row['title']); ?></strong><p class="muted"><?php echo esc($row['category_name']); ?></p></div><span class="summary-pill"><?php echo (int)$row['total']; ?> borrows</span></div><?php endwhile; ?></div>
</section>
<section class="card-soft">
<div class="table-head"><h3>Reservation pressure</h3></div>
<div class="summary-list"><?php if($reservations->num_rows>0): while($row=$reservations->fetch_assoc()): ?><div class="summary-item"><div><strong><?php echo esc($row['title']); ?></strong><p class="muted">Waiting list size</p></div><span class="summary-pill"><?php echo (int)$row['queue_size']; ?></span></div><?php endwhile; else: ?><p class="muted">There are no active reservations right now.</p><?php endif; ?></div>
</section>
</div>
<div class="card-soft mt-24">
<div class="table-head"><h3>Overdue records</h3></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Matric No</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Current Fine</th></tr></thead><tbody><?php while($row=$overdue->fetch_assoc()): ?><tr class="row-overdue"><td><?php echo esc($row['full_name']); ?></td><td><?php echo esc($row['matric_no']); ?></td><td><?php echo esc($row['title']); ?></td><td><?php echo esc($row['borrowed_at']); ?></td><td><?php echo esc($row['due_date']); ?></td><td>₦<?php echo number_format(currentFine($row['due_date'],null,null,$conn)); ?></td></tr><?php endwhile; ?></tbody></table></div>
</div>
<div class="card-soft mt-24">
<div class="table-head"><h3>Fine summary by student</h3></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Matric No</th><th>Total Fine</th><th>Paid</th><th>Outstanding</th></tr></thead><tbody><?php while($row=$fines->fetch_assoc()): ?><tr><td><?php echo esc($row['full_name']); ?></td><td><?php echo esc($row['matric_no']); ?></td><td>₦<?php echo number_format((float)$row['total_fine']); ?></td><td>₦<?php echo number_format((float)$row['paid_fine']); ?></td><td>₦<?php echo number_format((float)$row['outstanding']); ?></td></tr><?php endwhile; ?></tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
