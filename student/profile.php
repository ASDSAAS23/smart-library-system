<?php
require_once __DIR__ . '/../includes/init.php';
requireStudent();
$userId    = (int) $_SESSION['user_id'];
$pageTitle = 'My Profile';
$flash     = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName   = trim($_POST['full_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $newPassword= $_POST['new_password'] ?? '';
    $existing   = $_POST['existing_profile'] ?? 'default-user.png';
    $photo      = uploadImage('profile_image', __DIR__ . '/../uploads/profiles', 'default-user.png');
    if ($photo === 'default-user.png') { $photo = $existing; }
    if ($newPassword !== '') {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET full_name=?, department=?, profile_image=?, password=? WHERE id=?");
        $stmt->bind_param('ssssi', $fullName, $department, $photo, $hash, $userId);
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, department=?, profile_image=? WHERE id=?");
        $stmt->bind_param('sssi', $fullName, $department, $photo, $userId);
    }
    $stmt->execute();
    $_SESSION['full_name'] = $fullName;
    $flash = ['type' => 'success', 'message' => 'Profile updated successfully.'];
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param('i', $userId); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
include __DIR__ . '/../includes/dashboard_top.php';
?>
<div class="grid-2 gap-24">

  <section class="card-soft center-card">
    <img class="profile-large" src="/smart-library-system/uploads/profiles/<?php echo esc($user['profile_image']); ?>" alt="">
    <h3><?php echo esc($user['full_name']); ?></h3>
    <p><?php echo esc($user['email']); ?></p>
    <p><?php echo esc($user['matric_no']); ?></p>
    <p><?php echo esc($user['department']); ?></p>
    <div style="margin-top:20px;">
      <a href="/smart-library-system/student/catalog.php" class="btn btn-primary" style="width:100%;">Browse Catalog</a>
    </div>
  </section>

  <section class="card-soft">
    <div class="section-head"><h3>Edit Profile</h3></div>
    <form method="post" enctype="multipart/form-data" class="form-stack">
      <input type="hidden" name="existing_profile" value="<?php echo esc($user['profile_image']); ?>">
      <div>
        <label class="form-label">Full Name</label>
        <input class="field" type="text" name="full_name" value="<?php echo esc($user['full_name']); ?>" required>
      </div>
      <div>
        <label class="form-label">Department</label>
        <input class="field" type="text" name="department" value="<?php echo esc($user['department']); ?>" required>
      </div>
      <div>
        <label class="form-label">New Password</label>
        <input class="field" type="password" name="new_password" placeholder="Leave blank to keep current password">
        <div class="form-hint">Only fill this in if you want to change your password.</div>
      </div>
      <div>
        <label class="form-label">Profile Image</label>
        <input class="field" type="file" name="profile_image" accept="image/*">
      </div>
      <button class="btn btn-primary btn-full" type="submit">Save Changes</button>
    </form>
  </section>

</div>
<?php include __DIR__ . '/../includes/dashboard_bottom.php'; ?>
