<?php
require_once __DIR__ . '/includes/init.php';

// If logged in, redirect away
if (isLoggedIn()) {
    if (isAdmin()) redirect('/smart-library-system/admin/dashboard.php');
    else redirect('/smart-library-system/student/dashboard.php');
}

$error = ''; $success = ''; $mode = $_GET['mode'] ?? 'login';

// Form processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            if ($user['role'] === 'admin') redirect('/smart-library-system/admin/dashboard.php');
            else redirect('/smart-library-system/student/dashboard.php');
        } else {
            $error = 'Invalid email or password.';
            $mode = 'login';
        }
    } elseif ($action === 'register') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $matricNo = trim($_POST['matric_no'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($password !== ($_POST['confirm_password'] ?? '')) {
            $error = 'Passwords do not match.';
            $mode = 'register';
        } else {
            $check = $conn->prepare('SELECT id FROM users WHERE email = ? OR matric_no = ? LIMIT 1');
            $check->bind_param('ss', $email, $matricNo);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $error = 'Email or matric number already exists.';
                $mode = 'register';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name,email,matric_no,department,password,role,profile_image) VALUES (?,?,?,?,?,'student','default-user.png')");
                $stmt->bind_param('sssss', $fullName, $email, $matricNo, $department, $hash);
                if ($stmt->execute()) {
                    $success = 'Account created! You can now sign in.';
                    $mode = 'login';
                } else {
                    $error = 'Registration failed.';
                    $mode = 'register';
                }
            }
        }
    }
}

$pageTitle = 'Authentication – Smart Library';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-split">
  <!-- Left Side (Hero) -->
  <div class="auth-left">
    <div style="margin-bottom: auto;">
      <a href="/smart-library-system/index.php" style="display:flex; align-items:center; gap:12px; color:white; font-weight:700;">
        <div style="width:40px; height:40px; background:rgba(255,255,255,0.2); border-radius:10px; display:grid; place-items:center; font-size:16px; backdrop-filter:blur(8px);">SL</div>
        Smart Library
      </a>
    </div>
    <div>
      <h1 class="heading-xl" style="color:white; margin-bottom:20px;">Knowledge <br> at your fingertips.</h1>
      <p style="font-size:18px; color:rgba(255,255,255,0.85); line-height:1.6; max-width:440px;">
        Join thousands of students discovering, borrowing, and reading the best academic materials in our modernized library platform.
      </p>
    </div>
    <div style="margin-top: auto; color:rgba(255,255,255,0.6); font-size:14px;">
      &copy; <?php echo date('Y'); ?> Smart Library System.
    </div>
  </div>

  <!-- Right Side (Form) -->
  <div class="auth-right">
    <div style="max-width:400px; width:100%; margin:0 auto;">
      <h2 class="heading-lg" style="margin-bottom:8px;">Welcome</h2>
      <p class="text-muted" style="margin-bottom:32px;">Please enter your details to continue.</p>

      <!-- Custom Animated Tabs -->
      <div style="display:flex; background:var(--surface-hover); border-radius:var(--radius-md); padding:4px; margin-bottom:24px; position:relative;">
          <div id="auth-tab-slider" style="position:absolute; top:4px; bottom:4px; width:calc(50% - 4px); background:var(--surface); border-radius:calc(var(--radius-md) - 4px); box-shadow:var(--shadow-sm); transition:transform var(--transition-bounce);"></div>
          <button type="button" id="tab-login" style="flex:1; padding:10px; border:none; background:none; cursor:pointer; font-weight:600; z-index:1; color:var(--text-main); font-size:14px;" onclick="switchAuth('login')">Sign In</button>
          <button type="button" id="tab-register" style="flex:1; padding:10px; border:none; background:none; cursor:pointer; font-weight:600; z-index:1; color:var(--text-muted); font-size:14px;" onclick="switchAuth('register')">Sign Up</button>
      </div>

      <?php if ($error): ?>
        <div style="background:var(--danger-soft); color:var(--danger); padding:14px 16px; border-radius:var(--radius-md); margin-bottom:24px; font-size:14px; font-weight:500; display:flex; gap:10px; align-items:center;">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <?php echo esc($error); ?>
        </div>
      <?php endif; ?>
      
      <?php if ($success): ?>
        <div style="background:var(--success-soft); color:var(--success); padding:14px 16px; border-radius:var(--radius-md); margin-bottom:24px; font-size:14px; font-weight:500; display:flex; gap:10px; align-items:center;">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          <?php echo esc($success); ?>
        </div>
      <?php endif; ?>

      <!-- Slider Container -->
      <div style="position:relative; overflow:hidden; min-height:300px;" id="auth-slider">
         <!-- Login Slide -->
         <div id="slide-login" style="position:absolute; top:0; left:0; width:100%; transition:transform var(--transition-bounce), opacity var(--transition-fast);">
             <form method="POST">
                 <input type="hidden" name="action" value="login">
                 <div class="form-group">
                     <label class="form-label">Email address</label>
                     <input type="email" name="email" class="form-input" required placeholder="name@student.edu">
                 </div>
                 <div class="form-group">
                     <label class="form-label">Password</label>
                     <input type="password" name="password" class="form-input" required placeholder="••••••••">
                 </div>
                 <button class="btn btn-primary" style="width:100%; padding:14px; margin-top:12px; font-size:15px;" type="submit">Login</button>
             </form>
         </div>

         <!-- Register Slide -->
         <div id="slide-register" style="position:absolute; top:0; left:0; width:100%; transform:translateX(100%); opacity:0; transition:transform var(--transition-bounce), opacity var(--transition-fast);">
             <form method="POST">
                 <input type="hidden" name="action" value="register">
                 <div class="form-group">
                     <label class="form-label">Full Name</label>
                     <input type="text" name="full_name" class="form-input" required placeholder="John Doe">
                 </div>
                 <div class="form-group">
                     <label class="form-label">Email address</label>
                     <input type="email" name="email" class="form-input" required placeholder="name@student.edu">
                 </div>
                 <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                     <div class="form-group">
                         <label class="form-label">Matric No</label>
                         <input type="text" name="matric_no" class="form-input" required>
                     </div>
                     <div class="form-group">
                         <label class="form-label">Department</label>
                         <input type="text" name="department" class="form-input" required>
                     </div>
                 </div>
                 <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                     <div class="form-group">
                         <label class="form-label">Password</label>
                         <input type="password" name="password" class="form-input" required>
                     </div>
                     <div class="form-group">
                         <label class="form-label">Confirm</label>
                         <input type="password" name="confirm_password" class="form-input" required>
                     </div>
                 </div>
                 <button class="btn btn-primary" style="width:100%; padding:14px; margin-top:12px; font-size:15px;" type="submit">Create Account</button>
             </form>
         </div>
      </div>

    </div>
  </div>
