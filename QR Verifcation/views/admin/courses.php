<?php
/**
 * Admin Course Management View
 */
$pageTitle = "Manage Courses";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Course Management</h1>
    <p class="text-muted mb-0 small">Curriculum structure, credit allocations, and faculty assignments</p>
  </div>
  <button type="button" class="btn btn-navy shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addCourseModal">
    <i class="bi bi-journal-plus me-1"></i> Add New Course
  </button>
</div>

<!-- Courses Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">All Curriculum Courses</h5>
    <span class="badge bg-secondary-subtle text-secondary"><?= count($courses) ?> courses</span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr class="small text-muted">
          <th>CODE</th>
          <th>COURSE NAME</th>
          <th>DEPARTMENT</th>
          <th>CREDITS & SEM</th>
          <th>ASSIGNED FACULTY</th>
          <th>ENROLLED</th>
          <th class="text-end">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($courses)): ?>
          <tr><td colspan="7" class="text-center py-5 text-muted">No courses registered. Click "Add New Course" to create one.</td></tr>
        <?php else: ?>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td>
                <span class="badge bg-navy font-monospace fs-6 px-2 py-1">
                  <?= e($c['course_code']) ?>
                </span>
              </td>
              <td>
                <div class="fw-bold text-dark"><?= e($c['course_name']) ?></div>
                <small class="text-muted text-truncate d-inline-block" style="max-width: 250px;"><?= e($c['description'] ?? '') ?></small>
              </td>
              <td class="small"><?= e($c['department']) ?></td>
              <td>
                <span class="badge bg-light text-dark border"><?= e($c['credits']) ?> Credits</span>
                <span class="badge bg-secondary-subtle text-secondary ms-1">Sem <?= e($c['semester']) ?></span>
              </td>
              <td>
                <?php if (!empty($c['faculty_names'])): ?>
                  <span class="fw-semibold text-navy"><i class="bi bi-person-check me-1 text-success"></i> <?= e($c['faculty_names']) ?></span>
                <?php else: ?>
                  <span class="text-muted fst-italic small">No faculty assigned</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge bg-primary-subtle text-primary"><?= $c['enrolled_count'] ?> students</span>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-outline-primary btn-sm me-1" 
                        data-bs-toggle="modal" data-bs-target="#assignFacultyModal" 
                        onclick="setAssignCourse(<?= $c['id'] ?>, '<?= e($c['course_code']) ?>: <?= e($c['course_name']) ?>')">
                  <i class="bi bi-person-gear"></i> Assign
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal: Add Course -->
<div class="modal fade" id="addCourseModal" tabindex="-1" aria-labelledby="addCourseModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=admin-courses') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="add_course">

        <div class="modal-header bg-navy text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="addCourseModalLabel"><i class="bi bi-journal-plus me-2"></i> Add New Course</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <div class="mb-3">
            <label for="course_code" class="form-label small fw-semibold text-secondary">Course Code <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="course_code" name="course_code" placeholder="e.g. CS504" required>
          </div>
          <div class="mb-3">
            <label for="course_name" class="form-label small fw-semibold text-secondary">Course Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="course_name" name="course_name" placeholder="e.g. Cloud Computing & Distributed Systems" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label for="credits" class="form-label small fw-semibold text-secondary">Credits <span class="text-danger">*</span></label>
              <input type="number" class="form-control" id="credits" name="credits" value="4" min="1" max="6" required>
            </div>
            <div class="col-6">
              <label for="semester" class="form-label small fw-semibold text-secondary">Semester <span class="text-danger">*</span></label>
              <input type="number" class="form-control" id="semester" name="semester" value="5" min="1" max="8" required>
            </div>
          </div>
          <div class="mb-3">
            <label for="department" class="form-label small fw-semibold text-secondary">Department <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="department" name="department" value="Computer Science & Engineering" required>
          </div>
          <div class="mb-3">
            <label for="faculty_id" class="form-label small fw-semibold text-secondary">Primary Faculty Instructor (Optional)</label>
            <select class="form-select" id="faculty_id" name="faculty_id">
              <option value="">-- Assign Faculty Later --</option>
              <?php foreach ($facultyList as $fac): ?>
                <option value="<?= $fac['id'] ?>"><?= e($fac['first_name'] . ' ' . $fac['last_name']) ?> (<?= e($fac['faculty_id']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Save Course
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Assign Faculty -->
<div class="modal fade" id="assignFacultyModal" tabindex="-1" aria-labelledby="assignFacultyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=admin-courses') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="assign_faculty">
        <input type="hidden" name="course_id" id="assign_course_id">

        <div class="modal-header bg-navy text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="assignFacultyModalLabel"><i class="bi bi-person-gear me-2"></i> Assign Faculty to Course</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Selected Course</label>
            <input type="text" class="form-control bg-light" id="assign_course_name" readonly>
          </div>
          <div class="mb-3">
            <label for="modal_faculty_id" class="form-label small fw-semibold text-secondary">Faculty Instructor <span class="text-danger">*</span></label>
            <select class="form-select" id="modal_faculty_id" name="faculty_id" required>
              <option value="">-- Select Faculty --</option>
              <?php foreach ($facultyList as $fac): ?>
                <option value="<?= $fac['id'] ?>"><?= e($fac['first_name'] . ' ' . $fac['last_name']) ?> (<?= e($fac['designation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Confirm Assignment
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function setAssignCourse(id, name) {
  document.getElementById('assign_course_id').value = id;
  document.getElementById('assign_course_name').value = name;
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
