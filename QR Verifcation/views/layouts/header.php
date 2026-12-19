<?php
/**
 * Application Global Header Layout
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';
require_once __DIR__ . '/../../config/Helpers.php';

$pageTitle = $pageTitle ?? APP_NAME;
$currentRole = Auth::role();
$currentUser = Auth::user();
$currentProfile = Auth::profile();
$studentProfile = $studentProfile ?? (($currentRole === 'student') ? $currentProfile : []);
$facultyProfile = $facultyProfile ?? (($currentRole === 'faculty') ? $currentProfile : []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  
  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  
  <!-- Bootstrap 5.3 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  
  <!-- Custom Application Stylesheet -->
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  
  <?php if (isset($extraCss)): ?>
    <?= $extraCss ?>
  <?php endif; ?>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
  <?php if (Auth::check()): ?>
    <?php require_once __DIR__ . '/navbar.php'; ?>
    <div class="container-fluid flex-grow-1">
      <div class="row min-vh-100-nav">
        <?php require_once __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 main-content">
          <!-- Flash Notifications -->
          <?php foreach (getFlashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
              <i class="bi bi-info-circle-fill me-2"></i>
              <?= $flash['message'] ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endforeach; ?>
  <?php else: ?>
    <!-- Flash Notifications for Auth Views -->
    <div class="container mt-3">
      <?php foreach (getFlashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
          <i class="bi bi-info-circle-fill me-2"></i>
          <?= $flash['message'] ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
