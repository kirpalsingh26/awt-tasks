<?php
$pageTitle = "403 Forbidden Access";
require_once __DIR__ . '/header.php';
?>
<div class="container text-center py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="display-1 fw-bold text-danger mb-3"><i class="bi bi-shield-x"></i> 403</div>
      <h2 class="fw-bold mb-3">Access Denied</h2>
      <p class="text-muted mb-4">You do not possess the required role permissions to view this resource. Role-Based Access Control (RBAC) enforced.</p>
      <a href="<?= url() ?>" class="btn btn-navy px-4 py-2">
        <i class="bi bi-arrow-left me-2"></i> Go Back
      </a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
