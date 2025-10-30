<?php
namespace Controllers;

use Helpers\ValidationHelper;
use Helpers\Settings;
use Helpers\EmailVerification;
use Response\Render\RedirectRenderer;
use Response\HTMLRenderer;
use Response\FlashData;
use Types\ValueType;
use PDO;
use Exception;

class VerifyController
{
    private static function pdo(): PDO {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Settings::env('DB_HOST', '127.0.0.1'),
            Settings::env('DB_PORT', '3306'),
            Settings::env('DB_DATABASE', 'practice_db')
        );
        return new PDO($dsn, Settings::env('DB_USERNAME','appuser'), Settings::env('DB_PASSWORD',''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    // GET /verify/email?id=...&user=...&expiration=...&signature=...
    public static function verify()
    {
        $required = [
            'id'         => ValueType::INT,
            'user'       => ValueType::STRING, // sha256(email)
            'expiration' => ValueType::INT,
            'signature'  => ValueType::STRING,
        ];
        $q = ValidationHelper::validateFields($required, $_GET);

        $pdo = self::pdo();
        $st  = $pdo->prepare('SELECT id, email, email_confirmed_at FROM users WHERE id = ?');
        $st->execute([(int)$q['id']]);
        $row = $st->fetch();

        if (!$row) {
            FlashData::setFlashData('error', 'User not found.');
            return new RedirectRenderer('login');
        }

        $hash = hash('sha256', strtolower(trim($row['email'])));
        if (!hash_equals($hash, $q['user'])) {
            FlashData::setFlashData('error', 'Verification link does not match this user.');
            return new RedirectRenderer('login');
        }

        // Already verified?
        if (!empty($row['email_confirmed_at'])) {
            FlashData::setFlashData('success', 'Email already verified.');
            return new RedirectRenderer('login');
        }

        $upd = $pdo->prepare('UPDATE users SET email_confirmed_at = NOW() WHERE id = ?');
        $upd->execute([(int)$row['id']]);

        FlashData::setFlashData('success', 'Email verified!');
        return new RedirectRenderer('login');
    }

    // GET /verify/resend
    public static function resendForm()
    {
        return new HTMLRenderer('verify/resend');
    }

    // POST /verify/resend
    public static function resend()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new Exception('Invalid request method.');
        }

        $data = ValidationHelper::validateFields(['email'=>ValueType::EMAIL], $_POST);
        $pdo  = self::pdo();

        $st = $pdo->prepare('SELECT id, email, email_confirmed_at, username FROM users WHERE email = ?');
        $st->execute([$data['email']]);
        $row = $st->fetch();

        if (!$row) {
            FlashData::setFlashData('error', 'No account with that email.');
            return new RedirectRenderer('verify/resend');
        }

        if (!empty($row['email_confirmed_at'])) {
            FlashData::setFlashData('success', 'This email is already verified.');
            return new RedirectRenderer('login');
        }

        EmailVerification::sendVerificationEmail($pdo, (int)$row['id'], $row['email'], $row['username'] ?? '');
        return new HTMLRenderer('verify/sent', ['email' => $row['email']]);
    }
}

