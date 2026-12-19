<?php
/**
 * Student QR Code Identification Card View
 */
$pageTitle = "My QR Code";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Digital Attendance Pass</h1>
    <p class="text-muted mb-0 small">Personal QR code with 256-bit cryptographic verification signature</p>
  </div>
  <div class="btn-toolbar mb-2 mb-md-0 gap-2">
    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#regenerateModal">
      <i class="bi bi-arrow-repeat me-1"></i> Regenerate Token
    </button>
  </div>
</div>

<div class="row justify-content-center mb-5">
  <!-- ID Card Column -->
  <div class="col-md-8 col-lg-6 col-xl-5">
    
    <!-- Printable / Saveable Digital Student Pass Card -->
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden text-center id-badge-card bg-white" id="printableCard">
      <!-- Card Header -->
      <div class="card-header bg-navy text-white py-3 border-0">
        <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
          <i class="bi bi-mortarboard-fill fs-5 text-warning"></i>
          <span class="fw-bold tracking-tight text-uppercase small"><?= APP_INSTITUTION ?></span>
        </div>
        <div class="xs-text text-white-50">STUDENT ATTENDANCE IDENTIFICATION CARD</div>
      </div>

      <!-- Card Body -->
      <div class="card-body p-4">
        <!-- Avatar & Name -->
        <div class="avatar-circle-lg bg-navy text-white fw-bold fs-3 mx-auto mb-2 shadow-sm">
          <?= strtoupper(substr($studentProfile['first_name'], 0, 1)) ?>
        </div>
        <h4 class="fw-bold text-navy mb-0"><?= e($studentProfile['first_name'] . ' ' . $studentProfile['last_name']) ?></h4>
        <div class="badge bg-light text-navy border font-monospace fs-6 px-3 py-1 my-2">
          <?= e($studentProfile['roll_number']) ?>
        </div>

        <div class="text-muted small mb-3">
          <?= e($studentProfile['department']) ?> &bull; Semester <?= e($studentProfile['semester']) ?><br>
          <span class="text-secondary">Batch: <?= e($studentProfile['batch']) ?></span>
        </div>

        <!-- The Vector QR Code Container -->
        <div class="p-3 bg-white border border-2 rounded-4 shadow-sm d-inline-block mb-3 qr-display-box">
          <img src="<?= $qrDataUri ?>" alt="Student QR Verification Token" class="img-fluid" style="width: 240px; height: 240px;">
        </div>

        <!-- Token Information -->
        <div class="bg-light p-2 rounded-3 border mb-3">
          <small class="text-muted d-block xs-text text-uppercase fw-bold">Verification Token (Manual Fallback)</small>
          <code class="text-navy small font-monospace user-select-all"><?= e($plainToken) ?></code>
        </div>

        <span class="badge bg-success-subtle text-success border border-success px-3 py-1 xs-text">
          <i class="bi bi-shield-check me-1"></i> Cryptographically Signed Token
        </span>
      </div>

      <!-- Card Footer Actions -->
      <div class="card-footer bg-light border-0 p-3">
        <div class="row g-2">
          <div class="col-6">
            <a href="<?= url('index.php?page=download-qr', ['format' => 'png']) ?>" class="btn btn-navy w-100 fw-semibold btn-sm py-2">
              <i class="bi bi-download me-1"></i> Save PNG
            </a>
          </div>
          <div class="col-6">
            <a href="<?= url('index.php?page=download-qr', ['format' => 'svg']) ?>" class="btn btn-outline-navy w-100 fw-semibold btn-sm py-2">
              <i class="bi bi-filetype-svg me-1"></i> Save SVG
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Security & Instruction Notice -->
    <div class="card border-0 shadow-sm rounded-4 mt-4 bg-light">
      <div class="card-body p-3">
        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-shield-lock-fill text-primary me-2"></i> How Your QR Code Works</h6>
        <ul class="text-muted small ps-3 mb-0">
          <li><strong>Privacy Preserving:</strong> Your QR code contains only a random cryptographic token, not your personal details or password.</li>
          <li><strong>Secure Storage:</strong> The university database stores only a one-way SHA-256 hash of your token.</li>
          <li><strong>Quick Scanning:</strong> Show this screen to your professor during lecture or lab sessions to record your attendance instantly.</li>
          <li><strong>Offline Usable:</strong> You can download and save the PNG image to your mobile gallery for scanning without an active internet connection!</li>
        </ul>
      </div>
    </div>

  </div>
</div>

<!-- Modal: Confirm Token Regeneration -->
<div class="modal fade" id="regenerateModal" tabindex="-1" aria-labelledby="regenerateModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <form action="<?= url('index.php?page=student-qr') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="action" value="regenerate_qr">

        <div class="modal-header bg-danger text-white border-0 py-3">
          <h5 class="modal-title fw-bold" id="regenerateModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i> Regenerate QR Token</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4 text-center">
          <div class="text-danger fs-1 mb-2"><i class="bi bi-shield-exclamation"></i></div>
          <h5 class="fw-bold">Are you sure you want to regenerate?</h5>
          <p class="text-muted small">
            Regenerating your token will <strong>immediately revoke and deactivate</strong> all your existing QR codes and printed ID cards. Any previously saved screenshots will no longer work for attendance.
          </p>
        </div>

        <div class="modal-footer bg-light border-0 py-3">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger px-4 fw-semibold">
            <i class="bi bi-check-circle me-1"></i> Yes, Generate New Token
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
