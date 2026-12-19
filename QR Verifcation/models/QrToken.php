<?php
/**
 * QR Token Model & Security Engine
 * Cryptographic Token Generation, SHA-256 Hashing, and Storage
 */

require_once __DIR__ . '/../config/Database.php';

class QrToken {
    /**
     * Generate a cryptographically secure random plain token
     */
    public static function generatePlainToken(int $studentId): string {
        $prefix = QR_TOKEN_PREFIX; // "QRTK"
        $randHex = bin2hex(random_bytes(16)); // 32 chars hex
        return sprintf('%s-STU%02d-%s', $prefix, $studentId, $randHex);
    }

    /**
     * Compute SHA-256 hash of token
     */
    public static function hashToken(string $plainToken): string {
        return hash('sha256', trim($plainToken));
    }

    /**
     * Create and activate a new QR Token for a student
     * Enforces that ONLY the SHA-256 hash is persisted in the database!
     *
     * @return array [ 'plain_token' => string, 'token_hash' => string, 'student_id' => int ]
     */
    public static function createTokenForStudent(int $studentId, ?string $expiresAt = null): array {
        $db = Database::getConnection();

        // 1. Generate secure random token
        $plainToken = self::generatePlainToken($studentId);
        $tokenHash  = self::hashToken($plainToken);

        // 2. Deactivate any existing active tokens for this student
        $stmtDeactivate = $db->prepare("UPDATE qr_tokens SET is_active = 0 WHERE student_id = :sid");
        $stmtDeactivate->execute([':sid' => $studentId]);

        // 3. Insert only the hash
        $stmtInsert = $db->prepare("
            INSERT INTO qr_tokens (student_id, token_hash, is_active, generated_at, expires_at)
            VALUES (:student_id, :token_hash, 1, NOW(), :expires_at)
        ");
        $stmtInsert->execute([
            ':student_id' => $studentId,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt
        ]);

        // 4. Cache in current session if student is logged in
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['student_qr_' . $studentId] = $plainToken;
        }

        return [
            'plain_token' => $plainToken,
            'token_hash'  => $tokenHash,
            'student_id'  => $studentId
        ];
    }

    /**
     * Verify incoming raw token from scanner
     * Looks up by SHA-256 hash and validates active state
     *
     * @return array|null Matched student and token data or null
     */
    public static function verifyToken(string $rawToken): ?array {
        $rawToken = trim($rawToken);
        if (empty($rawToken)) {
            return null;
        }

        // Support direct JSON payload if scanner reads JSON: {"type":"attendance_token","token":"..."}
        if (strpos($rawToken, '{') === 0) {
            $parsed = json_decode($rawToken, true);
            if (isset($parsed['token'])) {
                $rawToken = trim($parsed['token']);
            }
        }

        $hash = self::hashToken($rawToken);
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT qt.*,
                   s.id as student_id, s.user_id, s.roll_number, s.first_name, s.last_name,
                   s.department, s.semester, s.batch, s.status as student_status,
                   u.is_active as user_active, u.email
            FROM qr_tokens qt
            JOIN students s ON qt.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE qt.token_hash = :hash AND qt.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':hash' => $hash]);
        $record = $stmt->fetch();

        if (!$record) {
            return null;
        }

        // Check token expiration if set
        if (!empty($record['expires_at'])) {
            $now = new DateTime();
            $expires = new DateTime($record['expires_at']);
            if ($now > $expires) {
                return null;
            }
        }

        return $record;
    }

    /**
     * Get or recover the active token string for a student
     * Used by the Student dashboard to render the QR Code
     */
    public static function getStudentPlainToken(int $studentId): string {
        // Known seed tokens mapping for realistic offline demonstration
        $seedTokens = [
            1 => 'QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a',
            2 => 'QRTK-STU02-PRIYA-7b1e4a9c3d5f8a2e',
            3 => 'QRTK-STU03-ROHAN-9c3d5f8a2e7b1e4a',
            4 => 'QRTK-STU04-SNEHA-2e7b1e4a9c3d5f8a',
            5 => 'QRTK-STU05-VIKRAM-5f8a2e7b1e4a9c3d',
        ];

        // 1. Check session cache
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['student_qr_' . $studentId])) {
            return $_SESSION['student_qr_' . $studentId];
        }

        // 2. Check known seed tokens if matches active hash
        if (isset($seedTokens[$studentId])) {
            $token = $seedTokens[$studentId];
            $hash = self::hashToken($token);
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT COUNT(*) FROM qr_tokens WHERE student_id = :sid AND token_hash = :hash AND is_active = 1");
            $stmt->execute([':sid' => $studentId, ':hash' => $hash]);
            if ((int)$stmt->fetchColumn() > 0) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['student_qr_' . $studentId] = $token;
                }
                return $token;
            }
        }

        // 3. Otherwise generate fresh active token
        $result = self::createTokenForStudent($studentId);
        return $result['plain_token'];
    }
}
