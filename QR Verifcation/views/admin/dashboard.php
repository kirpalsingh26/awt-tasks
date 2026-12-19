<?php
/**
 * Admin Dashboard View
 */
$pageTitle = "Administrator Dashboard";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header Banner -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-3 mb-4 border-bottom">
  <div>
    <h1 class="h2 text-navy fw-bold mb-1">Administrative Overview</h1>
    <p class="text-muted mb-0 small">Real-time attendance analytics, system infrastructure, and institutional metrics</p>
  </div>
  <div class="btn-toolbar mb-2 mb-md-0 gap-2">
    <a href="<?= url('index.php?page=admin-students') ?>" class="btn btn-sm btn-navy fw-semibold">
      <i class="bi bi-person-plus me-1"></i> Add Student
    </a>
    <a href="<?= url('index.php?page=admin-reports') ?>" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-bar-chart-line me-1"></i> All Reports
    </a>
  </div>
</div>

<!-- 5 Stat Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-primary-subtle text-primary me-3">
          <i class="bi bi-people"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Total Students</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_students'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-success-subtle text-success me-3">
          <i class="bi bi-person-badge"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Faculty Members</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_faculty'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-info-subtle text-info me-3">
          <i class="bi bi-book"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Active Courses</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_courses'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-warning-subtle text-warning me-3">
          <i class="bi bi-broadcast"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Active Sessions</span>
          <h3 class="fw-bold mb-0 text-warning"><?= $stats['active_sessions'] ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
      <div class="card-body d-flex align-items-center">
        <div class="stat-icon bg-danger-subtle text-danger me-3">
          <i class="bi bi-qr-code-scan"></i>
        </div>
        <div>
          <span class="text-muted small fw-medium">Verified Scans</span>
          <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_scans'] ?></h3>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Analytics Charts Row (Powered by Chart.js) -->
<div class="row g-4 mb-4">
  <!-- Course Attendance Bar Chart -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm rounded-4 h-100">
      <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold text-navy">
          <i class="bi bi-bar-chart me-2"></i> Attendance Scans by Course
        </h5>
        <span class="badge bg-light text-muted border">Verified Log Volume</span>
      </div>
      <div class="card-body">
        <canvas id="courseBarChart" height="230"></canvas>
      </div>
    </div>
  </div>

  <!-- 7-Day Trend Chart -->
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm rounded-4 h-100">
      <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold text-navy">
          <i class="bi bi-graph-up me-2"></i> 7-Day Attendance Trend
        </h5>
        <span class="badge bg-success-subtle text-success">Daily Velocity</span>
      </div>
      <div class="card-body">
        <canvas id="trendLineChart" height="230"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Recent Scans Table -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
  <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0 fw-bold text-navy">
      <i class="bi bi-clock-history me-2"></i> Recent Attendance Records (System-wide)
    </h5>
    <a href="<?= url('index.php?page=admin-reports') ?>" class="small text-decoration-none fw-semibold">View All Records &rarr;</a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr class="small text-muted">
            <th>ROLL NO</th>
            <th>STUDENT NAME</th>
            <th>COURSE</th>
            <th>FACULTY</th>
            <th>METHOD</th>
            <th>STATUS</th>
            <th>TIMESTAMP</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($stats['recent_scans'])): ?>
            <tr><td colspan="7" class="text-center py-4 text-muted">No attendance activity logged yet.</td></tr>
          <?php else: ?>
            <?php foreach ($stats['recent_scans'] as $rs): ?>
              <tr>
                <td><span class="badge bg-light text-dark border font-monospace"><?= e($rs['roll_number']) ?></span></td>
                <td class="fw-bold text-dark"><?= e($rs['first_name'] . ' ' . $rs['last_name']) ?></td>
                <td>
                  <span class="badge bg-navy font-monospace me-1"><?= e($rs['course_code']) ?></span>
                  <span class="small text-muted"><?= e($rs['course_name']) ?></span>
                </td>
                <td class="small text-muted"><?= e($rs['faculty_name']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($rs['verification_method']) ?></span></td>
                <td><span class="badge bg-success">PRESENT</span></td>
                <td class="small text-muted"><?= formatDateTime($rs['verified_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Chart.js Library Bundle & Setup -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const courseLabels = <?= json_encode(array_column($stats['course_stats'], 'course_code')) ?>;
  const courseData   = <?= json_encode(array_map('intval', array_column($stats['course_stats'], 'total_scans'))) ?>;

  const ctxBar = document.getElementById('courseBarChart');
  if (ctxBar && typeof Chart !== 'undefined') {
    new Chart(ctxBar, {
      type: 'bar',
      data: {
        labels: courseLabels.length ? courseLabels : ['CS501', 'CS502', 'CS503'],
        datasets: [{
          label: 'Total Scans',
          data: courseData.length ? courseData : [18, 12, 9],
          backgroundColor: '#1e3a8a',
          borderRadius: 8,
          borderSkipped: false
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  // Trend Line Chart
  const trendLabels = <?= json_encode(array_map(function($d) { return date('d M', strtotime($d)); }, array_column($stats['trend_stats'], 'scan_date'))) ?>;
  const trendData   = <?= json_encode(array_map('intval', array_column($stats['trend_stats'], 'scan_count'))) ?>;

  const ctxTrend = document.getElementById('trendLineChart');
  if (ctxTrend && typeof Chart !== 'undefined') {
    new Chart(ctxTrend, {
      type: 'line',
      data: {
        labels: trendLabels.length ? trendLabels : ['Day 1', 'Day 2', 'Day 3', 'Day 4', 'Day 5', 'Day 6', 'Today'],
        datasets: [{
          label: 'Scans',
          data: trendData.length ? trendData : [4, 7, 3, 8, 12, 10, 15],
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.1)',
          tension: 0.35,
          fill: true,
          pointBackgroundColor: '#10b981',
          pointRadius: 4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
          x: { grid: { display: false } }
        }
      }
    });
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
