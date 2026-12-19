<?php
/**
 * Admin Institutional Attendance Reports View
 */
$pageTitle = "Global Attendance Reports";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Institutional Attendance Reports</h1>
    <p class="text-muted mb-0 small">Cross-departmental attendance audit and compliance monitoring</p>
  </div>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
  <div class="card-body p-3 p-md-4">
    <form method="GET" action="<?= url('index.php') ?>" class="row g-3">
      <input type="hidden" name="page" value="admin-reports">

      <div class="col-md-4">
        <label for="course_id" class="form-label small fw-semibold text-secondary">Select Course</label>
        <select class="form-select" id="course_id" name="course_id" onchange="this.form.submit()">
          <?php foreach ($courses as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $selectedCourseId == $c['id'] ? 'selected' : '' ?>>
              <?= e($c['course_code']) ?>: <?= e($c['course_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-3">
        <label for="date" class="form-label small fw-semibold text-secondary">Date</label>
        <input type="date" class="form-control" id="date" name="date" value="<?= e($selectedDate) ?>">
      </div>

      <div class="col-md-4">
        <label for="search" class="form-label small fw-semibold text-secondary">Student Search</label>
        <div class="input-group">
          <input type="text" class="form-control" id="search" name="search" placeholder="Name or Roll No" value="<?= e($search) ?>">
          <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </div>
      </div>

      <div class="col-md-1 d-flex align-items-end">
        <a href="<?= url('index.php?page=admin-reports') ?>" class="btn btn-outline-secondary w-100" title="Clear Filters">
          <i class="bi bi-arrow-counterclockwise"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<?php if (empty($report)): ?>
  <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
    <i class="bi bi-bar-chart-steps fs-1 mb-2"></i>
    <h5>No data for selected course</h5>
  </div>
<?php else: ?>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-light">
        <span class="text-muted small fw-semibold">TOTAL ENROLLED</span>
        <h3 class="fw-bold text-dark mb-0"><?= $report['total_enrolled'] ?></h3>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-success-subtle border-start border-4 border-success">
        <span class="text-success small fw-semibold">ATTENDED / REGULAR</span>
        <h3 class="fw-bold text-success mb-0"><?= $report['total_present'] ?></h3>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-danger-subtle border-start border-4 border-danger">
        <span class="text-danger small fw-semibold">SHORT ATTENDANCE / ABSENT</span>
        <h3 class="fw-bold text-danger mb-0"><?= $report['total_absent'] ?></h3>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-primary-subtle border-start border-4 border-primary">
        <span class="text-primary small fw-semibold">OVERALL RATE</span>
        <h3 class="fw-bold text-primary mb-0"><?= $report['attendance_percentage'] ?>%</h3>
      </div>
    </div>
  </div>

  <!-- Students Attendance Table -->
  <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-white border-0 py-3">
      <h5 class="card-title mb-0 fw-bold text-navy">Course Attendance Ledger</h5>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr class="small text-muted">
            <th>ROLL NO</th>
            <th>STUDENT NAME</th>
            <th>DEPARTMENT</th>
            <th>SEMESTER</th>
            <th>ATTENDANCE RECORD</th>
            <th>RATE</th>
            <th>STATUS</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report['present_list'] as $stu): ?>
            <tr>
              <td><span class="badge bg-light text-navy border font-monospace"><?= e($stu['roll_number']) ?></span></td>
              <td class="fw-bold text-dark"><?= e($stu['first_name'] . ' ' . $stu['last_name']) ?></td>
              <td><?= e($stu['department']) ?></td>
              <td>Sem <?= e($stu['semester']) ?></td>
              <td>
                <?php if (isset($stu['attended_count'])): ?>
                  <span class="fw-bold"><?= $stu['attended_count'] ?></span> / <?= $stu['total_sessions'] ?> sessions
                <?php else: ?>
                  <span class="badge bg-success-subtle text-success border border-success">PRESENT</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (isset($stu['attendance_pct'])): ?>
                  <div class="d-flex align-items-center" style="max-width: 140px;">
                    <div class="progress flex-grow-1 me-2" style="height: 6px;">
                      <div class="progress-bar <?= $stu['attendance_pct'] >= 75 ? 'bg-success' : 'bg-danger' ?>" style="width: <?= $stu['attendance_pct'] ?>%"></div>
                    </div>
                    <span class="small fw-bold"><?= $stu['attendance_pct'] ?>%</span>
                  </div>
                <?php else: ?>
                  <span class="badge bg-success">100%</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge bg-success-subtle text-success border border-success">Regular</span>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php foreach ($report['absent_list'] as $stu): ?>
            <tr>
              <td><span class="badge bg-light text-navy border font-monospace"><?= e($stu['roll_number']) ?></span></td>
              <td class="fw-bold text-dark"><?= e($stu['first_name'] . ' ' . $stu['last_name']) ?></td>
              <td><?= e($stu['department']) ?></td>
              <td>Sem <?= e($stu['semester']) ?></td>
              <td>
                <?php if (isset($stu['attended_count'])): ?>
                  <span class="fw-bold text-danger"><?= $stu['attended_count'] ?></span> / <?= $stu['total_sessions'] ?> sessions
                <?php else: ?>
                  <span class="badge bg-danger-subtle text-danger border border-danger">ABSENT</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (isset($stu['attendance_pct'])): ?>
                  <span class="small fw-bold text-danger"><?= $stu['attendance_pct'] ?>%</span>
                <?php else: ?>
                  <span class="badge bg-danger">0%</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge bg-danger-subtle text-danger border border-danger">Short Attendance</span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
