<?php
/**
 * Modern University Login Interface
 */
$pageTitle = "Portal Login";
require_once __DIR__ . '/../layouts/header.php';
?>
<div class="container py-5 flex-grow-1 d-flex align-items-center justify-content-center">
  <div class="row w-100 justify-content-center">
    <div class="col-md-8 col-lg-5 col-xl-4">
      
      <!-- Brand Logo / Header -->
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-navy text-white rounded-circle shadow-md p-3 mb-2" style="width: 68px; height: 68px;">
          <i class="bi bi-qr-code-scan fs-2"></i>
        </div>
        <h3 class="fw-bold text-navy mb-1 tracking-tight"><?= APP_NAME ?></h3>
        <p class="text-muted small mb-0"><?= APP_INSTITUTION ?></p>
      </div>

      <!-- Login Card -->
      <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="card-header bg-navy text-white text-center py-3 border-0">
          <h5 class="card-title mb-0 fw-semibold">Sign In to Your Account</h5>
          <span class="xs-text text-white-50">Role-Based Secure Access Gateway</span>
        </div>

        <div class="card-body p-4">
          <form action="<?= url('index.php?page=login-submit') ?>" method="POST" id="loginForm">
            <!-- CSRF Protection -->
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

            <!-- Username Input -->
            <div class="mb-3">
              <label for="username" class="form-label small fw-semibold text-secondary">Username or Email</label>
              <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                <input type="text" class="form-control border-start-0 ps-0" id="username" name="username" placeholder="e.g. admin or roll.cs01" required autofocus autocomplete="username">
              </div>
            </div>

            <!-- Password Input -->
            <div class="mb-4">
              <div class="d-flex justify-content-between">
                <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
              </div>
              <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control border-start-0 border-end-0 ps-0" id="password" name="password" placeholder="Enter password" required autocomplete="current-password">
                <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePassword">
                  <i class="bi bi-eye" id="toggleEyeIcon"></i>
                </button>
              </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold shadow-sm rounded-3">
              <i class="bi bi-box-arrow-in-right me-2"></i> Authenticate & Continue
            </button>
          </form>
        </div>

        <!-- Demonstration Quick Fill Buttons for Examiner -->
        <div class="card-footer bg-light border-0 p-3">
          <div class="text-center mb-2">
            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1 xs-text fw-medium">
              <i class="bi bi-lightning-charge-fill text-warning me-1"></i> Quick-Fill Demo Credentials (1-Click)
            </span>
          </div>

          <div class="d-flex flex-wrap gap-1 justify-content-center">
            <button type="button" class="btn btn-outline-primary btn-sm xs-text py-1 px-2 demo-btn" 
                    onclick="fillLogin('admin', 'Admin@123')">
              <i class="bi bi-shield-check me-1"></i> Admin
            </button>
            <button type="button" class="btn btn-outline-success btn-sm xs-text py-1 px-2 demo-btn" 
                    onclick="fillLogin('prof.sharma', 'Faculty@123')">
              <i class="bi bi-person-badge me-1"></i> Faculty (Sharma)
            </button>
            <button type="button" class="btn btn-outline-success btn-sm xs-text py-1 px-2 demo-btn" 
                    onclick="fillLogin('prof.verma', 'Faculty@123')">
              <i class="bi bi-person-badge me-1"></i> Faculty (Verma)
            </button>
            <button type="button" class="btn btn-outline-info btn-sm xs-text py-1 px-2 demo-btn" 
                    onclick="fillLogin('roll.cs01', 'Student@123')">
              <i class="bi bi-mortarboard me-1"></i> Student 1 (Enrolled)
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm xs-text py-1 px-2 demo-btn" 
                    onclick="fillLogin('roll.cs04', 'Student@123')">
              <i class="bi bi-exclamation-triangle me-1"></i> Student 4 (Unenrolled CS501)
            </button>
          </div>
        </div>
      </div>

      <!-- Security Notice -->
      <div class="text-center mt-3 text-muted xs-text">
        <i class="bi bi-lock-fill text-success me-1"></i> 256-bit Hash Protected &bull; Session Fixation & CSRF Guard
      </div>

    </div>
  </div>
</div>

<script>
function fillLogin(u, p) {
  document.getElementById('username').value = u;
  document.getElementById('password').value = p;
}

document.getElementById('togglePassword')?.addEventListener('click', function() {
  const pwd = document.getElementById('password');
  const eye = document.getElementById('toggleEyeIcon');
  if (pwd.type === 'password') {
    pwd.type = 'text';
    eye.className = 'bi bi-eye-slash';
  } else {
    pwd.type = 'password';
    eye.className = 'bi bi-eye';
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
