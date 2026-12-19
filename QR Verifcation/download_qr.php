<?php
/**
 * Standalone QR Code Download Endpoint
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/controllers/StudentController.php';

Auth::requireRole('student');
(new StudentController())->downloadQr();
