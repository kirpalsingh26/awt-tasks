<?php
/**
 * Admin Course Enrolments Management View
 */
$pageTitle = "Course Enrolments";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Course Enrolments</h1>
    <p class="text-muted mb-0 small">Enrol students in academic courses to authorize their attendance verification</p>
  </div>
  <button type="button" class="btn btn-navy shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#enrolModal">
    <i class="bi bi-person-plus-fill me-1"></i> Enrol Student in Course
  </button>
</div>

<!-- Enrolments Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">Active Course Enrolments</h5>
    <span class="badge bg-secondary-subtle text-secondary"><?= count($enrolments) ?> records</span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr class="small text-muted">
          <th>COURSE</th>
          <th>ROLL NO</th>
          <th>STUDENT NAME</th>
          <th>ACADEMIC YEAR</th>
          <th>ENROLLED ON</th>
          <th>STATUS</th>
          <th class="text-end">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($enrolments)): ?>
          <tr><td colspan="7" class="text-center py-5 text-muted">No student enrolments registered yet.</td></tr>
        <?php else: ?>
          <?php foreach ($enrolments as $e): ?>
            <tr>
              <td>
                <span class="badge bg-navy font-monospace me-1"><?= e($e['course_code']) ?></span>
                <span class="fw-semibold text-dark"><?= e($e['course_name']) ?></span>
              </td>
              <td>
                <span class="badge bg-light text-navy border font-monospace">
                  <?= e($e['roll_number']) ?>
                </span>
              </td>
              <td class="fw-bold text-dark"><?= e($e['first_name'] . ' ' . $e['last_name']) ?></td>
              <td><?= e($e['academic_year']) ?></td>
              <td class="small text-muted"><?= formatDate($e['enrolled_at']) ?></td>
              <td>
                <?php if ($e['status'] === 'enrolled'): ?>
                  <span class="badge bg-success-subtle text-success border border-success">Enrolled</span>
                <?php else: ?>
                  <span class="badge bg-secondary"><?= ucfirst($e['status']) ?></span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <form action="<?= url('index.php?page=admin-enrolments') ?>" method="POST" class="d-inline" onsubmit="return confirm('Remove enrolment for <?= e($e['roll_number']) ?> in <?= e($e['course_code']) ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                  <input type="hidden" name="action" value="delete_enrolment">
                  <input type="hidden" name="enrolment_id" value="<?= $e['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" title="Drop Enrolment">
                    <i class="bi bi-trash"></i> Drop
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal: Enrol Student -->
<div class="modal fade" id="enrolModal" tabindex="-1" aria-labelledby="enrolModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=admin-enrolments') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="enrol">

        <div class="modal-header bg-navy text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="enrolModalLabel"><i class="bi bi-person-plus-fill me-2"></i> Enrol Student in Course</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <!-- Course Selection -->
          <div class="mb-3">
            <label for="modal_course_id" class="form-label small fw-semibold text-secondary">Course <span class="text-danger">*</span></label>
            <select class="form-select" id="modal_course_id" name="course_id" required>
              <option value="">-- Select Course --</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?> &bull; <?= e($c['course_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Student Selection -->
          <div class="mb-3">
            <label for="modal_student_id" class="form-label small fw-semibold text-secondary">Student <span class="text-danger">*</span></label>
            <select class="form-select" id="modal_student_id" name="student_id" required>
              <option value="">-- Select Student --</option>
              <?php foreach ($students as $s): ?>
                <option value="<?= $s['id'] ?>"><?= e($s['roll_number']) ?> &bull; <?= e($s['first_name'] . ' ' . $s['last_name']) ?> (<?= e($s['department']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Academic Year -->
          <div class="mb-3">
            <label for="academic_year" class="form-label small fw-semibold text-secondary">Academic Year <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="academic_year" name="academic_year" value="2026-2027" required>
          </div>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Enrol Student
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
