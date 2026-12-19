<?php
/**
 * Standalone Attendance CSV Report Export Endpoint
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/controllers/FacultyController.php';

Auth::requireRole(['faculty', 'admin']);
$_GET['export'] = 'csv';
(new FacultyController())->reports();
