<?php
$pageTitle = "404 Page Not Found";
require_once __DIR__ . '/header.php';
?>
<div class="container text-center py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="display-1 fw-bold text-navy mb-3">404</div>
      <h2 class="fw-bold mb-3">Page Not Found</h2>
      <p class="text-muted mb-4">The page or endpoint you are attempting to access does not exist or has been relocated.</p>
      <a href="<?= url() ?>" class="btn btn-navy px-4 py-2">
        <i class="bi bi-house-door me-2"></i> Return to Homepage
      </a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
