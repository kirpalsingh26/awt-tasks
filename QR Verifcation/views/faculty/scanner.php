<?php
/**
 * Faculty Camera-Based QR Code Scanner Interface
 * Airport Boarding-Pass Verification HUD
 */
$pageTitle = "QR Attendance Scanner";
$extraCss = '<link rel="stylesheet" href="' . url('assets/css/scanner.css') . '">';
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Scanner Top Bar & Session Selection -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">
      <i class="bi bi-camera-video me-2 text-primary"></i> Attendance Verification Scanner
    </h1>
    <p class="text-muted mb-0 small">
      Airport boarding-pass verification terminal with 6-step server-side cryptographic authentication
    </p>
  </div>

  <div class="d-flex align-items-center gap-2 mt-3 mt-md-0">
    <!-- Active Session Selector -->
    <div class="input-group">
      <span class="input-group-text bg-navy text-white border-0 fw-semibold small">
        <i class="bi bi-broadcast me-1"></i> Session
      </span>
      <select class="form-select form-select-sm fw-semibold" id="sessionSelect" onchange="location.href='<?= url('index.php?page=faculty-scanner') ?>&session_id=' + this.value;">
        <?php if (empty($activeSessions)): ?>
          <option value="">-- No Active Sessions Found --</option>
        <?php else: ?>
          <?php foreach ($activeSessions as $as): ?>
            <option value="<?= $as['id'] ?>" <?= ($currentSession && $currentSession['id'] == $as['id']) ? 'selected' : '' ?>>
              <?= e($as['course_code']) ?>: <?= e($as['title']) ?> (<?= formatTime($as['start_time']) ?>-<?= formatTime($as['end_time']) ?>)
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>

    <a href="<?= url('index.php?page=faculty-sessions') ?>" class="btn btn-outline-secondary btn-sm text-nowrap" title="Manage Sessions">
      <i class="bi bi-plus-lg"></i>
    </a>
  </div>
</div>

<?php if (!$currentSession): ?>
  <!-- Warning: No Session Selected -->
  <div class="alert alert-warning border-0 shadow-sm rounded-4 p-4 text-center">
    <i class="bi bi-exclamation-triangle-fill fs-1 text-warning d-block mb-2"></i>
    <h4 class="fw-bold">No Active Attendance Session Selected</h4>
    <p class="text-muted mb-3">To start scanning student QR codes, you must create and activate an attendance session.</p>
    <a href="<?= url('index.php?page=faculty-sessions') ?>" class="btn btn-navy px-4 fw-semibold">
      <i class="bi bi-calendar-plus me-2"></i> Open Session Manager & Activate a Session
    </a>
  </div>
