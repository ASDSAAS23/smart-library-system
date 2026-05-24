<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle='Activity Logs';
$logs=$conn->query("SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON l.actor_id=u.id ORDER BY l.id DESC LIMIT 200");
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="card-soft">
<div class="table-head"><h3>Recent activity log</h3><p class="muted">A chronological record of system actions.</p></div>
<div class="table-wrap"><table><thead><tr><th>Actor</th><th>Role</th><th>Action Type</th><th>Details</th><th>Time</th></tr></thead><tbody><?php while($row=$logs->fetch_assoc()): ?><tr><td><?php echo esc($row['full_name'] ?: 'System'); ?></td><td><?php echo esc($row['actor_role']); ?></td><td><?php echo esc($row['action_type']); ?></td><td><?php echo esc($row['details']); ?></td><td><?php echo esc($row['created_at']); ?></td></tr><?php endwhile; ?></tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
