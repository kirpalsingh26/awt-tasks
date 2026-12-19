<?php
/**
 * Student Enrolled Courses View
 */
$pageTitle = "My Enrolled Courses";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Enrolled Courses</h1>
    <p class="text-muted mb-0 small">Course-wise attendance breakdown and examination eligibility</p>
  </div>
  <a href="<?= url('index.php?page=student-qr') ?>" class="btn btn-navy shadow-sm fw-semibold">
    <i class="bi bi-qr-code me-1"></i> Open QR Pass
  </a>
</div>

<!-- Courses Grid -->
<div class="row g-4 mb-4">
  <?php if (empty($courses)): ?>
    <div class="col-12">
      <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
        <i class="bi bi-journal-x fs-1 mb-2"></i>
        <h5>No enrolled courses found</h5>
        <p class="small mb-0">Contact the academic department or administrator to enrol in your semester courses.</p>
      </div>
    </div>
  <?php else: ?>
    <?php foreach ($courses as $c): ?>
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
          <div class="card-header bg-navy text-white p-3 border-0 d-flex justify-content-between align-items-center">
            <span class="badge bg-white text-navy fw-bold font-monospace"><?= e($c['course_code']) ?></span>
            <span class="badge bg-light text-dark"><?= e($c['credits']) ?> Credits</span>
          </div>

          <div class="card-body p-4 d-flex flex-column">
            <h5 class="fw-bold text-navy mb-1"><?= e($c['course_name']) ?></h5>
            <div class="text-muted small mb-3">
              <i class="bi bi-person me-1"></i> Faculty: <strong><?= e($c['faculty_name'] ?? 'Faculty Assigned') ?></strong><br>
              <i class="bi bi-building me-1"></i> <?= e($c['department']) ?> &bull; Sem <?= e($c['semester']) ?>
            </div>

            <!-- Attendance Metrics -->
            <div class="bg-light p-3 rounded-3 mb-3 mt-auto">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">Attendance Record</span>
                <span class="fw-bold fs-6 <?= $c['percentage'] >= 75 ? 'text-success' : 'text-danger' ?>">
                  <?= $c['percentage'] ?>%
                </span>
              </div>

              <div class="progress mb-2" style="height: 8px;">
                <div class="progress-bar <?= $c['percentage'] >= 75 ? 'bg-success' : 'bg-danger' ?>" style="width: <?= $c['percentage'] ?>%"></div>
              </div>

              <div class="d-flex justify-content-between xs-text text-muted">
                <span>Attended: <strong><?= $c['attended_sessions'] ?></strong></span>
                <span>Total Held: <strong><?= $c['total_sessions'] ?></strong></span>
              </div>
            </div>

            <!-- Eligibility Badge -->
            <div class="d-flex justify-content-between align-items-center">
              <span class="small text-muted">Exam Eligibility:</span>
              <?php if ($c['percentage'] >= 75): ?>
                <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                  <i class="bi bi-check-circle me-1"></i> Eligible (&ge; 75%)
                </span>
              <?php else: ?>
                <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1">
                  <i class="bi bi-exclamation-triangle me-1"></i> Below 75%
                </span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
