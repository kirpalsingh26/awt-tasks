<?php
/**
 * Admin Attendance Sessions Management View
 */
$pageTitle = "Attendance Sessions";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Attendance Sessions</h1>
    <p class="text-muted mb-0 small">System-wide monitoring of all faculty-created lecture and lab sessions</p>
  </div>
</div>

<!-- Sessions Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">All Institutional Sessions</h5>
    <span class="badge bg-secondary-subtle text-secondary"><?= count($sessions) ?> sessions</span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr class="small text-muted">
          <th>COURSE</th>
          <th>SESSION CODE & TITLE</th>
          <th>FACULTY INSTRUCTOR</th>
          <th>DATE & TIME</th>
          <th>ATTENDANCE</th>
          <th>STATUS</th>
          <th class="text-end">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($sessions)): ?>
          <tr><td colspan="7" class="text-center py-5 text-muted">No attendance sessions created yet.</td></tr>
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
              <td class="small">
                <i class="bi bi-person me-1 text-muted"></i> <?= e($s['faculty_name']) ?>
              </td>
              <td>
                <div><i class="bi bi-calendar3 me-1 text-muted"></i> <?= formatDate($s['session_date']) ?></div>
                <small class="text-muted"><i class="bi bi-clock me-1"></i> <?= formatTime($s['start_time']) ?> - <?= formatTime($s['end_time']) ?></small>
              </td>
              <td>
                <span class="fw-bold"><?= $s['attendance_count'] ?></span> / <?= $s['total_enrolled'] ?>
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
                <form action="<?= url('index.php?page=admin-sessions') ?>" method="POST" class="d-inline">
                  <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                  <input type="hidden" name="action" value="toggle_session">
                  <input type="hidden" name="session_id" value="<?= $s['id'] ?>">

                  <?php if ($s['status'] === 'active'): ?>
                    <input type="hidden" name="status" value="inactive">
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Deactivate Session">
                      <i class="bi bi-pause-fill"></i> Deactivate
                    </button>
                  <?php else: ?>
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-outline-success btn-sm" title="Activate Session">
                      <i class="bi bi-play-fill"></i> Activate
                    </button>
                  <?php endif; ?>
                </form>

                <a href="<?= url('index.php?page=admin-reports', ['course_id' => $s['course_id'], 'session_id' => $s['id']]) ?>" class="btn btn-outline-primary btn-sm ms-1" title="View Session Report">
                  <i class="bi bi-file-earmark-bar-graph"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
