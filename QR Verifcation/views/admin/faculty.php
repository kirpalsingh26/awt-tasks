<?php
/**
 * Admin Faculty Management View
 */
$pageTitle = "Manage Faculty";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Faculty Management</h1>
    <p class="text-muted mb-0 small">Register and oversee academic teaching staff and course instructors</p>
  </div>
  <button type="button" class="btn btn-navy shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
    <i class="bi bi-person-badge me-1"></i> Add New Faculty
  </button>
</div>

<!-- Faculty Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">All Faculty Members</h5>
    <span class="badge bg-secondary-subtle text-secondary"><?= count($facultyList) ?> faculty</span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr class="small text-muted">
          <th>FACULTY ID</th>
          <th>NAME</th>
          <th>DESIGNATION</th>
          <th>DEPARTMENT</th>
          <th>EMAIL & PHONE</th>
          <th>ASSIGNED COURSES</th>
          <th class="text-end">ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($facultyList)): ?>
          <tr><td colspan="7" class="text-center py-5 text-muted">No faculty members registered.</td></tr>
        <?php else: ?>
          <?php foreach ($facultyList as $fac): ?>
            <tr>
              <td>
                <span class="badge bg-light text-navy border font-monospace fs-6 px-2 py-1">
                  <?= e($fac['faculty_id']) ?>
                </span>
              </td>
              <td>
                <div class="fw-bold text-dark"><?= e($fac['first_name'] . ' ' . $fac['last_name']) ?></div>
                <small class="text-muted font-monospace xs-text"><?= e($fac['username']) ?></small>
              </td>
              <td><span class="badge bg-primary-subtle text-primary"><?= e($fac['designation']) ?></span></td>
              <td class="small"><?= e($fac['department']) ?></td>
              <td>
                <div class="small text-dark"><?= e($fac['email']) ?></div>
                <small class="text-muted"><?= e($fac['phone'] ?? 'N/A') ?></small>
              </td>
              <td>
                <span class="badge bg-secondary-subtle text-secondary"><?= $fac['assigned_courses_count'] ?> courses</span>
              </td>
              <td class="text-end">
                <form action="<?= url('index.php?page=admin-faculty') ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this faculty member?');">
                  <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                  <input type="hidden" name="action" value="delete_faculty">
                  <input type="hidden" name="faculty_id" value="<?= $fac['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Faculty">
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

<!-- Modal: Add Faculty -->
<div class="modal fade" id="addFacultyModal" tabindex="-1" aria-labelledby="addFacultyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=admin-faculty') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="add_faculty">

        <div class="modal-header bg-navy text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="addFacultyModalLabel"><i class="bi bi-person-badge me-2"></i> Add Faculty Member</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="faculty_id" class="form-label small fw-semibold text-secondary">Faculty Code / Employee ID <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="faculty_id" name="faculty_id" placeholder="e.g. FAC-CS-103" required>
            </div>
            <div class="col-md-6">
              <label for="username" class="form-label small fw-semibold text-secondary">Username (Login ID) <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="username" name="username" placeholder="e.g. prof.mehta" required>
            </div>
            <div class="col-md-6">
              <label for="first_name" class="form-label small fw-semibold text-secondary">First Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="first_name" name="first_name" placeholder="e.g. Sanjay" required>
            </div>
            <div class="col-md-6">
              <label for="last_name" class="form-label small fw-semibold text-secondary">Last Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="last_name" name="last_name" placeholder="e.g. Mehta" required>
            </div>
            <div class="col-md-6">
              <label for="designation" class="form-label small fw-semibold text-secondary">Designation <span class="text-danger">*</span></label>
              <select class="form-select" id="designation" name="designation" required>
                <option value="Professor">Professor</option>
                <option value="Associate Professor" selected>Associate Professor</option>
                <option value="Assistant Professor">Assistant Professor</option>
                <option value="Head of Department">Head of Department</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="department" class="form-label small fw-semibold text-secondary">Department <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="department" name="department" value="Computer Science & Engineering" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label small fw-semibold text-secondary">Email Address <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="email" name="email" placeholder="e.g. s.mehta@college.edu" required>
            </div>
            <div class="col-md-6">
              <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number</label>
              <input type="text" class="form-control" id="phone" name="phone" placeholder="+91 98765 00000">
            </div>
            <div class="col-md-12">
              <label for="password" class="form-label small fw-semibold text-secondary">Default Password <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="password" name="password" value="Faculty@123" required>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Register Faculty
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
