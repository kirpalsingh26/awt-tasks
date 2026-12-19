<?php
/**
 * Faculty Dashboard View
 */
$pageTitle = "Faculty Dashboard";
require_once __DIR__ . '/../layouts/header.php';
?>
<!-- Header Banner -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">
      Welcome, <?= e($facultyProfile['first_name'] . ' ' . $facultyProfile['last_name']) ?>
    </h1>
    <p class="text-muted mb-0 small">
      <i class="bi bi-briefcase me-1"></i> <?= e($facultyProfile['designation']) ?> &bull; 
      <i class="bi bi-building me-1"></i> <?= e($facultyProfile['department']) ?> &bull; 
      <span class="badge bg-light text-dark border">ID: <?= e($facultyProfile['faculty_id']) ?></span>
    </p>
  </div>
  <div class="btn-toolbar mb-2 mb-md-0 gap-2">
    <a href="<?= url('index.php?page=faculty-scanner') ?>" class="btn btn-navy shadow-sm d-flex align-items-center fw-semibold">
      <i class="bi bi-qr-code-scan me-2"></i> Launch Scanner
    </a>
    <a href="<?= url('index.php?page=faculty-sessions') ?>" class="btn btn-outline-secondary d-flex align-items-center">
      <i class="bi bi-calendar-plus me-1"></i> New Session
    </a>
  </div>
</div>

<!-- 4 Metric Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-primary-subtle text-primary me-3">
          <i class="bi bi-book"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Assigned Courses</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['assigned_courses'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-success-subtle text-success me-3">
          <i class="bi bi-broadcast"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Active Sessions</span>
          <h3 class="fw-bold mb-0 text-success"><?= $stats['active_sessions'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-info-subtle text-info me-3">
          <i class="bi bi-people"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Enrolled Students</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_enrolled'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-warning-subtle text-warning me-3">
          <i class="bi bi-qr-code"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Today's Scans</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['today_scans'] ?></h3>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Active Session Quick Launch Banner -->
<?php if (!empty($activeSessions)): ?>
  <div class="alert alert-navy-gradient text-white rounded-4 shadow-sm p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
    <div>
      <div class="d-flex align-items-center mb-1">
        <span class="badge bg-success me-2 px-2 py-1"><i class="bi bi-record-fill me-1 blink"></i> LIVE NOW</span>
        <h5 class="mb-0 fw-bold"><?= e($activeSessions[0]['title']) ?></h5>
      </div>
      <p class="mb-0 text-white-50 small">
        <?= e($activeSessions[0]['course_code']) ?> &bull; <?= e($activeSessions[0]['course_name']) ?> &bull;
        Time: <?= formatTime($activeSessions[0]['start_time']) ?> - <?= formatTime($activeSessions[0]['end_time']) ?> &bull;
        Scanned: <strong><?= $activeSessions[0]['attendance_count'] ?> / <?= $activeSessions[0]['total_enrolled'] ?></strong> students
      </p>
    </div>
    <div class="mt-3 mt-md-0">
      <a href="<?= url('index.php?page=faculty-scanner', ['session_id' => $activeSessions[0]['id']]) ?>" class="btn btn-warning fw-bold px-4 py-2 shadow-sm">
        <i class="bi bi-camera-video-fill me-2"></i> Launch Scanner for this Session
      </a>
    </div>
  </div>
<?php endif; ?>

<!-- Main Row: Assigned Courses & Recent Scans -->
<div class="row g-4 mb-4">
  <!-- Assigned Courses -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm rounded-4 h-100">
      <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold text-navy"><i class="bi bi-journals me-2"></i> Assigned Courses</h5>
        <a href="<?= url('index.php?page=faculty-reports') ?>" class="small text-decoration-none fw-semibold">View Reports &rarr;</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr class="small text-muted">
                <th>COURSE</th>
                <th>CREDITS</th>
                <th>ENROLLED</th>
                <th>SESSIONS</th>
                <th class="text-end">ACTIONS</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($stats['courses'])): ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">No courses assigned yet.</td></tr>
              <?php else: ?>
                <?php foreach ($stats['courses'] as $course): ?>
                  <tr>
                    <td>
                      <span class="badge bg-navy me-1"><?= e($course['course_code']) ?></span>
                      <strong class="text-dark d-block d-md-inline ms-md-1"><?= e($course['course_name']) ?></strong>
                      <div class="text-muted xs-text">Semester <?= e($course['semester']) ?></div>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= e($course['credits']) ?> Credits</span></td>
                    <td>
                      <span class="fw-semibold text-dark"><?= e($course['enrolled_students_count']) ?></span>
                      <span class="text-muted small">students</span>
                    </td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= e($course['total_sessions']) ?> total</span></td>
                    <td class="text-end">
                      <a href="<?= url('index.php?page=faculty-reports', ['course_id' => $course['id']]) ?>" class="btn btn-sm btn-outline-primary" title="View Course Attendance Report">
                        <i class="bi bi-file-earmark-bar-graph"></i> Report
                      </a>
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

  <!-- Recent Scans Feed -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm rounded-4 h-100">
      <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2"></i> Recent Scans</h5>
        <span class="badge bg-primary-subtle text-primary">Live Activity</span>
      </div>
      <div class="card-body p-0">
        <div class="list-group list-group-flush">
          <?php if (empty($stats['recent_scans'])): ?>
            <div class="p-4 text-center text-muted small">No attendance records logged yet today.</div>
          <?php else: ?>
            <?php foreach ($stats['recent_scans'] as $scan): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center py-3 px-3">
                <div class="d-flex align-items-center">
                  <div class="badge bg-success-subtle text-success p-2 rounded-circle me-3">
                    <i class="bi bi-check-lg fs-6"></i>
                  </div>
                  <div>
                    <div class="fw-bold text-dark mb-0"><?= e($scan['first_name'] . ' ' . $scan['last_name']) ?></div>
                    <div class="text-muted xs-text">
                      <span class="badge bg-light text-dark border me-1"><?= e($scan['roll_number']) ?></span>
                      <?= e($scan['course_code']) ?> &bull; <?= formatTime($scan['verified_at']) ?>
                    </div>
                  </div>
                </div>
                <span class="badge bg-success text-uppercase xs-text">Verified</span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
