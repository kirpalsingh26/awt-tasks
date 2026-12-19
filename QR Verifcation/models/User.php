<?php
/**
 * User Model
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Auth.php';

class User {
    /**
     * Find user by ID
     */
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find user by username
     */
    public static function findByUsername(string $username): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->execute([':username' => trim($username)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Create a new user
     */
    public static function create(array $data): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO users (username, password, email, role, is_active, created_at)
            VALUES (:username, :password, :email, :role, :is_active, NOW())
        ");
        $stmt->execute([
            ':username'  => trim($data['username']),
            ':password'  => Auth::hashPassword($data['password']),
            ':email'     => trim($data['email']),
            ':role'      => $data['role'],
            ':is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1
        ]);
        return (int)$db->lastInsertId();
    }

    /**
     * Update user password
     */
    public static function updatePassword(int $userId, string $newPassword): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([
            ':password' => Auth::hashPassword($newPassword),
            ':id'       => $userId
        ]);
    }

    /**
     * Toggle active status
     */
    public static function toggleStatus(int $userId, int $isActive): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET is_active = :is_active, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([
            ':is_active' => $isActive,
            ':id'        => $userId
        ]);
    }

    /**
     * Count users by role
     */
    public static function countByRole(string $role): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role = :role AND is_active = 1");
        $stmt->execute([':role' => $role]);
        return (int)$stmt->fetchColumn();
    }
}
