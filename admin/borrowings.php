<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle='Borrowings';
if (isset($_GET['return'])) {
  $id=(int)$_GET['return'];
  $stmt=$conn->prepare("SELECT * FROM borrow_records WHERE id=? LIMIT 1");
  $stmt->bind_param('i',$id); $stmt->execute();
  $record=$stmt->get_result()->fetch_assoc();
  if ($record && $record['status']==='borrowed') {
    $today=date('Y-m-d');
    $fine=currentFine($record['due_date'],$today,null,$conn);
    $paymentStatus=$fine>0?'unpaid':'paid';
    $update=$conn->prepare("UPDATE borrow_records SET returned_at=?, fine_amount=?, payment_status=?, status='returned' WHERE id=?");
    $update->bind_param('sdsi',$today,$fine,$paymentStatus,$id); $update->execute();
    $bookUpdate=$conn->prepare("UPDATE books SET available_copies=available_copies+1 WHERE id=?");
    $bookUpdate->bind_param('i',$record['book_id']); $bookUpdate->execute();
    syncBookAvailability($conn,(int)$record['book_id']);
    redirect('/smart-library-system/admin/borrowings.php');
  }
}
if (isset($_GET['pay'])) {
  $id=(int)$_GET['pay'];
  $stmt=$conn->prepare("UPDATE borrow_records SET fine_paid=fine_amount, payment_status='paid' WHERE id=?");
  $stmt->bind_param('i',$id); $stmt->execute();
  redirect('/smart-library-system/admin/borrowings.php');
}
$borrowings=$conn->query("SELECT br.*, u.full_name, u.matric_no, b.title FROM borrow_records br JOIN users u ON br.user_id=u.id JOIN books b ON br.book_id=b.id ORDER BY br.id DESC");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="card-soft">
<div class="table-head"><h3>Borrowing and return records</h3><a class="btn btn-light" href="/smart-library-system/admin/reports.php">View Reports</a></div>
<div class="table-wrap">
<table>
<thead><tr><th>Student</th><th>Matric No</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Fine</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php while($row=$borrowings->fetch_assoc()): $displayStatus=borrowStatusLabel($row); ?>
<tr class="<?php echo $displayStatus==='overdue'?'row-overdue':''; ?>">
<td><?php echo esc($row['full_name']); ?></td>
<td><?php echo esc($row['matric_no']); ?></td>
<td><?php echo esc($row['title']); ?></td>
<td><?php echo esc($row['borrowed_at']); ?></td>
<td><?php echo esc($row['due_date']); ?></td>
<td><?php echo esc($row['returned_at'] ?: '-'); ?></td>
<td>₦<?php echo number_format((float)$row['fine_amount']); ?></td>
<td><span class="status <?php echo statusClass($row['payment_status']); ?>"><?php echo esc($row['payment_status']); ?></span></td>
<td><span class="status <?php echo statusClass($displayStatus); ?>"><?php echo esc($displayStatus); ?></span></td>
<td class="actions-inline"><?php if($row['status']==='borrowed'): ?><a class="link-btn" href="?return=<?php echo $row['id']; ?>">Mark Returned</a><?php endif; ?><?php if((float)$row['fine_amount']>(float)$row['fine_paid']): ?><a class="link-btn" href="?pay=<?php echo $row['id']; ?>">Mark Fine Paid</a><?php endif; ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
