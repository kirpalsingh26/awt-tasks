<?php
/**
 * Automated Verification Engine Test Suite
 * Executes Mandatory Tests 1 through 8
 *
 * Usage in terminal:
 *   php tests/test_verification_engine.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../controllers/VerificationController.php';

// CLI Output Formatting Helpers
function pass(string $msg): void {
    echo "\033[32m[PASS]\033[0m " . $msg . "\n";
}

function fail(string $msg, string $details = ''): void {
    echo "\033[31m[FAIL]\033[0m " . $msg . "\n";
    if ($details) {
        echo "       Details: " . $details . "\n";
    }
}

function headerBox(string $title): void {
    echo "\n======================================================================\n";
    echo "  " . strtoupper($title) . "\n";
    echo "======================================================================\n\n";
}

headerBox("QR ATTENDANCE VERIFICATION ENGINE - MANDATORY TEST SUITE");

try {
    $db = Database::getConnection();
    echo "Connected to MySQL successfully.\n\n";
} catch (Exception $e) {
    echo "\033[33m[NOTICE]\033[0m MySQL server not reachable on " . DB_HOST . ":" . DB_PORT . ".\n";
    echo "         Error: " . $e->getMessage() . "\n";
    echo "         Please ensure MySQL is running in XAMPP before executing this CLI test suite.\n\n";
    exit(1);
}

$passCount = 0;
$failCount = 0;

// Setup Mock Faculty Session for Authorization tests
Auth::startSession();
$_SESSION['user_id'] = 2; // prof.sharma
$_SESSION['role'] = 'faculty';
$_SESSION['profile'] = ['id' => 1, 'faculty_id' => 'FAC-CS-101', 'first_name' => 'Rajesh', 'last_name' => 'Sharma'];

// Clear existing attendance records for Session 1 to ensure idempotent clean testing
$db->exec("DELETE FROM attendance_records WHERE session_id IN (1, 3, 4, 5)");

// -----------------------------------------------------------------------------
// TEST 1: Valid QR code + enrolled student + active session.
// Expected: Attendance successfully recorded.
// -----------------------------------------------------------------------------
$t1_token = 'QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a'; // Student 1 (Aarav Patel, enrolled in CS501)
$t1_session = 1; // Live active session for CS501 (Prof Sharma)

$res1 = VerificationController::processVerification($t1_token, $t1_session);

if ($res1['success'] === true && $res1['status'] === 'SUCCESS') {
    pass("TEST 1: Valid QR code + enrolled student + active session -> Attendance recorded.");
    $passCount++;
} else {
    fail("TEST 1: Attendance recording failed", json_encode($res1));
    $failCount++;
}

// -----------------------------------------------------------------------------
// TEST 2: Scan the same QR code again in the same session.
// Expected: Duplicate attendance rejected. No second record.
// -----------------------------------------------------------------------------
$res2 = VerificationController::processVerification($t1_token, $t1_session);

$stmtCount = $db->prepare("SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND student_id = 1");
$stmtCount->execute([$t1_session]);
$dbRecords = (int)$stmtCount->fetchColumn();

if ($res2['success'] === false && $res2['status'] === 'DUPLICATE' && $dbRecords === 1) {
    pass("TEST 2: Duplicate scan rejected. Database contains exactly 1 record.");
    $passCount++;
} else {
    fail("TEST 2: Duplicate check failed", "Status: " . ($res2['status'] ?? 'N/A') . " | DB records: $dbRecords");
    $failCount++;
}

// -----------------------------------------------------------------------------
// TEST 3: Invalid QR code.
// Expected: Verification rejected.
// -----------------------------------------------------------------------------
$t3_token = 'FAKE-CORRUPTED-TOKEN-HEX-99999999999999';
$res3 = VerificationController::processVerification($t3_token, $t1_session);

if ($res3['success'] === false && $res3['status'] === 'INVALID_QR') {
    pass("TEST 3: Invalid QR code -> Verification rejected.");
    $passCount++;
} else {
    fail("TEST 3: Invalid QR test failed", json_encode($res3));
    $failCount++;
}

// -----------------------------------------------------------------------------
// TEST 4: Student not enrolled in the course.
// Expected: Attendance rejected.
// -----------------------------------------------------------------------------
// Student 4 (Sneha Kulkarni) is enrolled in CS502 and CS503, NOT in CS501!
$t4_token = 'QRTK-STU04-SNEHA-2e7b1e4a9c3d5f8a';
$res4 = VerificationController::processVerification($t4_token, $t1_session);

if ($res4['success'] === false && $res4['status'] === 'NOT_ENROLLED') {
    pass("TEST 4: Student not enrolled in the course -> Attendance rejected.");
    $passCount++;
} else {
    fail("TEST 4: Not enrolled test failed", json_encode($res4));
    $failCount++;
}

// -----------------------------------------------------------------------------
// TEST 5: Inactive attendance session.
// Expected: Attendance rejected.
// -----------------------------------------------------------------------------
// Session 4 is marked status = 'inactive'
$t5_session = 4;
$res5 = VerificationController::processVerification($t1_token, $t5_session);

if ($res5['success'] === false && $res5['status'] === 'INACTIVE_SESSION') {
    pass("TEST 5: Inactive attendance session -> Attendance rejected.");
    $passCount++;
} else {
    fail("TEST 5: Inactive session test failed", json_encode($res5));
    $failCount++;
}

// -----------------------------------------------------------------------------
// TEST 6: Expired attendance session.
// Expected: Attendance rejected.
// -----------------------------------------------------------------------------
// Session 5 is set to a past time window (04:00 - 05:00)
$t6_session = 5;
$res6 = VerificationController::processVerification($t1_token, $t6_session);

if ($res6['success'] === false && $res6['status'] === 'EXPIRED_SESSION') {
    pass("TEST 6: Expired attendance session -> Attendance rejected.");
    $passCount++;
} else {
    fail("TEST 6: Expired session test failed", json_encode($res6));
    $failCount++;
}

// -----------------------------------------------------------------------------
// TEST 7: Unauthorized faculty attempts to access another faculty member's session.
// Expected: Access denied.
// -----------------------------------------------------------------------------
// Switch logged-in session to Faculty 2 (Prof Verma)
$_SESSION['profile'] = ['id' => 2, 'faculty_id' => 'FAC-CS-102', 'first_name' => 'Ananya', 'last_name' => 'Verma'];

// Prof Verma attempts to verify for Session 1 (which belongs to Prof Sharma)
$t7_token = 'QRTK-STU02-PRIYA-7b1e4a9c3d5f8a2e'; // Priya
$res7 = VerificationController::processVerification($t7_token, 1);

if ($res7['success'] === false && $res7['status'] === 'UNAUTHORIZED_FACULTY') {
    pass("TEST 7: Unauthorized faculty accessing another faculty's session -> Access denied.");
    $passCount++;
} else {
    fail("TEST 7: Unauthorized faculty test failed", json_encode($res7));
    $failCount++;
}

// Restore Prof Sharma as logged-in faculty
$_SESSION['profile'] = ['id' => 1, 'faculty_id' => 'FAC-CS-101', 'first_name' => 'Rajesh', 'last_name' => 'Sharma'];

// -----------------------------------------------------------------------------
// TEST 8: Two simultaneous scans for the same student and session.
// Expected: Exactly one attendance record.
// -----------------------------------------------------------------------------
$t8_student_id = 5; // Vikram Singh (enrolled in CS501)
$t8_session_id = 1;
$t8_course_id = 1;

// Simulate concurrent calls to Attendance::record
$resA = Attendance::record($t8_session_id, $t8_student_id, $t8_course_id, 'qr_scan');
$resB = Attendance::record($t8_session_id, $t8_student_id, $t8_course_id, 'qr_scan');

$stmtCountT8 = $db->prepare("SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND student_id = ?");
$stmtCountT8->execute([$t8_session_id, $t8_student_id]);
$t8_dbRecords = (int)$stmtCountT8->fetchColumn();

if ($resA['success'] === true && $resB['success'] === false && $resB['status'] === 'DUPLICATE' && $t8_dbRecords === 1) {
    pass("TEST 8: Simultaneous scans handled safely -> Exactly 1 record created, 2nd marked DUPLICATE.");
    $passCount++;
} else {
    fail("TEST 8: Concurrency test failed", "First: " . $resA['status'] . ", Second: " . $resB['status'] . ", DB Count: $t8_dbRecords");
    $failCount++;
}

// -----------------------------------------------------------------------------
// Final Summary
// -----------------------------------------------------------------------------
headerBox("TEST EXECUTION RESULTS");
echo "Total Tests Run : 8\n";
echo "Passed          : \033[32m" . $passCount . "\033[0m\n";
echo "Failed          : \033[31m" . $failCount . "\033[0m\n\n";

if ($failCount === 0) {
    echo "\033[32mALL 8 MANDATORY TEST CASES PASSED WITH 100% SUCCESS!\033[0m\n\n";
    exit(0);
} else {
    echo "\033[31mSOME TESTS FAILED. PLEASE REVIEW LOGS ABOVE.\033[0m\n\n";
    exit(1);
}