<?php else: ?>

  <!-- Session Information HUD Card -->
  <div class="card border-0 shadow-sm rounded-4 mb-4 bg-navy text-white overflow-hidden">
    <div class="card-body p-3 p-md-4">
      <div class="row align-items-center g-3">
        <div class="col-md-7">
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-success px-2 py-1"><i class="bi bi-record-fill me-1 blink"></i> ACTIVE NOW</span>
            <span class="badge bg-white text-navy fw-bold font-monospace"><?= e($currentSession['course_code']) ?></span>
            <span class="text-white-50 small">&bull; <?= e($currentSession['department'] ?? 'Dept of CSE') ?></span>
          </div>
          <h4 class="fw-bold mb-1 text-white"><?= e($currentSession['title']) ?></h4>
          <div class="text-white-50 small d-flex flex-wrap gap-3">
            <span><i class="bi bi-calendar3 me-1"></i> <?= formatDate($currentSession['session_date']) ?></span>
            <span><i class="bi bi-clock me-1"></i> <?= formatTime($currentSession['start_time']) ?> - <?= formatTime($currentSession['end_time']) ?></span>
            <span><i class="bi bi-person me-1"></i> Prof. <?= e($facultyProfile['first_name'] . ' ' . $facultyProfile['last_name']) ?></span>
          </div>
        </div>

        <div class="col-md-5 text-md-end">
          <div class="d-inline-flex gap-3 text-center bg-white bg-opacity-10 p-2 px-3 rounded-3">
            <div>
              <span class="text-white-50 xs-text text-uppercase d-block">Enrolled</span>
              <strong class="fs-5 text-white"><?= $currentSession['total_enrolled'] ?></strong>
            </div>
            <div class="vr bg-white opacity-25"></div>
            <div>
              <span class="text-white-50 xs-text text-uppercase d-block">Marked</span>
              <strong class="fs-5 text-warning"><?= $currentSession['attendance_count'] ?></strong>
            </div>
            <div class="vr bg-white opacity-25"></div>
            <div>
              <span class="text-white-50 xs-text text-uppercase d-block">Rate</span>
              <?php 
                $rate = $currentSession['total_enrolled'] > 0 ? round(($currentSession['attendance_count'] / $currentSession['total_enrolled']) * 100) : 0;
              ?>
              <strong class="fs-5 text-success"><?= $rate ?>%</strong>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Scanner Grid: Viewport on Left, Stats & Feed on Right -->
  <div class="row g-4 mb-4">
    
    <!-- LEFT COLUMN: Camera Scanner & Viewport -->
    <div class="col-lg-6 col-xl-7">
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
        <div class="card-header bg-dark text-white border-0 py-3 d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center">
            <span class="me-2 text-danger blink"><i class="bi bi-circle-fill"></i></span>
            <span class="fw-bold tracking-tight">Camera Feed (Auto-Scan)</span>
          </div>
          <div class="d-flex gap-2 align-items-center">
            <button type="button" id="btnToggleAudio" class="btn btn-sm btn-outline-light">
              <i class="bi bi-volume-up-fill me-1"></i> Audio On
            </button>
            <span id="statusPill" class="status-pill ready">READY</span>
          </div>
        </div>

        <div class="card-body p-0 position-relative">
          <!-- Viewport Wrapper -->
          <div class="scanner-viewport-wrapper">
            <!-- Html5Qrcode video renders inside this element -->
            <div id="qr-reader"></div>

            <!-- Animated Laser Scan Line -->
            <div id="scannerLaser" class="scanner-laser"></div>

            <!-- Reticle / Target Box -->
            <div id="scannerReticle" class="scanner-reticle-box" style="display: none;">
              <div class="reticle-corner corner-tl"></div>
              <div class="reticle-corner corner-tr"></div>
              <div class="reticle-corner corner-bl"></div>
              <div class="reticle-corner corner-br"></div>
            </div>

            <!-- Stopped State Placeholder -->
            <div id="scannerPlaceholder" class="scanner-placeholder">
              <div class="icon-wrapper">
                <i class="bi bi-camera-video fs-1 text-primary"></i>
              </div>
              <h5 class="fw-bold text-white mb-2">Camera is Inactive</h5>
              <p class="text-secondary small mb-3">Click the "Start Camera" button below to initiate high-speed QR barcode detection.</p>
              <button type="button" id="btnStartCamera" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
                <i class="bi bi-camera-fill me-2"></i> Start Camera
              </button>
              <button type="button" id="btnStopCamera" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm d-none">
                <i class="bi bi-stop-circle-fill me-2"></i> Stop Camera
              </button>
            </div>

            <!-- Instant Verification Result Overlay (Boarding Pass Style) -->
            <div id="verificationOverlay" class="verification-card-overlay">
              <!-- Dynamically populated by assets/js/scanner.js -->
            </div>
          </div>
        </div>

        <!-- Controls Footer -->
        <div class="card-footer bg-light border-0 p-3 d-flex justify-content-between align-items-center">
          <small class="text-muted xs-text">
            <i class="bi bi-shield-check text-success me-1"></i> 6-Step Verification Engine Active &bull; Sub-100ms Response
          </small>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="startScanner()">
              <i class="bi bi-arrow-repeat me-1"></i> Reset Viewport
            </button>
          </div>
        </div>
      </div>

      <!-- Manual Token Entry Card (Required Fallback) -->
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 py-3">
          <h6 class="card-title mb-0 fw-bold text-navy">
            <i class="bi bi-keyboard me-2"></i> Manual Token Entry Fallback
          </h6>
        </div>
        <div class="card-body pt-0">
          <form id="manualTokenForm" class="row g-2">
            <div class="col-md-9">
              <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-upc-scan"></i></span>
                <input type="text" class="form-control border-start-0 font-monospace" id="manualTokenInput" 
                       placeholder="e.g. QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a" required autocomplete="off">
              </div>
            </div>
            <div class="col-md-3">
              <button type="submit" class="btn btn-navy w-100 fw-semibold">
                <i class="bi bi-check-circle me-1"></i> Verify
              </button>
            </div>
          </form>
          <div class="mt-2 text-muted xs-text">
            <i class="bi bi-info-circle me-1"></i> If a student's mobile screen is damaged, paste or type their unique verification token manually.
          </div>
        </div>
      </div>
    </div>

    <!-- RIGHT COLUMN: Live Session Metrics & Scan Feed -->
    <div class="col-lg-6 col-xl-5">
      
      <!-- Live Metrics Counters -->
      <div class="row g-2 mb-3">
        <div class="col-3">
          <div class="card border-0 shadow-sm rounded-3 text-center py-2 bg-light">
            <small class="text-muted xs-text fw-bold">TOTAL</small>
            <h4 class="fw-bold mb-0 text-dark" id="countTotal">0</h4>
          </div>
        </div>
        <div class="col-3">
          <div class="card border-0 shadow-sm rounded-3 text-center py-2 bg-success-subtle border-start border-4 border-success">
            <small class="text-success xs-text fw-bold">VERIFIED</small>
            <h4 class="fw-bold mb-0 text-success" id="countVerified">0</h4>
          </div>
        </div>
        <div class="col-3">
          <div class="card border-0 shadow-sm rounded-3 text-center py-2 bg-warning-subtle border-start border-4 border-warning">
            <small class="text-warning xs-text fw-bold">DUPLICATE</small>
            <h4 class="fw-bold mb-0 text-warning" id="countDuplicate">0</h4>
          </div>
        </div>
        <div class="col-3">
          <div class="card border-0 shadow-sm rounded-3 text-center py-2 bg-danger-subtle border-start border-4 border-danger">
            <small class="text-danger xs-text fw-bold">REJECTED</small>
            <h4 class="fw-bold mb-0 text-danger" id="countRejected">0</h4>
          </div>
        </div>
      </div>

      <!-- Real-Time Scanned Students Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0 fw-bold text-navy">
            <i class="bi bi-list-check me-2"></i> Session Scans Feed
          </h5>
          <span class="badge bg-secondary-subtle text-secondary small">Real-Time</span>
        </div>

        <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light sticky-top">
              <tr class="small text-muted">
                <th>STUDENT</th>
                <th>RESULT</th>
                <th>TIMESTAMP</th>
              </tr>
            </thead>
            <tbody id="recentScansBody">
              <?php if (empty($recentScans)): ?>
                <tr id="emptyScanRow"><td colspan="3" class="text-center py-4 text-muted small">No scans recorded yet for this session. Start scanning above!</td></tr>
              <?php else: ?>
                <?php foreach ($recentScans as $rs): ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= e($rs['first_name'] . ' ' . $rs['last_name']) ?></div>
                      <small class="text-muted font-monospace xs-text"><?= e($rs['roll_number']) ?></small>
                    </td>
                    <td><span class="badge bg-success">VERIFIED</span></td>
                    <td class="small text-muted"><?= formatTime($rs['verified_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="card-footer bg-light border-0 p-3 text-center">
          <a href="<?= url('index.php?page=faculty-reports', ['course_id' => $currentSession['course_id'], 'session_id' => $currentSession['id']]) ?>" class="btn btn-outline-primary btn-sm fw-semibold">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Open Full Session Report & Export CSV
          </a>
        </div>
      </div>

    </div>
  </div>

<?php endif; ?>

<!-- HTML5-QRCode Library: Local Offline Engine + CDN Fallback -->
<script src="<?= url('assets/js/html5-qrcode.min.js') ?>"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<!-- Dedicated Scanner Engine Script -->
<script src="<?= url('assets/js/scanner.js') ?>"></script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
