<?php
/**
 * Faculty Attendance Reports View
 */
$pageTitle = "Attendance Reports";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Attendance Reports</h1>
    <p class="text-muted mb-0 small">Filter, analyze, and export course attendance records as CSV</p>
  </div>
  <?php if (!empty($report) && $selectedCourseId > 0): ?>
    <div class="btn-toolbar mb-2 mb-md-0">
      <a href="<?= url('index.php', array_merge($_GET, ['export' => 'csv'])) ?>" class="btn btn-success shadow-sm fw-semibold">
        <i class="bi bi-file-earmark-arrow-down me-1"></i> Export Report as CSV
      </a>
    </div>
  <?php endif; ?>
</div>

<!-- Filter Bar Card -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
  <div class="card-body p-3 p-md-4">
    <form method="GET" action="<?= url('index.php') ?>" class="row g-3">
      <input type="hidden" name="page" value="faculty-reports">

      <!-- Course Filter -->
      <div class="col-md-3">
        <label for="course_id" class="form-label small fw-semibold text-secondary">Course</label>
        <select class="form-select" id="course_id" name="course_id" onchange="this.form.submit()">
          <?php foreach ($courses as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $selectedCourseId == $c['id'] ? 'selected' : '' ?>>
              <?= e($c['course_code']) ?>: <?= e($c['course_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Session Filter -->
      <div class="col-md-3">
        <label for="session_id" class="form-label small fw-semibold text-secondary">Specific Session (Optional)</label>
        <select class="form-select" id="session_id" name="session_id" onchange="this.form.submit()">
          <option value="">-- All Course Sessions --</option>
          <?php foreach ($courseSessions as $cs): ?>
            <option value="<?= $cs['id'] ?>" <?= ($selectedSessionId == $cs['id']) ? 'selected' : '' ?>>
              <?= formatDate($cs['session_date']) ?>: <?= e($cs['title']) ?> (<?= e($cs['status']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Date Filter -->
      <div class="col-md-2">
        <label for="date" class="form-label small fw-semibold text-secondary">Date</label>
        <input type="date" class="form-control" id="date" name="date" value="<?= e($selectedDate) ?>">
      </div>

      <!-- Student Search -->
      <div class="col-md-3">
        <label for="search" class="form-label small fw-semibold text-secondary">Search Student</label>
        <div class="input-group">
          <input type="text" class="form-control" id="search" name="search" placeholder="Name or Roll Number" value="<?= e($search) ?>">
          <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </div>
      </div>

      <!-- Reset -->
      <div class="col-md-1 d-flex align-items-end">
        <a href="<?= url('index.php?page=faculty-reports') ?>" class="btn btn-outline-secondary w-100" title="Clear Filters">
          <i class="bi bi-arrow-counterclockwise"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<?php if (empty($report)): ?>
  <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
    <i class="bi bi-folder2-open fs-1 mb-2"></i>
    <h5>No data available for the selected filters</h5>
    <p class="small mb-0">Select an assigned course to view the attendance report.</p>
  </div>
<?php else: ?>

  <!-- 4 Metric Cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-light">
        <span class="text-muted small fw-semibold">TOTAL ENROLLED</span>
        <h3 class="fw-bold text-dark mb-0"><?= $report['total_enrolled'] ?></h3>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-success-subtle border-start border-4 border-success">
        <span class="text-success small fw-semibold">PRESENT / ATTENDED</span>
        <h3 class="fw-bold text-success mb-0"><?= $report['total_present'] ?></h3>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-danger-subtle border-start border-4 border-danger">
        <span class="text-danger small fw-semibold">ABSENT</span>
        <h3 class="fw-bold text-danger mb-0"><?= $report['total_absent'] ?></h3>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 text-center py-3 bg-primary-subtle border-start border-4 border-primary">
        <span class="text-primary small fw-semibold">ATTENDANCE RATE</span>
        <h3 class="fw-bold text-primary mb-0"><?= $report['attendance_percentage'] ?>%</h3>
      </div>
    </div>
  </div>

  <!-- Tabbed Reports: Present vs Absent -->
  <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-white border-0 pt-3 pb-0">
      <ul class="nav nav-tabs card-header-tabs" id="reportTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active fw-bold text-success" id="present-tab" data-bs-toggle="tab" data-bs-target="#presentPane" type="button" role="tab">
            <i class="bi bi-check-circle-fill me-1"></i> Present Students (<?= $report['total_present'] ?>)
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link fw-bold text-danger" id="absent-tab" data-bs-toggle="tab" data-bs-target="#absentPane" type="button" role="tab">
            <i class="bi bi-x-circle-fill me-1"></i> Absent Students (<?= $report['total_absent'] ?>)
          </button>
        </li>
      </ul>
    </div>

    <div class="card-body p-0">
      <div class="tab-content" id="reportTabsContent">
        <!-- Present Students Tab -->
        <div class="tab-pane fade show active" id="presentPane" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr class="small text-muted">
                  <th>ROLL NO</th>
                  <th>STUDENT NAME</th>
                  <th>DEPARTMENT</th>
                  <th>SEMESTER</th>
                  <th>VERIFICATION</th>
                  <th>TIMESTAMP</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($report['present_list'])): ?>
                  <tr><td colspan="6" class="text-center py-4 text-muted">No students recorded present for this selection.</td></tr>
                <?php else: ?>
                  <?php foreach ($report['present_list'] as $stu): ?>
                    <tr>
                      <td><span class="badge bg-light text-dark border font-monospace"><?= e($stu['roll_number']) ?></span></td>
                      <td class="fw-bold text-dark"><?= e($stu['first_name'] . ' ' . $stu['last_name']) ?></td>
                      <td><?= e($stu['department']) ?></td>
                      <td>Semester <?= e($stu['semester']) ?></td>
                      <td>
                        <span class="badge bg-success-subtle text-success border border-success">
                          <i class="bi bi-check-lg me-1"></i> <?= strtoupper($stu['verification_method'] ?? 'PRESENT') ?>
                        </span>
                      </td>
                      <td class="small text-muted"><?= formatDateTime($stu['verified_at'] ?? null) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Absent Students Tab -->
        <div class="tab-pane fade" id="absentPane" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr class="small text-muted">
                  <th>ROLL NO</th>
                  <th>STUDENT NAME</th>
                  <th>DEPARTMENT</th>
                  <th>SEMESTER</th>
                  <th>BATCH</th>
                  <th>STATUS</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($report['absent_list'])): ?>
                  <tr><td colspan="6" class="text-center py-4 text-success fw-semibold"><i class="bi bi-check-circle me-1"></i> 100% Attendance! No students absent.</td></tr>
                <?php else: ?>
                  <?php foreach ($report['absent_list'] as $stu): ?>
                    <tr>
                      <td><span class="badge bg-light text-dark border font-monospace"><?= e($stu['roll_number']) ?></span></td>
                      <td class="fw-bold text-dark"><?= e($stu['first_name'] . ' ' . $stu['last_name']) ?></td>
                      <td><?= e($stu['department']) ?></td>
                      <td>Semester <?= e($stu['semester']) ?></td>
                      <td><?= e($stu['batch']) ?></td>
                      <td><span class="badge bg-danger-subtle text-danger border border-danger">ABSENT</span></td>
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

<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
