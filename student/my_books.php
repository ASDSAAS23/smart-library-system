<?php
require_once __DIR__ . '/../includes/init.php';
requireStudent();
$userId=(int)$_SESSION['user_id'];
$pageTitle='My Books';
$books=$conn->query("SELECT br.*, b.title, a.name AS author_name FROM borrow_records br JOIN books b ON br.book_id=b.id JOIN authors a ON b.author_id=a.id WHERE br.user_id={$userId} ORDER BY br.id DESC");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="card-soft">
<div class="table-head"><h3>Borrowing history</h3><a class="btn btn-light" href="/smart-library-system/student/catalog.php">Borrow Another Book</a></div>
<div class="table-wrap">
<table>
<thead><tr><th>Book</th><th>Author</th><th>Borrowed</th><th>Due Date</th><th>Returned</th><th>Fine</th><th>Payment</th><th>Status</th></tr></thead>
<tbody>
<?php while($row=$books->fetch_assoc()): $displayStatus=borrowStatusLabel($row); ?>
<tr class="<?php echo $displayStatus==='overdue'?'row-overdue':''; ?>">
<td><?php echo esc($row['title']); ?></td>
<td><?php echo esc($row['author_name']); ?></td>
<td><?php echo esc($row['borrowed_at']); ?></td>
<td><?php echo esc($row['due_date']); ?></td>
<td><?php echo esc($row['returned_at'] ?: '-'); ?></td>
<td>₦<?php echo number_format((float)$row['fine_amount']); ?></td>
<td><span class="status <?php echo statusClass($row['payment_status']); ?>"><?php echo esc($row['payment_status']); ?></span></td>
<td><span class="status <?php echo statusClass($displayStatus); ?>"><?php echo esc($displayStatus); ?></span></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
