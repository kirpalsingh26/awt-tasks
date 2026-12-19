<?php
/**
 * Top Navigation Bar
 */
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top shadow-sm py-2">
  <div class="container-fluid px-3">
    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= url() ?>">
      <span class="brand-icon me-2"><i class="bi bi-qr-code-scan"></i></span>
      <span class="fs-5 tracking-tight"><?= APP_NAME ?></span>
    </a>

    <!-- Mobile Toggler -->
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Right Side Profile & Role -->
    <div class="d-none d-lg-flex align-items-center ms-auto">
      <!-- Role Badge -->
      <span class="badge role-badge me-3 px-3 py-2 text-uppercase">
        <i class="bi bi-shield-lock-fill me-1"></i> <?= e($currentRole) ?>
      </span>

      <!-- User Menu -->
      <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
          <div class="avatar-circle me-2">
            <?= strtoupper(substr($currentProfile['first_name'] ?? Auth::username() ?? 'U', 0, 1)) ?>
          </div>
          <div class="user-info text-start me-2">
            <div class="fw-semibold small lh-1">
              <?= e($currentProfile['first_name'] ?? Auth::username()) ?> <?= e($currentProfile['last_name'] ?? '') ?>
            </div>
            <small class="text-white-50 xs-text">
              <?= e($currentProfile['roll_number'] ?? $currentProfile['faculty_id'] ?? Auth::username()) ?>
            </small>
          </div>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="dropdownUser">
          <li class="dropdown-header text-muted small">Signed in as</li>
          <li><span class="dropdown-item-text fw-bold text-dark"><?= e(Auth::username()) ?> (<?= e($currentRole) ?>)</span></li>
          <li><hr class="dropdown-divider"></li>
          <?php if ($currentRole === 'student'): ?>
            <li><a class="dropdown-item" href="<?= url('index.php?page=student-qr') ?>"><i class="bi bi-qr-code me-2"></i> My QR Code</a></li>
          <?php elseif ($currentRole === 'faculty'): ?>
            <li><a class="dropdown-item" href="<?= url('index.php?page=faculty-scanner') ?>"><i class="bi bi-camera-video me-2"></i> Launch Scanner</a></li>
          <?php endif; ?>
          <li><a class="dropdown-item text-danger" href="<?= url('index.php?page=logout') ?>"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a></li>
        </ul>
      </div>
    </div>
  </div>
</nav>
