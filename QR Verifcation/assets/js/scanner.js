/**
 * Advanced Airport Boarding-Pass Style Camera QR Scanner
 * Powered by Html5Qrcode & Web Audio API
 */

(function () {
  'use strict';

  // DOM Elements
  const readerElementId = 'qr-reader';
  const startBtn = document.getElementById('btnStartCamera');
  const stopBtn = document.getElementById('btnStopCamera');
  const placeholder = document.getElementById('scannerPlaceholder');
  const reticle = document.getElementById('scannerReticle');
  const laser = document.getElementById('scannerLaser');
  const statusPill = document.getElementById('statusPill');
  const sessionSelect = document.getElementById('sessionSelect');
  const resultOverlay = document.getElementById('verificationOverlay');
  const recentScansBody = document.getElementById('recentScansBody');
  const audioToggleBtn = document.getElementById('btnToggleAudio');

  // Manual Token Elements
  const manualTokenForm = document.getElementById('manualTokenForm');
  const manualTokenInput = document.getElementById('manualTokenInput');

  // Stats Counters
  const countTotalEl = document.getElementById('countTotal');
  const countVerifiedEl = document.getElementById('countVerified');
  const countDuplicateEl = document.getElementById('countDuplicate');
  const countRejectedEl = document.getElementById('countRejected');

  let countTotal = 0;
  let countVerified = 0;
  let countDuplicate = 0;
  let countRejected = 0;

  // Scanner State
  let html5QrCode = null;
  let isScanning = false;
  let isProcessing = false;
  let audioEnabled = localStorage.getItem('qr_audio_enabled') !== 'false'; // default true

  // ---------------------------------------------------------------------------
  // 1. Audio Feedback Engine (Web Audio API - Zero External Audio Files)
  // ---------------------------------------------------------------------------
  const AudioEngine = {
    ctx: null,

    init() {
      if (!this.ctx && (window.AudioContext || window.webkitAudioContext)) {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        this.ctx = new AudioCtx();
      }
    },

    play(type) {
      if (!audioEnabled) return;
      try {
        this.init();
        if (!this.ctx) return;
        if (this.ctx.state === 'suspended') {
          this.ctx.resume();
        }

        const now = this.ctx.currentTime;

        if (type === 'success') {
          // Pleasant high double chime (C6 -> E6 major chord)
          const osc1 = this.ctx.createOscillator();
          const osc2 = this.ctx.createOscillator();
          const gain = this.ctx.createGain();

          osc1.type = 'sine';
          osc1.frequency.setValueAtTime(523.25, now); // C5
          osc1.frequency.exponentialRampToValueAtTime(1046.5, now + 0.15); // C6

          osc2.type = 'sine';
          osc2.frequency.setValueAtTime(659.25, now + 0.08); // E5
          osc2.frequency.exponentialRampToValueAtTime(1318.5, now + 0.22); // E6

          gain.gain.setValueAtTime(0.2, now);
          gain.gain.exponentialRampToValueAtTime(0.001, now + 0.4);

          osc1.connect(gain);
          osc2.connect(gain);
          gain.connect(this.ctx.destination);

          osc1.start(now);
          osc1.stop(now + 0.25);
          osc2.start(now + 0.08);
          osc2.stop(now + 0.4);

        } else if (type === 'duplicate') {
          // Double mid-tone warning chime (Amber tone)
          const osc = this.ctx.createOscillator();
          const gain = this.ctx.createGain();

          osc.type = 'triangle';
          osc.frequency.setValueAtTime(440, now); // A4
          osc.frequency.setValueAtTime(349.23, now + 0.12); // F4

          gain.gain.setValueAtTime(0.25, now);
          gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);

          osc.connect(gain);
          gain.connect(this.ctx.destination);

          osc.start(now);
          osc.stop(now + 0.35);

        } else {
          // Danger / Invalid Buzz (Low square wave alert)
          const osc = this.ctx.createOscillator();
          const gain = this.ctx.createGain();

          osc.type = 'sawtooth';
          osc.frequency.setValueAtTime(180, now);
          osc.frequency.linearRampToValueAtTime(120, now + 0.25);

          gain.gain.setValueAtTime(0.3, now);
          gain.gain.exponentialRampToValueAtTime(0.001, now + 0.3);

          osc.connect(gain);
          gain.connect(this.ctx.destination);

          osc.start(now);
          osc.stop(now + 0.3);
        }
      } catch (e) {
        console.warn('Audio playback error:', e);
      }
    }
  };

  // Update Audio Toggle Button UI
  function updateAudioButton() {
    if (!audioToggleBtn) return;
    if (audioEnabled) {
      audioToggleBtn.innerHTML = '<i class="bi bi-volume-up-fill me-1"></i> Audio On';
      audioToggleBtn.className = 'btn btn-sm btn-outline-light';
    } else {
      audioToggleBtn.innerHTML = '<i class="bi bi-volume-mute-fill me-1"></i> Audio Off';
      audioToggleBtn.className = 'btn btn-sm btn-outline-secondary';
    }
  }

  audioToggleBtn?.addEventListener('click', function () {
    audioEnabled = !audioEnabled;
    localStorage.setItem('qr_audio_enabled', audioEnabled);
    updateAudioButton();
    if (audioEnabled) AudioEngine.play('success');
  });

  updateAudioButton();

  // ---------------------------------------------------------------------------
  // 2. Camera QR Scanner Initialization
  // ---------------------------------------------------------------------------
  async function startScanner() {
    if (typeof Html5Qrcode === 'undefined') {
      alert('QR Scanner library is loading. Please check your internet connection or reload.');
      return;
    }

    const sessionId = sessionSelect ? sessionSelect.value : null;
    if (!sessionId) {
      alert('Please select an active attendance session first.');
      return;
    }

    try {
      if (!html5QrCode) {
        html5QrCode = new Html5Qrcode(readerElementId);
      }

      placeholder.style.display = 'none';
      reticle.style.display = 'block';
      laser.classList.add('active');

      statusPill.textContent = 'SCANNING';
      statusPill.className = 'status-pill scanning';

      startBtn.classList.add('d-none');
      stopBtn.classList.remove('d-none');

      const config = {
        fps: 15,
        qrbox: { width: 240, height: 240 },
        aspectRatio: 1.0
      };

      await html5QrCode.start(
        { facingMode: 'environment' },
        config,
        onScanSuccess,
        onScanFailure
      );

      isScanning = true;
    } catch (err) {
      console.error('Camera start error:', err);
      // Fallback: try camera selection by device ID or alert permission issue
      placeholder.style.display = 'block';
      reticle.style.display = 'none';
      laser.classList.remove('active');
      statusPill.textContent = 'CAMERA ERROR';
      statusPill.className = 'status-pill ready';
      startBtn.classList.remove('d-none');
      stopBtn.classList.add('d-none');

      alert(
        'Unable to access camera. Please ensure camera permissions are granted in your browser, or use the Manual Token Entry option below.'
      );
    }
  }

  async function stopScanner() {
    if (html5QrCode && isScanning) {
      try {
        await html5QrCode.stop();
        html5QrCode.clear();
      } catch (err) {
        console.warn('Stop error:', err);
      }
    }

    isScanning = false;
    placeholder.style.display = 'block';
    reticle.style.display = 'none';
    laser.classList.remove('active');

    statusPill.textContent = 'READY';
    statusPill.className = 'status-pill ready';

    startBtn.classList.remove('d-none');
    stopBtn.classList.add('d-none');
  }

  startBtn?.addEventListener('click', startScanner);
  stopBtn?.addEventListener('click', stopScanner);

  // Scan Failure Handler (silent - called every frame without QR)
  function onScanFailure(error) {
    // Normal frame scanning tick, no log spam needed
  }

  // ---------------------------------------------------------------------------
  // 3. Scan Success -> Backend AJAX Verification Pipeline
  // ---------------------------------------------------------------------------
  function onScanSuccess(decodedText) {
    if (isProcessing) return; // Prevent multiple scans during verification or cooldown
    processTokenVerification(decodedText, 'qr_scan');
  }

  // Manual Token Form Submission
  manualTokenForm?.addEventListener('submit', function (e) {
    e.preventDefault();
    const token = manualTokenInput.value.trim();
    if (!token) return;
    processTokenVerification(token, 'manual_token');
    manualTokenInput.value = '';
  });

  async function processTokenVerification(rawToken, method) {
    const sessionId = sessionSelect ? sessionSelect.value : null;
    if (!sessionId) {
      alert('Please select an attendance session first.');
      return;
    }

    isProcessing = true;
    statusPill.textContent = 'VERIFYING...';
    statusPill.className = 'status-pill verifying';

    try {
      const response = await fetch('index.php?page=verify-qr', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          token: rawToken,
          session_id: sessionId,
          method: method
        })
      });

      const data = await response.json();
      handleVerificationResponse(data);
    } catch (err) {
      console.error('Verification network error:', err);
      handleVerificationResponse({
        success: false,
        status: 'NETWORK_ERROR',
        title: 'CONNECTION ERROR',
        badge: 'danger',
        message: 'Could not connect to the verification server. Check network connection.',
        student_name: 'Unknown',
        roll_number: 'N/A',
        timestamp: new Date().toLocaleTimeString()
      });
    }
  }

  // ---------------------------------------------------------------------------
  // 4. Large Instant Visual Feedback & Boarding-Pass Result Rendering
  // ---------------------------------------------------------------------------
  function handleVerificationResponse(res) {
    // Update live metric counts
    countTotal++;
    countTotalEl.textContent = countTotal;

    let resultType = 'danger';
    let iconClass = 'bi bi-x-circle-fill';

    if (res.status === 'SUCCESS') {
      resultType = 'success';
      iconClass = 'bi bi-check-circle-fill';
      countVerified++;
      countVerifiedEl.textContent = countVerified;
      AudioEngine.play('success');
    } else if (res.status === 'DUPLICATE') {
      resultType = 'warning';
      iconClass = 'bi bi-exclamation-triangle-fill';
      countDuplicate++;
      countDuplicateEl.textContent = countDuplicate;
      AudioEngine.play('duplicate');
    } else {
      resultType = 'danger';
      iconClass = 'bi bi-x-octagon-fill';
      countRejected++;
      countRejectedEl.textContent = countRejected;
      AudioEngine.play('danger');
    }

    // Populate Boarding-Pass Overlay
    resultOverlay.className = `verification-card-overlay ${resultType}`;
    resultOverlay.innerHTML = `
      <div class="verification-inner-card">
        <div class="boarding-pass-badge ${resultType}">
          ${res.title || 'VERIFICATION RESULT'}
        </div>
        
        <div class="verification-icon-circle ${resultType}">
          <i class="${iconClass}"></i>
        </div>

        <div class="passenger-name">${escapeHtml(res.student_name || 'Unidentified Student')}</div>
        <div class="text-white-50 small mb-2 font-monospace">
          ROLL: <strong class="text-white">${escapeHtml(res.roll_number || 'N/A')}</strong>
        </div>

        <p class="small text-white-75 mb-0 px-2">${escapeHtml(res.message || '')}</p>

        <div class="boarding-details-grid">
          <div>
            <div class="label">Course</div>
            <div class="val text-truncate">${escapeHtml(res.course_code || '---')}</div>
          </div>
          <div>
            <div class="label">Time Logged</div>
            <div class="val">${escapeHtml(formatTimeStr(res.timestamp || res.recorded_at))}</div>
          </div>
        </div>

        <div class="mt-3 text-white-50 xs-text">
          <i class="bi bi-clock-history me-1"></i> Resuming camera in 2.5s...
        </div>
      </div>
    `;

    // Append to dynamic recent scans table
    prependScanHistory(res, resultType);

    // Auto-cooldown: keep result visible for 2.5 seconds, then resume scanning!
    setTimeout(() => {
      resultOverlay.className = 'verification-card-overlay';
      resultOverlay.innerHTML = '';
      isProcessing = false;
      if (isScanning) {
        statusPill.textContent = 'SCANNING';
        statusPill.className = 'status-pill scanning';
      } else {
        statusPill.textContent = 'READY';
        statusPill.className = 'status-pill ready';
      }
    }, 2500);
  }

  // Prepend Scan to Table
  function prependScanHistory(res, type) {
    if (!recentScansBody) return;

    // Remove empty placeholder row if exists
    const emptyRow = document.getElementById('emptyScanRow');
    if (emptyRow) emptyRow.remove();

    const tr = document.createElement('tr');
    tr.className = 'recent-scan-row align-middle';

    let badgeHtml = '';
    if (type === 'success') {
      badgeHtml = '<span class="badge bg-success">VERIFIED</span>';
    } else if (type === 'warning') {
      badgeHtml = '<span class="badge bg-warning text-dark">DUPLICATE</span>';
    } else {
      badgeHtml = '<span class="badge bg-danger">REJECTED</span>';
    }

    tr.innerHTML = `
      <td>
        <div class="fw-bold text-dark">${escapeHtml(res.student_name || 'Unknown')}</div>
        <small class="text-muted font-monospace xs-text">${escapeHtml(res.roll_number || 'N/A')}</small>
      </td>
      <td>${badgeHtml}</td>
      <td class="small text-muted">${formatTimeStr(res.timestamp || res.recorded_at)}</td>
    `;

    recentScansBody.insertBefore(tr, recentScansBody.firstChild);

    // Keep at most 12 recent rows
    while (recentScansBody.children.length > 12) {
      recentScansBody.removeChild(recentScansBody.lastChild);
    }
  }

  // Utility helpers
  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatTimeStr(dtStr) {
    if (!dtStr) return new Date().toLocaleTimeString();
    try {
      const d = new Date(dtStr);
      if (!isNaN(d.getTime())) {
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      }
    } catch (e) {}
    return dtStr;
  }

  // Auto-start camera when user visits the scanner page if an active session is loaded
  window.addEventListener('DOMContentLoaded', () => {
    // If an active session is selected, make ready
    if (sessionSelect && sessionSelect.value) {
      statusPill.textContent = 'READY';
    }
  });

})();
