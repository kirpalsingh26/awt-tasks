<?php
/**
 * Student Dashboard View
 */
$pageTitle = "Student Dashboard";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Student Profile Banner -->
<div class="card border-0 shadow-sm rounded-4 mb-4 bg-navy text-white overflow-hidden">
  <div class="card-body p-4">
    <div class="row align-items-center g-3">
      <div class="col-auto">
        <div class="avatar-circle-lg bg-white text-navy fw-bold fs-2 shadow-sm">
          <?= strtoupper(substr($studentProfile['first_name'] ?? 'S', 0, 1)) ?>
        </div>
      </div>
      <div class="col">
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge bg-light text-navy fw-bold font-monospace px-2 py-1"><?= e($studentProfile['roll_number'] ?? 'N/A') ?></span>
          <span class="badge bg-success">ACTIVE STUDENT</span>
        </div>
        <h2 class="fw-bold mb-1 text-white"><?= e(($studentProfile['first_name'] ?? 'Student') . ' ' . ($studentProfile['last_name'] ?? '')) ?></h2>
        <div class="text-white-50 small d-flex flex-wrap gap-3">
          <span><i class="bi bi-building me-1"></i> <?= e($studentProfile['department'] ?? 'Department') ?></span>
          <span><i class="bi bi-mortarboard me-1"></i> Semester <?= e($studentProfile['semester'] ?? 1) ?></span>
          <span><i class="bi bi-calendar3 me-1"></i> Batch <?= e($studentProfile['batch'] ?? '2024-2028') ?></span>
          <span><i class="bi bi-envelope me-1"></i> <?= e(Auth::user()['email'] ?? $studentProfile['email'] ?? '') ?></span>
        </div>
      </div>
      <div class="col-12 col-md-auto text-md-end mt-3 mt-md-0">
        <a href="<?= url('index.php?page=student-qr') ?>" class="btn btn-warning fw-bold px-4 py-2 shadow-sm">
          <i class="bi bi-qr-code me-2"></i> View & Download QR
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Attendance Threshold Warning if < 75% -->
<?php if ($stats['overall_percentage'] < 75 && $stats['total_sessions'] > 0): ?>
  <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 mb-4 d-flex align-items-center">
    <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
    <div>
      <h6 class="fw-bold mb-1 text-dark">Low Attendance Notice</h6>
      <span class="small text-muted">
        Your current overall attendance is <strong><?= $stats['overall_percentage'] ?>%</strong>. The college requirement is <strong>75%</strong> to be eligible for end-semester examinations. Please attend upcoming lectures regularly.
      </span>
    </div>
  </div>
<?php endif; ?>

<!-- 4 Metrics Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-primary-subtle text-primary me-3">
          <i class="bi bi-journal-bookmark"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Enrolled Courses</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['enrolled_courses'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-info-subtle text-info me-3">
          <i class="bi bi-calendar-check"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Total Sessions Held</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_sessions'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-success-subtle text-success me-3">
          <i class="bi bi-check2-all"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Sessions Attended</span>
          <h3 class="fw-bold mb-0 text-success"><?= $stats['attended_sessions'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon <?= $stats['overall_percentage'] >= 75 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> me-3">
          <i class="bi bi-pie-chart"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Overall Attendance</span>
          <h3 class="fw-bold mb-0 <?= $stats['overall_percentage'] >= 75 ? 'text-success' : 'text-warning' ?>">
            <?= $stats['overall_percentage'] ?>%
          </h3>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Main Row: QR Preview & Enrolled Courses -->
<div class="row g-4 mb-4">
  <!-- Left: Personal QR Card Preview -->
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm rounded-4 h-100 text-center p-3">
      <div class="card-body">
        <span class="badge bg-navy text-white text-uppercase px-3 py-1 mb-3">Digital Attendance Pass</span>
        <div class="p-3 bg-white border rounded-4 shadow-xs d-inline-block mb-3">
          <img src="<?= $qrSvgDataUri ?>" alt="Student QR Code" class="img-fluid" style="width: 200px; height: 200px;">
        </div>
        <div class="fw-bold text-navy fs-5"><?= e($studentProfile['first_name'] . ' ' . $studentProfile['last_name']) ?></div>
        <div class="text-muted font-monospace small mb-3"><?= e($studentProfile['roll_number']) ?></div>

        <div class="d-grid gap-2">
          <a href="<?= url('index.php?page=student-qr') ?>" class="btn btn-navy fw-semibold">
            <i class="bi bi-qr-code-scan me-1"></i> Full QR Card & Download
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Right: Enrolled Courses & Attendance Status -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm rounded-4 h-100">
      <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold text-navy">
          <i class="bi bi-journal-check me-2"></i> Course Attendance Status
        </h5>
        <a href="<?= url('index.php?page=student-courses') ?>" class="small text-decoration-none fw-semibold">View Details &rarr;</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr class="small text-muted">
                <th>COURSE</th>
                <th>FACULTY</th>
                <th>ATTENDED</th>
                <th>PERCENTAGE</th>
                <th>STATUS</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($courses)): ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">No courses enrolled currently.</td></tr>
              <?php else: ?>
                <?php foreach ($courses as $c): ?>
                  <tr>
                    <td>
                      <span class="badge bg-navy font-monospace me-1"><?= e($c['course_code']) ?></span>
                      <strong class="text-dark d-block d-md-inline"><?= e($c['course_name']) ?></strong>
                    </td>
                    <td class="small text-muted"><?= e($c['faculty_name'] ?? 'Faculty') ?></td>
                    <td>
                      <span class="fw-bold"><?= $c['attended_sessions'] ?></span> / <?= $c['total_sessions'] ?>
                    </td>
                    <td style="min-width: 140px;">
                      <div class="d-flex align-items-center">
                        <div class="progress flex-grow-1 me-2" style="height: 6px;">
                          <div class="progress-bar <?= $c['percentage'] >= 75 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= $c['percentage'] ?>%"></div>
                        </div>
                        <span class="small fw-bold"><?= $c['percentage'] ?>%</span>
                      </div>
                    </td>
                    <td>
                      <?php if ($c['percentage'] >= 75): ?>
                        <span class="badge bg-success-subtle text-success border border-success">Eligible</span>
                      <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning">Low</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Recent Attendance History -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">
      <i class="bi bi-clock-history me-2"></i> Recent Attendance Records
    </h5>
    <span class="badge bg-light text-muted border">Verified Log</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr class="small text-muted">
            <th>COURSE</th>
            <th>SESSION TOPIC</th>
            <th>DATE</th>
            <th>METHOD</th>
            <th>STATUS</th>
            <th>VERIFIED AT</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recent)): ?>
            <tr><td colspan="6" class="text-center py-4 text-muted">No attendance history logged yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recent as $r): ?>
              <tr>
                <td>
                  <span class="badge bg-navy font-monospace"><?= e($r['course_code']) ?></span>
                  <span class="fw-semibold ms-1"><?= e($r['course_name']) ?></span>
                </td>
                <td class="small"><?= e($r['session_title']) ?></td>
                <td class="small text-muted"><?= formatDate($r['session_date']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($r['verification_method']) ?></span></td>
                <td><span class="badge bg-success">PRESENT</span></td>
                <td class="small text-muted"><?= formatDateTime($r['verified_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