</div>

<script>
window.onload = function() {
  const urlParams = new URLSearchParams(window.location.search);
  const mode = urlParams.get('mode') || 'login';
  switchAuth(mode, true);
};

function switchAuth(mode, immediate = false) {
  const slider = document.getElementById('auth-tab-slider');
  const tabLogin = document.getElementById('tab-login');
  const tabReg = document.getElementById('tab-register');
  const slideLogin = document.getElementById('slide-login');
  const slideReg = document.getElementById('slide-register');
  const authSliderContainer = document.getElementById('auth-slider');

  if (immediate) {
    slideLogin.style.transition = 'none';
    slideReg.style.transition = 'none';
    slider.style.transition = 'none';
  } else {
    slideLogin.style.transition = 'transform var(--transition-bounce), opacity var(--transition-fast)';
    slideReg.style.transition = 'transform var(--transition-bounce), opacity var(--transition-fast)';
    slider.style.transition = 'transform var(--transition-bounce)';
  }

  if (mode === 'login') {
    slider.style.transform = 'translateX(0)';
    tabLogin.style.color = 'var(--text-main)';
    tabReg.style.color = 'var(--text-muted)';
    
    slideLogin.style.transform = 'translateX(0)';
    slideLogin.style.opacity = '1';
    slideLogin.style.pointerEvents = 'auto';
    
    slideReg.style.transform = 'translateX(100%)';
    slideReg.style.opacity = '0';
    slideReg.style.pointerEvents = 'none';
    
    authSliderContainer.style.minHeight = '300px';
  } else {
    slider.style.transform = 'translateX(100%)';
    tabLogin.style.color = 'var(--text-muted)';
    tabReg.style.color = 'var(--text-main)';
    
    slideLogin.style.transform = 'translateX(-100%)';
    slideLogin.style.opacity = '0';
    slideLogin.style.pointerEvents = 'none';
    
    slideReg.style.transform = 'translateX(0)';
    slideReg.style.opacity = '1';
    slideReg.style.pointerEvents = 'auto';
    
    authSliderContainer.style.minHeight = '520px';
  }
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
