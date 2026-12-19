<?php
/**
 * Admin Student Management View
 */
$pageTitle = "Manage Students";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Student Management</h1>
    <p class="text-muted mb-0 small">Enrol, configure, and maintain student accounts and cryptographic QR tokens</p>
  </div>
  <button type="button" class="btn btn-navy shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addStudentModal">
    <i class="bi bi-person-plus me-1"></i> Add New Student
  </button>
</div>

<!-- Search Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
  <div class="card-body p-3">
    <form method="GET" action="<?= url('index.php') ?>" class="row g-2 align-items-center">
      <input type="hidden" name="page" value="admin-students">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
          <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Search by Roll No, Name, or Department..." value="<?= e($search) ?>">
        </div>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-navy w-100 fw-semibold">Search</button>
      </div>
      <?php if (!empty($search)): ?>
        <div class="col-md-2">
          <a href="<?= url('index.php?page=admin-students') ?>" class="btn btn-outline-secondary w-100">Clear</a>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Students Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">All Registered Students</h5>
    <span class="badge bg-secondary-subtle text-secondary"><?= count($students) ?> students</span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr class="small text-muted">
          <th>ROLL NO</th>
          <th>STUDENT NAME</th>
          <th>EMAIL & USERNAME</th>
          <th>DEPARTMENT</th>
          <th>SEM / BATCH</th>
          <th>ENROLLED</th>
          <th>STATUS</th>
          <th class="text-end">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="8" class="text-center py-5 text-muted">No students found matching your criteria.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $stu): ?>
            <tr>
              <td>
                <span class="badge bg-light text-navy border font-monospace fs-6 px-2 py-1">
                  <?= e($stu['roll_number']) ?>
                </span>
              </td>
              <td>
                <div class="fw-bold text-dark"><?= e($stu['first_name'] . ' ' . $stu['last_name']) ?></div>
              </td>
              <td>
                <div class="small text-dark"><?= e($stu['email']) ?></div>
                <small class="text-muted font-monospace xs-text"><?= e($stu['username']) ?></small>
              </td>
              <td class="small"><?= e($stu['department']) ?></td>
              <td>
                <span class="badge bg-light text-dark border">Sem <?= e($stu['semester']) ?></span>
                <span class="text-muted xs-text d-block"><?= e($stu['batch']) ?></span>
              </td>
              <td>
                <span class="badge bg-primary-subtle text-primary"><?= $stu['enrolled_count'] ?> courses</span>
              </td>
              <td>
                <?php if ($stu['status'] === 'active'): ?>
                  <span class="badge bg-success">Active</span>
                <?php else: ?>
                  <span class="badge bg-danger text-uppercase"><?= e($stu['status']) ?></span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <form action="<?= url('index.php?page=admin-students') ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete student <?= e($stu['roll_number']) ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                  <input type="hidden" name="action" value="delete_student">
                  <input type="hidden" name="student_id" value="<?= $stu['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Student">
                    <i class="bi bi-trash"></i>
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

<!-- Modal: Add Student -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=admin-students') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="add_student">

        <div class="modal-header bg-navy text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="addStudentModalLabel"><i class="bi bi-person-plus me-2"></i> Add New Student</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="roll_number" class="form-label small fw-semibold text-secondary">Roll Number <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="roll_number" name="roll_number" placeholder="e.g. CS2024-006" required>
            </div>
            <div class="col-md-6">
              <label for="username" class="form-label small fw-semibold text-secondary">Username (Login ID) <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="username" name="username" placeholder="e.g. roll.cs06" required>
            </div>
            <div class="col-md-6">
              <label for="first_name" class="form-label small fw-semibold text-secondary">First Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="first_name" name="first_name" placeholder="e.g. Diya" required>
            </div>
            <div class="col-md-6">
              <label for="last_name" class="form-label small fw-semibold text-secondary">Last Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="last_name" name="last_name" placeholder="e.g. Mehta" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label small fw-semibold text-secondary">Email Address <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="email" name="email" placeholder="e.g. diya.mehta@student.college.edu" required>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label small fw-semibold text-secondary">Default Password <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="password" name="password" value="Student@123" required>
            </div>
            <div class="col-md-4">
              <label for="department" class="form-label small fw-semibold text-secondary">Department <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="department" name="department" value="Computer Science & Engineering" required>
            </div>
            <div class="col-md-4">
              <label for="semester" class="form-label small fw-semibold text-secondary">Semester <span class="text-danger">*</span></label>
              <input type="number" class="form-control" id="semester" name="semester" value="5" min="1" max="8" required>
            </div>
            <div class="col-md-4">
              <label for="batch" class="form-label small fw-semibold text-secondary">Academic Batch <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="batch" name="batch" value="2024-2028" required>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Register Student
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
