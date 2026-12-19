<?php
/**
 * Responsive Sidebar Navigation
 */
$currentPage = $_GET['page'] ?? '';
?>
<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse bg-white border-end shadow-xs p-0">
  <div class="position-sticky pt-3 pb-4">
    <!-- Mobile User Profile -->
    <div class="d-lg-none px-3 pb-3 mb-3 border-bottom">
      <div class="d-flex align-items-center">
        <div class="avatar-circle me-2">
          <?= strtoupper(substr($currentProfile['first_name'] ?? Auth::username() ?? 'U', 0, 1)) ?>
        </div>
        <div>
          <div class="fw-bold"><?= e($currentProfile['first_name'] ?? Auth::username()) ?></div>
          <span class="badge bg-navy text-uppercase"><?= e($currentRole) ?></span>
        </div>
      </div>
    </div>

    <!-- Navigation Header -->
    <h6 class="sidebar-heading px-3 mt-2 mb-1 text-muted text-uppercase fw-bold tracking-wider xs-text">
      <?= ucfirst($currentRole) ?> Portal
    </h6>

    <ul class="nav flex-column mb-3">
      <?php if ($currentRole === 'admin'): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-dashboard' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-dashboard') ?>">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-students' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-students') ?>">
            <i class="bi bi-people me-2"></i> Manage Students
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-faculty' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-faculty') ?>">
            <i class="bi bi-person-badge me-2"></i> Manage Faculty
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-courses' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-courses') ?>">
            <i class="bi bi-book me-2"></i> Manage Courses
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-enrolments' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-enrolments') ?>">
            <i class="bi bi-journal-check me-2"></i> Course Enrolments
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-sessions' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-sessions') ?>">
            <i class="bi bi-calendar-event me-2"></i> Attendance Sessions
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'admin-reports' ? 'active' : '' ?>" href="<?= url('index.php?page=admin-reports') ?>">
            <i class="bi bi-file-earmark-bar-graph me-2"></i> Global Reports
          </a>
        </li>

      <?php elseif ($currentRole === 'faculty'): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'faculty-dashboard' ? 'active' : '' ?>" href="<?= url('index.php?page=faculty-dashboard') ?>">
            <i class="bi bi-grid-1x2 me-2"></i> Dashboard
          </a>
        </li>
        <li class="nav-item my-2 px-3">
          <a class="btn btn-navy-accent w-100 py-2 d-flex align-items-center justify-content-center fw-semibold shadow-sm" href="<?= url('index.php?page=faculty-scanner') ?>">
            <i class="bi bi-qr-code-scan me-2 fs-5"></i> Open QR Scanner
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'faculty-sessions' ? 'active' : '' ?>" href="<?= url('index.php?page=faculty-sessions') ?>">
            <i class="bi bi-calendar-plus me-2"></i> Session Manager
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'faculty-reports' ? 'active' : '' ?>" href="<?= url('index.php?page=faculty-reports') ?>">
            <i class="bi bi-bar-chart-line me-2"></i> Attendance Reports
          </a>
        </li>

      <?php elseif ($currentRole === 'student'): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'student-dashboard' ? 'active' : '' ?>" href="<?= url('index.php?page=student-dashboard') ?>">
            <i class="bi bi-person-circle me-2"></i> My Dashboard
          </a>
        </li>
        <li class="nav-item my-2 px-3">
          <a class="btn btn-navy-accent w-100 py-2 d-flex align-items-center justify-content-center fw-semibold shadow-sm" href="<?= url('index.php?page=student-qr') ?>">
            <i class="bi bi-qr-code me-2 fs-5"></i> My QR Code
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'student-courses' ? 'active' : '' ?>" href="<?= url('index.php?page=student-courses') ?>">
            <i class="bi bi-journal-text me-2"></i> Enrolled Courses
          </a>
        </li>
      <?php endif; ?>
    </ul>

    <hr class="mx-3 my-2 text-muted">

    <!-- Bottom Actions -->
    <ul class="nav flex-column mb-2">
      <li class="nav-item px-3 py-1">
        <a class="nav-link text-danger d-flex align-items-center p-2 rounded hover-bg-light" href="<?= url('index.php?page=logout') ?>">
          <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
      </li>
    </ul>

    <!-- System Badge -->
    <div class="px-3 mt-4 text-center">
      <div class="p-2 rounded bg-light border border-1 text-muted xs-text">
        <div class="fw-bold text-navy"><?= APP_INSTITUTION ?></div>
        <div>Ver. <?= APP_VERSION ?> (XAMPP Ready)</div>
      </div>
    </div>
  </div>
</nav>
