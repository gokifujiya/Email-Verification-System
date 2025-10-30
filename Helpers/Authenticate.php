<?php
namespace Helpers;

use PDO;
use Exception;

final class Authenticate
{
    private static function pdo(): PDO {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Settings::env('DB_HOST', '127.0.0.1'),
            Settings::env('DB_PORT', '3306'),
            Settings::env('DB_DATABASE', 'practice_db')
        );
        return new PDO(
            $dsn,
            Settings::env('DB_USERNAME', 'appuser'),
            Settings::env('DB_PASSWORD', ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    /** Ensure session started */
    private static function ensureSession(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /**
     * Authenticate by email + password.
     * Sets $_SESSION['user_id'] on success.
     */
    public static function authenticate(string $email, string $password): void
    {
        self::ensureSession();

        $pdo = self::pdo();
        $st = $pdo->prepare(
            'SELECT id, email, password, username, email_confirmed_at
             FROM users WHERE email = ? LIMIT 1'
        );
        $st->execute([$email]);
        $user = $st->fetch();

        if (!$user) {
            error_log("Could not retrieve user by specified email: {$email}");
            throw new Exception('Invalid credentials');
        }

        if (!password_verify($password, (string)$user['password'])) {
            throw new Exception('Invalid credentials');
        }

        $_SESSION['user_id'] = (int)$user['id'];
    }

    /** Return the authenticated user row as object or null. */
    public static function getAuthenticatedUser(): ?object
    {
        self::ensureSession();
        if (empty($_SESSION['user_id'])) return null;

        $pdo = self::pdo();
        $st  = $pdo->prepare('SELECT id, email, username, email_confirmed_at, created_at, updated_at FROM users WHERE id = ?');
        $st->execute([ (int)$_SESSION['user_id'] ]);
        $row = $st->fetch();

        return $row ? (object)$row : null;
    }

    /** NEW: Compatibility helper that other code expects */
    public static function isLoggedIn(): bool
    {
        self::ensureSession();
        return !empty($_SESSION['user_id']);
    }

    /** Optional convenience */
    public static function getUserId(): ?int
    {
        self::ensureSession();
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public static function loginAsUser($user): void
    {
        self::ensureSession();
        // Accept either array/object with id or a scalar id
        if (is_object($user) && isset($user->id)) {
            $_SESSION['user_id'] = (int)$user->id;
        } elseif (is_object($user) && method_exists($user, 'getId')) {
            $_SESSION['user_id'] = (int)$user->getId();
        } elseif (is_array($user) && isset($user['id'])) {
            $_SESSION['user_id'] = (int)$user['id'];
        } else {
            throw new Exception('loginAsUser expects a user with an id');
        }
    }

    public static function logoutUser(): void
    {
        self::ensureSession();
        unset($_SESSION['user_id']);
    }
}

