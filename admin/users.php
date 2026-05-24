<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Student Records';
$users=$conn->query("SELECT u.*, (SELECT COUNT(*) FROM borrow_records br WHERE br.user_id=u.id AND br.status='borrowed') AS active_borrows, (SELECT COUNT(*) FROM reservations r WHERE r.user_id=u.id AND r.status='active') AS active_reservations, (SELECT COALESCE(SUM(fine_amount - fine_paid),0) FROM borrow_records br WHERE br.user_id=u.id AND br.fine_amount > br.fine_paid) AS outstanding_fine FROM users u WHERE u.role='student' ORDER BY u.id DESC");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="card-soft">
<div class="table-head"><h3>Registered Students</h3></div>
<div class="table-wrap">
<table>
<thead><tr><th>Photo</th><th>Student</th><th>Department</th><th>Active Books</th><th>Reservations</th><th>Outstanding Fine</th></tr></thead>
<tbody>
<?php while($user=$users->fetch_assoc()): ?>
<tr>
<td><img class="table-image round" src="/smart-library-system/uploads/profiles/<?php echo esc($user['profile_image']); ?>" alt=""></td>
<td><strong><?php echo esc($user['full_name']); ?></strong><br><small><?php echo esc($user['email']); ?></small><br><small><?php echo esc($user['matric_no']); ?></small></td>
<td><?php echo esc($user['department']); ?></td>
<td><?php echo (int)$user['active_borrows']; ?></td>
<td><?php echo (int)$user['active_reservations']; ?></td>
<td>₦<?php echo number_format((float)$user['outstanding_fine']); ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
