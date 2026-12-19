<?php
/**
 * Faculty Attendance Sessions Management View
 */
$pageTitle = "Attendance Sessions";
require_once __DIR__ . '/../layouts/header.php';
?>
<!-- Page Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Session Manager</h1>
    <p class="text-muted mb-0 small">Create, activate, and monitor course attendance verification sessions</p>
  </div>
  <button type="button" class="btn btn-navy shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createSessionModal">
    <i class="bi bi-calendar-plus me-1"></i> Create New Session
  </button>
</div>

<!-- Sessions Table Card -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">All Course Sessions</h5>
    <span class="badge bg-secondary-subtle text-secondary"><?= count($sessions) ?> sessions</span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr class="small text-muted">
          <th>COURSE</th>
          <th>SESSION TITLE & CODE</th>
          <th>DATE & TIME</th>
          <th>ATTENDANCE</th>
          <th>STATUS</th>
          <th class="text-end">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($sessions)): ?>
          <tr><td colspan="6" class="text-center py-5 text-muted">No attendance sessions found. Click "Create New Session" above to begin.</td></tr>
        <?php else: ?>
          <?php foreach ($sessions as $s): ?>
            <tr>
              <td>
                <span class="badge bg-navy"><?= e($s['course_code']) ?></span>
                <div class="fw-semibold text-dark small mt-1"><?= e($s['course_name']) ?></div>
              </td>
              <td>
                <div class="fw-bold text-dark"><?= e($s['title']) ?></div>
                <small class="text-muted font-monospace xs-text"><?= e($s['session_code']) ?></small>
              </td>
              <td>
                <div><i class="bi bi-calendar3 me-1 text-muted"></i> <?= formatDate($s['session_date']) ?></div>
                <small class="text-muted"><i class="bi bi-clock me-1"></i> <?= formatTime($s['start_time']) ?> - <?= formatTime($s['end_time']) ?></small>
              </td>
              <td>
                <div class="d-flex align-items-center">
                  <span class="fw-bold text-dark me-2"><?= $s['attendance_count'] ?> / <?= $s['total_enrolled'] ?></span>
                  <?php 
                    $pct = $s['total_enrolled'] > 0 ? round(($s['attendance_count'] / $s['total_enrolled']) * 100) : 0;
                  ?>
                  <div class="progress flex-grow-1" style="height: 6px; min-width: 60px;">
                    <div class="progress-bar bg-success" style="width: <?= $pct ?>%"></div>
                  </div>
                  <span class="ms-2 xs-text text-muted"><?= $pct ?>%</span>
                </div>
              </td>
              <td>
                <?php if ($s['status'] === 'active'): ?>
                  <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                    <i class="bi bi-broadcast me-1 blink"></i> ACTIVE
                  </span>
                <?php elseif ($s['status'] === 'completed'): ?>
                  <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">COMPLETED</span>
                <?php else: ?>
                  <span class="badge bg-warning-subtle text-warning border px-2 py-1">INACTIVE</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <?php if ($s['status'] === 'active'): ?>
                    <a href="<?= url('index.php?page=faculty-scanner', ['session_id' => $s['id']]) ?>" class="btn btn-warning fw-semibold" title="Launch Scanner">
                      <i class="bi bi-camera-video me-1"></i> Scan
                    </a>
                    <!-- Deactivate Form -->
                    <form action="<?= url('index.php?page=faculty-sessions') ?>" method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                      <input type="hidden" name="action" value="toggle_session">
                      <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                      <input type="hidden" name="status" value="inactive">
                      <button type="submit" class="btn btn-outline-secondary" title="Pause / Deactivate Session">
                        <i class="bi bi-pause-fill"></i>
                      </button>
                    </form>
                  <?php else: ?>
                    <!-- Activate Form -->
                    <form action="<?= url('index.php?page=faculty-sessions') ?>" method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                      <input type="hidden" name="action" value="toggle_session">
                      <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                      <input type="hidden" name="status" value="active">
                      <button type="submit" class="btn btn-outline-success" title="Activate Session for Scanning">
                        <i class="bi bi-play-fill"></i> Activate
                      </button>
                    </form>
                  <?php endif; ?>

                  <a href="<?= url('index.php?page=faculty-reports', ['course_id' => $s['course_id'], 'session_id' => $s['id']]) ?>" class="btn btn-outline-primary" title="View Detailed Report">
                    <i class="bi bi-file-earmark-text"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal: Create Session -->
<div class="modal fade" id="createSessionModal" tabindex="-1" aria-labelledby="createSessionModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=faculty-sessions') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="create_session">

        <div class="modal-header bg-navy text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="createSessionModalLabel"><i class="bi bi-calendar-plus me-2"></i> Create Attendance Session</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <!-- Course Selection -->
          <div class="mb-3">
            <label for="course_id" class="form-label small fw-semibold text-secondary">Assigned Course <span class="text-danger">*</span></label>
            <select class="form-select" id="course_id" name="course_id" required>
              <option value="">-- Select Assigned Course --</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?> &bull; <?= e($c['course_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Session Title -->
          <div class="mb-3">
            <label for="title" class="form-label small fw-semibold text-secondary">Session Title / Topic <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="title" name="title" placeholder="e.g. Lecture 12: Relational Schema Normalization" required>
          </div>

          <!-- Date -->
          <div class="mb-3">
            <label for="session_date" class="form-label small fw-semibold text-secondary">Session Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="session_date" name="session_date" value="<?= date('Y-m-d') ?>" required>
          </div>

          <!-- Time Window -->
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label for="start_time" class="form-label small fw-semibold text-secondary">Start Time <span class="text-danger">*</span></label>
              <input type="time" class="form-control" id="start_time" name="start_time" value="00:00" required>
            </div>
            <div class="col-6">
              <label for="end_time" class="form-label small fw-semibold text-secondary">End Time <span class="text-danger">*</span></label>
              <input type="time" class="form-control" id="end_time" name="end_time" value="23:59" required>
            </div>
          </div>

          <!-- Initial Status -->
          <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Initial Status</label>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="status" id="statusActive" value="active" checked>
                <label class="form-check-label fw-semibold text-success" for="statusActive">
                  <i class="bi bi-broadcast me-1"></i> Active (Ready to Scan)
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="status" id="statusInactive" value="inactive">
                <label class="form-check-label text-muted" for="statusInactive">
                  <i class="bi bi-pause-circle me-1"></i> Inactive (Draft)
                </label>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Create Session
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
